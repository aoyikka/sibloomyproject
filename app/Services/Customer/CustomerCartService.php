<?php

namespace App\Services\Customer;

use App\Models\Flower;
use App\Models\Product;
use Illuminate\Support\Collection;

class CustomerCartService
{
    private const SESSION_KEY = 'customer_cart.items';

    public const MAX_PRODUCT_QUANTITY = 99;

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

            return ($item['type'] ?? null) === 'diy' ? 1 : 0;
        });
    }

    public function maximumReadyMadeQuantity(Product $product): int
    {
        $product->loadMissing('ingredients.flower');

        if (! $product->is_active || $product->ingredients->isEmpty()) {
            return 0;
        }

        $maximum = self::MAX_PRODUCT_QUANTITY;

        foreach ($product->ingredients as $ingredient) {
            $flower = $ingredient->flower;
            if (! $flower || ! $flower->is_active || $ingredient->stems_required < 1) {
                return 0;
            }

            $maximum = min($maximum, intdiv($flower->stock, $ingredient->stems_required));
        }

        return max(0, $maximum);
    }

    public function readyMadeAvailabilityMessage(Product $product, int $quantity): ?string
    {
        if (! $product->is_active) {
            return 'This bouquet is no longer available.';
        }

        if ($quantity < 1) {
            return 'Choose at least one bouquet.';
        }

        $maximum = $this->maximumReadyMadeQuantity($product);
        if ($maximum === 0) {
            return 'This bouquet is temporarily unavailable because its flower composition is out of stock.';
        }

        if ($quantity > $maximum) {
            return "Only {$maximum} of this bouquet can currently be made with available flower stock.";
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

            if ($quantity < 1) {
                return 'Flower quantities must be at least one stem.';
            }

            if ($quantity > $flower->stock) {
                return "Only {$flower->stock} stems of {$flower->name} are currently available.";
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
            }
        }

        $flowers = Flower::query()
            ->whereIn('id', $flowerIds->filter(fn ($id) => is_numeric($id) && (int) $id > 0)->unique())
            ->get()
            ->keyBy('id');
        $requiredByFlower = [];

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

                if ($quantity < 1 || $product->ingredients->isEmpty()) {
                    return 'A ready-made bouquet in your cart has an invalid or unavailable composition. Remove it before changing your cart.';
                }

                foreach ($product->ingredients as $ingredient) {
                    $flower = $flowers->get($ingredient->flower_id);
                    if (! $flower || ! $flower->is_active || $ingredient->stems_required < 1) {
                        return 'A flower in a ready-made bouquet is no longer available. Remove that bouquet before changing your cart.';
                    }

                    $requiredByFlower[$flower->id] = ($requiredByFlower[$flower->id] ?? 0)
                        + ($quantity * $ingredient->stems_required);
                }
            } elseif (($item['type'] ?? null) === 'diy') {
                $selectedFlowers = $item['flowers'] ?? null;
                if (! is_array($selectedFlowers) || $selectedFlowers === []) {
                    return 'A DIY bouquet in your cart has no flowers selected. Remove it before changing your cart.';
                }

                foreach ($selectedFlowers as $flowerId => $quantity) {
                    $flower = $flowers->get((int) $flowerId);
                    $quantity = (int) $quantity;

                    if (! $flower || ! $flower->is_active) {
                        return 'A flower in a DIY bouquet is no longer available. Remove that bouquet before changing your cart.';
                    }

                    if ($quantity < 1) {
                        return 'A DIY bouquet in your cart has an invalid flower quantity. Remove it before changing your cart.';
                    }

                    $requiredByFlower[$flower->id] = ($requiredByFlower[$flower->id] ?? 0) + $quantity;
                }
            }
        }

        foreach ($requiredByFlower as $flowerId => $required) {
            $flower = $flowers->get($flowerId);
            if ($required > $flower->stock) {
                return "Your cart needs {$required} stems of {$flower->name}, but only {$flower->stock} are available. Update or remove an item.";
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
            if (is_array($item) && ($item['type'] ?? null) === 'diy' && is_array($item['flowers'] ?? null)) {
                $flowerIds = $flowerIds->merge(array_keys($item['flowers']));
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

            if (($item['type'] ?? null) !== 'diy') {
                continue;
            }

            $quantities = is_array($item['flowers'] ?? null) ? $item['flowers'] : [];
            $selectedFlowers = [];
            $subtotal = 0.0;
            $hasPricesForAll = $quantities !== [];

            foreach ($quantities as $flowerId => $quantity) {
                $flower = $diyFlowers->get((int) $flowerId);
                $quantity = max(0, (int) $quantity);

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
            $displayItems[] = [
                'key' => (string) $key,
                'type' => 'diy',
                'name' => 'DIY bouquet',
                'note' => is_string($item['note'] ?? null) ? $item['note'] : null,
                'flowers' => $selectedFlowers,
                'quantity' => 1,
                'unit_price' => $hasPricesForAll ? round($subtotal, 2) : null,
                'subtotal' => $hasPricesForAll ? round($subtotal, 2) : null,
                'available' => $message === null,
                'message' => $message,
            ];
        }

        return $displayItems;
    }
}
