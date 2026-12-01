<?php

namespace App\Services\Customer;

use App\Models\Flower;
use App\Models\Product;
use Illuminate\Support\Collection;

class CustomerCartService
{
    private const SESSION_KEY = 'customer_cart.items';

    public const MAX_PRODUCT_QUANTITY = 99;

    public function __construct(private readonly DiyAdditionalPricingService $diyPricing)
    {
    }

    public function storedItems(): array
    {
        $items = session(self::SESSION_KEY, []);

        return is_array($items) ? $items : [];
    }

    public function saveItems(array $items): void
    {
        if ($items === []) {
            session()->forget(self::SESSION_KEY);

            return;
        }

        session()->put(self::SESSION_KEY, $items);
    }

    public function itemCount(): int
    {
        return collect($this->storedItems())->sum(function ($item): int {
            if (! is_array($item)) {
                return 0;
            }

            if (($item['type'] ?? null) === 'ready_made') {
                return max(0, (int) ($item['quantity'] ?? 0));
            }

            if (($item['type'] ?? null) === 'flower_stem') {
                return max(0, (int) ($item['quantity'] ?? 0));
            }

            return ($item['type'] ?? null) === 'diy' ? 1 : 0;
        });
    }

    public function maximumReadyMadeQuantity(Product $product): int
    {
        $product->loadMissing('ingredients.flower');

        if (! $product->is_active || $product->ingredients->isEmpty()) {
            return 0;
        }

        foreach ($product->ingredients as $ingredient) {
            $flower = $ingredient->flower;
            if (! $flower || ! $flower->is_active || $ingredient->stems_required < 1) {
                return 0;
            }
        }

        return self::MAX_PRODUCT_QUANTITY;
    }

    public function readyMadeAvailabilityMessage(Product $product, int $quantity): ?string
    {
        if (! $product->is_active) {
            return 'This bouquet is no longer available.';
        }

        if ($quantity < 1) {
            return 'Choose at least one bouquet.';
        }

        if ($this->maximumReadyMadeQuantity($product) === 0) {
            return 'This bouquet is temporarily unavailable because its flower composition is incomplete or inactive.';
        }

        return null;
    }

    public function diyAvailabilityMessage(Collection $flowers, array $quantities): ?string
    {
        if ($quantities === []) {
            return 'Choose at least one flower for your bouquet.';
        }

        foreach ($quantities as $flowerId => $quantity) {
            $flower = $flowers->get((int) $flowerId);
            if (! $flower || ! $flower->is_active) {
                return 'One of the selected flowers is no longer available. Please refresh the DIY Bouquet page and try again.';
            }

            if ($quantity < 1 || $quantity > 4294967295) {
                return 'A selected flower quantity is outside the supported range.';
            }
        }

        return null;
    }

    public function cartAvailabilityMessage(array $items): ?string
    {
        $productIds = collect($items)
            ->filter(fn ($item) => is_array($item) && ($item['type'] ?? null) === 'ready_made')
            ->pluck('product_id')
            ->filter(fn ($id) => is_numeric($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        $products = Product::query()
            ->with('ingredients.flower')
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $flowerIds = collect();
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            if (($item['type'] ?? null) === 'ready_made') {
                $product = $products->get((int) ($item['product_id'] ?? 0));
                if ($product) {
                    $flowerIds = $flowerIds->merge($product->ingredients->pluck('flower_id'));
                }
            } elseif (($item['type'] ?? null) === 'diy' && is_array($item['flowers'] ?? null)) {
                $flowerIds = $flowerIds->merge(array_keys($item['flowers']));
            } elseif (($item['type'] ?? null) === 'flower_stem') {
                $flowerIds->push($item['flower_id'] ?? null);
            }
        }

        $flowers = Flower::query()
            ->whereIn('id', $flowerIds->filter(fn ($id) => is_numeric($id) && (int) $id > 0)->unique())
            ->get()
            ->keyBy('id');
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            if (($item['type'] ?? null) === 'ready_made') {
                $productId = (int) ($item['product_id'] ?? 0);
                $quantity = (int) ($item['quantity'] ?? 0);
                $product = $products->get($productId);

                if (! $product || ! $product->is_active) {
                    return 'A ready-made bouquet in your cart is no longer available. Remove it before changing your cart.';
                }

                if ($quantity < 1 || $quantity > self::MAX_PRODUCT_QUANTITY || $product->ingredients->isEmpty()) {
                    return 'A ready-made bouquet in your cart has an invalid or unavailable composition. Remove it before changing your cart.';
                }

                foreach ($product->ingredients as $ingredient) {
                    $flower = $flowers->get($ingredient->flower_id);
                    if (! $flower || ! $flower->is_active || $ingredient->stems_required < 1) {
                        return 'A flower in a ready-made bouquet is no longer available. Remove that bouquet before changing your cart.';
                    }
                }
            } elseif (($item['type'] ?? null) === 'diy') {
                $selectedFlowers = $item['flowers'] ?? null;
                if (! is_array($selectedFlowers) || $selectedFlowers === []) {
                    return 'A DIY bouquet in your cart has no flowers selected. Remove it before changing your cart.';
                }

                $stemCount = 0;
                foreach ($selectedFlowers as $flowerId => $quantity) {
                    $flower = $flowers->get((int) $flowerId);
                    $quantity = (int) $quantity;

                    if (! $flower || ! $flower->is_active) {
                        return 'A flower in a DIY bouquet is no longer available. Remove that bouquet before changing your cart.';
                    }

                    if ($quantity < 1 || $quantity > 4294967295) {
                        return 'A DIY bouquet in your cart has an invalid flower quantity. Remove it before changing your cart.';
                    }

                    $stemCount += $quantity;
                }

                if ($this->diyPricing->feeCentsForStemCount($stemCount) === null) {
                    return 'A DIY bouquet in your cart exceeds the configured pricing tiers. Edit it after suitable DIY pricing has been configured.';
                }
            } elseif (($item['type'] ?? null) === 'flower_stem') {
                $flower = $flowers->get((int) ($item['flower_id'] ?? 0));
                $quantity = (int) ($item['quantity'] ?? 0);

                if (! $flower || ! $flower->is_active) {
                    return 'An individual flower in your cart is no longer available. Remove it before changing your cart.';
                }

                if ($quantity < 1 || $quantity > 4294967295) {
                    return 'An individual flower in your cart has an invalid quantity. Remove it before changing your cart.';
                }
            }
        }

        return null;
    }

    public function itemsForDisplay(): array
    {
        $storedItems = $this->storedItems();
        $productIds = collect($storedItems)
            ->filter(fn ($item) => is_array($item) && ($item['type'] ?? null) === 'ready_made')
            ->pluck('product_id')
            ->filter(fn ($id) => is_numeric($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        $products = Product::query()
            ->with('ingredients.flower')
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');
        $flowerIds = collect();

        foreach ($storedItems as $item) {
            if (! is_array($item)) {
                continue;
            }

            if (($item['type'] ?? null) === 'diy' && is_array($item['flowers'] ?? null)) {
                $flowerIds = $flowerIds->merge(array_keys($item['flowers']));
            } elseif (($item['type'] ?? null) === 'flower_stem') {
                $flowerIds->push($item['flower_id'] ?? null);
            }
        }

        $diyFlowers = Flower::query()
            ->whereIn('id', $flowerIds->filter(fn ($id) => is_numeric($id) && (int) $id > 0)->unique())
            ->get()
            ->keyBy('id');
        $displayItems = [];

        foreach ($storedItems as $key => $item) {
            if (! is_array($item)) {
                continue;
            }

            if (($item['type'] ?? null) === 'ready_made') {
                $productId = (int) ($item['product_id'] ?? 0);
                $product = $products->get($productId);
                $quantity = max(0, (int) ($item['quantity'] ?? 0));

                if (! $product) {
                    $displayItems[] = [
                        'key' => (string) $key,
                        'type' => 'ready_made',
                        'product_id' => $productId,
                        'name' => 'Unavailable bouquet',
                        'image' => null,
                        'quantity' => $quantity,
                        'unit_price' => null,
                        'subtotal' => null,
                        'available' => false,
                        'max_quantity' => 0,
                        'message' => 'This bouquet is no longer in the catalog. Remove it from your cart.',
                    ];

                    continue;
                }

                $message = $this->readyMadeAvailabilityMessage($product, $quantity);
                $unitPrice = (float) $product->price;
                $displayItems[] = [
                    'key' => (string) $key,
                    'type' => 'ready_made',
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'image' => $product->image,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => round($unitPrice * $quantity, 2),
                    'available' => $message === null,
                    'max_quantity' => $this->maximumReadyMadeQuantity($product),
                    'message' => $message,
                ];

                continue;
            }

            if (($item['type'] ?? null) === 'flower_stem') {
                $flowerId = (int) ($item['flower_id'] ?? 0);
                $flower = $diyFlowers->get($flowerId);
                $quantity = max(0, (int) ($item['quantity'] ?? 0));
                $unitPrice = $flower ? (float) $flower->price_per_stem : null;
                $message = ! $flower
                    ? 'This flower is no longer in the inventory. Remove it from your cart.'
                    : (! $flower->is_active ? 'This flower is no longer available. Remove it from your cart.' : null);

                $displayItems[] = [
                    'key' => (string) $key,
                    'type' => 'flower_stem',
                    'flower_id' => $flowerId,
                    'name' => $flower?->name ?? 'Unavailable flower',
                    'image' => $flower?->image,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $unitPrice === null ? null : round($unitPrice * $quantity, 2),
                    'available' => $message === null,
                    'message' => $message,
                ];

                continue;
            }

            if (($item['type'] ?? null) !== 'diy') {
                continue;
            }

            $quantities = is_array($item['flowers'] ?? null) ? $item['flowers'] : [];
            $selectedFlowers = [];
            $subtotal = 0.0;
            $hasPricesForAll = $quantities !== [];
            $stemCount = 0;

            foreach ($quantities as $flowerId => $quantity) {
                $flower = $diyFlowers->get((int) $flowerId);
                $quantity = max(0, (int) $quantity);
                $stemCount += $quantity;

                if (! $flower) {
                    $hasPricesForAll = false;
                    $selectedFlowers[] = [
                        'name' => 'Unavailable flower',
                        'quantity' => $quantity,
                        'unit_price' => null,
                        'subtotal' => null,
                    ];

                    continue;
                }

                $unitPrice = (float) $flower->price_per_stem;
                $flowerSubtotal = round($unitPrice * $quantity, 2);
                $subtotal += $flowerSubtotal;
                $selectedFlowers[] = [
                    'name' => $flower->name,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $flowerSubtotal,
                ];
            }

            $message = $this->diyAvailabilityMessage($diyFlowers, $quantities);
            $additionalFeeCents = $hasPricesForAll
                ? $this->diyPricing->feeCentsForStemCount($stemCount)
                : null;
            if ($message === null && $additionalFeeCents === null) {
                $message = 'No DIY additional pricing tier covers this bouquet size. Please review the configuration before continuing.';
            }
            $additionalFee = $additionalFeeCents === null ? null : $additionalFeeCents / 100;
            $flowerSubtotal = $hasPricesForAll ? round($subtotal, 2) : null;
            $itemSubtotal = $flowerSubtotal === null || $additionalFee === null
                ? null
                : round($flowerSubtotal + $additionalFee, 2);
            $displayItems[] = [
                'key' => (string) $key,
                'type' => 'diy',
                'name' => 'DIY bouquet',
                'note' => is_string($item['note'] ?? null) ? $item['note'] : null,
                'flowers' => $selectedFlowers,
                'total_stems' => $stemCount,
                'quantity' => 1,
                'flower_subtotal' => $flowerSubtotal,
                'additional_fee' => $additionalFee,
                'unit_price' => $itemSubtotal,
                'subtotal' => $itemSubtotal,
                'available' => $message === null,
                'message' => $message,
            ];
        }

        return $displayItems;
    }
}
