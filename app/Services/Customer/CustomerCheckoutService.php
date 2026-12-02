<?php

namespace App\Services\Customer;

use App\Models\BouquetCapacitySetting;
use App\Models\DailyBouquetCapacity;
use App\Models\Flower;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerCheckoutService
{
    private const MAX_ORDER_TOTAL_CENTS = 999999999999;
    private const MAX_FLOWER_STOCK = 4294967295;

    public function __construct(private readonly DiyAdditionalPricingService $diyPricing)
    {
    }

    public function placeOrder(array $checkoutData, array $cartItems, string $paymentProofPath): Order
    {
        return DB::transaction(function () use ($checkoutData, $cartItems, $paymentProofPath): Order {
            $pickupDate = Carbon::parse($checkoutData['pickup_date'])->toDateString();
            $capacityOverride = DailyBouquetCapacity::query()
                ->where('capacity_date', $pickupDate)
                ->lockForUpdate()
                ->first();
            $capacitySetting = BouquetCapacitySetting::query()
                ->whereKey(BouquetCapacitySetting::KEY_DEFAULT)
                ->lockForUpdate()
                ->first();

            $capacity = $capacityOverride?->capacity ?? $capacitySetting?->default_capacity;
            if ($capacity === null) {
                $this->fail('pickup_date', 'Bouquet capacity has not been configured for that pickup date. Please choose another date or contact us.');
            }

            $paymentMethod = PaymentMethod::query()
                ->whereKey($checkoutData['payment_method_id'])
                ->lockForUpdate()
                ->first();
            if (
                ! $paymentMethod
                || ! $paymentMethod->is_active
                || ! in_array($paymentMethod->type, [PaymentMethod::TYPE_QRIS, PaymentMethod::TYPE_BANK_TRANSFER], true)
            ) {
                $this->fail('payment_method_id', 'That payment method is no longer available. Please choose an active method.');
            }

            $lines = $this->buildOrderLines($cartItems);
            $totalCents = 0;
            $bouquetCount = 0;

            foreach ($lines as $line) {
                $totalCents = $this->addCents($totalCents, $line['subtotal_cents']);
                if (in_array($line['item_type'], [OrderItem::TYPE_READY_MADE, OrderItem::TYPE_DIY], true)) {
                    $bouquetCount += $line['quantity'];
                }
            }

            $usedCapacity = $this->usedCapacityForDate($pickupDate);
            if ($usedCapacity + $bouquetCount > $capacity) {
                $this->fail('pickup_date', 'There is not enough bouquet capacity left for that pickup date. Please choose another date.');
            }

            $total = $this->formatCents($totalCents);
            $order = Order::create([
                'order_code' => $this->newOrderCode(),
                'customer_name' => $checkoutData['customer_name'],
                'whatsapp_number' => $checkoutData['whatsapp_number'],
                'customer_email' => $checkoutData['customer_email'] ?? null,
                'pickup_date' => $pickupDate,
                'pickup_time' => $checkoutData['pickup_time'],
                'subtotal' => $total,
                'total' => $total,
                'status' => Order::STATUS_PENDING_CONFIRMATION,
            ]);
            $order->statusHistory()->create([
                'status' => Order::STATUS_PENDING_CONFIRMATION,
                'reached_at' => now(),
            ]);

            foreach ($lines as $line) {
                $orderItem = $order->items()->create([
                    'item_type' => $line['item_type'],
                    'product_id' => $line['product_id'],
                    'item_name' => $line['item_name'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $this->formatCents($line['unit_price_cents']),
                    'subtotal' => $this->formatCents($line['subtotal_cents']),
                    'diy_additional_fee' => $this->formatCents($line['diy_additional_fee_cents']),
                    'customer_note' => $line['customer_note'],
                ]);
                $orderItem->components()->createMany($line['components']);
            }

            $order->payments()->create([
                'payment_method_id' => $paymentMethod->getKey(),
                'proof_image' => $paymentProofPath,
                'amount' => $total,
                'status' => Payment::STATUS_PENDING,
            ]);

            return $order;
        }, 3);
    }

    private function buildOrderLines(array $cartItems): array
    {
        if ($cartItems === []) {
            $this->fail('cart', 'Your cart is empty. Add a bouquet before checking out.');
        }

        $productIds = [];
        $diyFlowerIds = [];
        $stemFlowerIds = [];

        foreach ($cartItems as $item) {
            if (! is_array($item)) {
                $this->fail('cart', 'Your cart contains an invalid item. Please review it before checking out.');
            }

            if (($item['type'] ?? null) === 'ready_made') {
                $productId = $this->positiveInteger($item['product_id'] ?? null);
                $quantity = $this->positiveInteger($item['quantity'] ?? null);
                if ($productId === null || $quantity === null || $quantity > CustomerCartService::MAX_PRODUCT_QUANTITY) {
                    $this->fail('cart', 'A ready-made bouquet in your cart has an invalid quantity. Please update or remove it.');
                }

                $productIds[] = $productId;
            } elseif (($item['type'] ?? null) === 'diy') {
                if (! is_array($item['flowers'] ?? null) || $item['flowers'] === []) {
                    $this->fail('cart', 'A DIY bouquet in your cart has no flowers selected. Please update or remove it.');
                }

                foreach ($item['flowers'] as $flowerId => $quantity) {
                    $parsedFlowerId = $this->positiveInteger($flowerId);
                    $parsedQuantity = $this->positiveInteger($quantity);
                    if ($parsedFlowerId === null || $parsedQuantity === null || $parsedQuantity > self::MAX_FLOWER_STOCK) {
                        $this->fail('cart', 'A DIY bouquet in your cart has an invalid flower quantity. Please update or remove it.');
                    }

                    $diyFlowerIds[] = $parsedFlowerId;
                }

                if (isset($item['note']) && (! is_string($item['note']) || mb_strlen($item['note']) > 300)) {
                    $this->fail('cart', 'A DIY bouquet note is invalid. Please edit the bouquet before checking out.');
                }
            } elseif (($item['type'] ?? null) === 'flower_stem') {
                $flowerId = $this->positiveInteger($item['flower_id'] ?? null);
                $quantity = $this->positiveInteger($item['quantity'] ?? null);
                if ($flowerId === null || $quantity === null || $quantity > self::MAX_FLOWER_STOCK) {
                    $this->fail('cart', 'An individual flower item in your cart has an invalid quantity. Please update or remove it.');
                }

                $stemFlowerIds[] = $flowerId;
            } else {
                $this->fail('cart', 'Your cart contains an unsupported item. Please remove it before checking out.');
            }
        }

        $products = Product::query()
            ->whereIn('id', array_values(array_unique($productIds)))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $products->load('ingredients');

        $flowerIds = collect($diyFlowerIds)->merge($stemFlowerIds);
        foreach ($products as $product) {
            $flowerIds = $flowerIds->merge($product->ingredients->pluck('flower_id'));
        }
        $flowers = Flower::query()
            ->whereIn('id', $flowerIds->filter()->unique()->sort()->values())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach ($cartItems as $item) {
            if ($item['type'] === 'ready_made') {
                $product = $products->get((int) $item['product_id']);
                if (! $product || ! $product->is_active || $product->ingredients->isEmpty()) {
                    $this->fail('cart', 'A ready-made bouquet in your cart is no longer available. Please remove or replace it.');
                }

                $quantity = (int) $item['quantity'];
                $components = [];
                foreach ($product->ingredients as $ingredient) {
                    $flower = $flowers->get($ingredient->flower_id);
                    if (! $flower || ! $flower->is_active || $ingredient->stems_required < 1) {
                        $this->fail('cart', 'A flower in a ready-made bouquet is no longer available. Please remove or replace that bouquet.');
                    }

                    $components[] = [
                        'flower_id' => $flower->getKey(),
                        'flower_name' => $flower->name,
                        'stems_per_unit' => $ingredient->stems_required,
                    ];
                }

                $unitPriceCents = $this->priceToCents($product->price);
                $subtotalCents = $this->multiplyCents($unitPriceCents, $quantity);
                $lines[] = [
                    'item_type' => OrderItem::TYPE_READY_MADE,
                    'product_id' => $product->getKey(),
                    'item_name' => $product->name,
                    'quantity' => $quantity,
                    'unit_price_cents' => $unitPriceCents,
                    'subtotal_cents' => $subtotalCents,
                    'diy_additional_fee_cents' => 0,
                    'customer_note' => null,
                    'components' => $components,
                ];

                continue;
            }

            if ($item['type'] === 'flower_stem') {
                $flower = $flowers->get((int) $item['flower_id']);
                if (! $flower || ! $flower->is_active) {
                    $this->fail('cart', 'An individual flower in your cart is no longer available. Please remove it before checking out.');
                }

                $quantity = (int) $item['quantity'];
                $unitPriceCents = $this->priceToCents($flower->price_per_stem);
                $subtotalCents = $this->multiplyCents($unitPriceCents, $quantity);
                $lines[] = [
                    'item_type' => OrderItem::TYPE_FLOWER_STEM,
                    'product_id' => null,
                    'item_name' => $flower->name,
                    'quantity' => $quantity,
                    'unit_price_cents' => $unitPriceCents,
                    'subtotal_cents' => $subtotalCents,
                    'diy_additional_fee_cents' => 0,
                    'customer_note' => null,
                    'components' => [[
                        'flower_id' => $flower->getKey(),
                        'flower_name' => $flower->name,
                        'stems_per_unit' => 1,
                    ]],
                ];

                continue;
            }

            $components = [];
            $unitPriceCents = 0;
            foreach ($item['flowers'] as $flowerId => $quantity) {
                $flower = $flowers->get((int) $flowerId);
                if (! $flower || ! $flower->is_active) {
                    $this->fail('cart', 'A flower in a DIY bouquet is no longer available. Please edit or remove that bouquet.');
                }

                $quantity = (int) $quantity;
                $unitPriceCents = $this->addCents(
                    $unitPriceCents,
                    $this->multiplyCents($this->priceToCents($flower->price_per_stem), $quantity),
                );
                $components[] = [
                    'flower_id' => $flower->getKey(),
                    'flower_name' => $flower->name,
                    'stems_per_unit' => $quantity,
                ];
            }

            $stemCount = array_sum(array_map('intval', $item['flowers']));
            $pricingTier = $this->diyPricing->tierForStemCount($stemCount);
            if ($pricingTier === null) {
                $this->fail('cart', 'No configured DIY additional pricing tier covers a bouquet in your cart. Please edit it or contact us.');
            }

            $additionalFeeCents = $this->priceToCents($pricingTier->additional_fee);
            $subtotalCents = $this->addCents($unitPriceCents, $additionalFeeCents);
            $lines[] = [
                'item_type' => OrderItem::TYPE_DIY,
                'product_id' => null,
                'item_name' => 'DIY bouquet',
                'quantity' => 1,
                'unit_price_cents' => $subtotalCents,
                'subtotal_cents' => $subtotalCents,
                'diy_additional_fee_cents' => $additionalFeeCents,
                'customer_note' => $item['note'] ?? null,
                'components' => $components,
            ];
        }

        return $lines;
    }

    private function usedCapacityForDate(string $date): int
    {
        return (int) DB::table('orders')
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.pickup_date', $date)
            ->whereIn('orders.status', [
                Order::STATUS_PENDING_CONFIRMATION,
                Order::STATUS_CONFIRMED,
                Order::STATUS_PROCESSING,
                Order::STATUS_READY_FOR_PICKUP,
                Order::STATUS_COMPLETED,
            ])
            ->whereIn('order_items.item_type', [OrderItem::TYPE_READY_MADE, OrderItem::TYPE_DIY])
            ->sum('order_items.quantity');
    }

    private function positiveInteger(mixed $value): ?int
    {
        $integer = filter_var($value, FILTER_VALIDATE_INT);

        return $integer !== false && $integer > 0 ? $integer : null;
    }

    private function priceToCents(string|int|float $price): int
    {
        $price = (string) $price;
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $price)) {
            $this->fail('cart', 'A current item price is invalid. Please refresh your cart and try again.');
        }

        [$whole, $fraction] = array_pad(explode('.', $price, 2), 2, '');
        $whole = ltrim($whole, '0') ?: '0';
        if (strlen($whole) > 10) {
            $this->fail('cart', 'The cart total is above the supported order limit.');
        }

        $cents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
        if ($cents > self::MAX_ORDER_TOTAL_CENTS) {
            $this->fail('cart', 'The cart total is above the supported order limit.');
        }

        return $cents;
    }

    private function multiplyCents(int $unitCents, int $quantity): int
    {
        if ($quantity < 1 || $unitCents > intdiv(self::MAX_ORDER_TOTAL_CENTS, $quantity)) {
            $this->fail('cart', 'The cart total is above the supported order limit.');
        }

        return $unitCents * $quantity;
    }

    private function addCents(int $current, int $additional): int
    {
        if ($additional < 0 || $current > self::MAX_ORDER_TOTAL_CENTS - $additional) {
            $this->fail('cart', 'The cart total is above the supported order limit.');
        }

        return $current + $additional;
    }

    private function formatCents(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function newOrderCode(): string
    {
        do {
            $orderCode = 'SB-'.Str::upper(Str::random(12));
        } while (Order::query()->where('order_code', $orderCode)->exists());

        return $orderCode;
    }

    private function fail(string $field, string $message): void
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
