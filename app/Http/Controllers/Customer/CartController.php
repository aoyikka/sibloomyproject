<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Flower;
use App\Models\Product;
use App\Services\Customer\CustomerCartService;
use App\Services\Customer\DiyAdditionalPricingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CartController extends Controller
{
    public function index(CustomerCartService $cart): View
    {
        $cartItems = $cart->itemsForDisplay();
        $cartTotal = collect($cartItems)->sum(fn (array $item) => (float) ($item['subtotal'] ?? 0));

        return view('customer.cart', [
            'cartItems' => $cartItems,
            'cartTotal' => $cartTotal,
            'availabilityMessage' => $cart->cartAvailabilityMessage($cart->storedItems()),
        ]);
    }

    public function storeProduct(Request $request, Product $product, CustomerCartService $cart): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CustomerCartService::MAX_PRODUCT_QUANTITY],
        ]);

        $items = $cart->storedItems();
        $key = 'product-'.$product->getKey();
        $existing = $items[$key] ?? null;
        $currentQuantity = is_array($existing) && ($existing['type'] ?? null) === 'ready_made'
            ? max(0, (int) ($existing['quantity'] ?? 0))
            : 0;
        $quantity = $currentQuantity + (int) $validated['quantity'];

        if ($quantity > CustomerCartService::MAX_PRODUCT_QUANTITY) {
            return back()
                ->withErrors(['quantity' => 'You can add up to '.CustomerCartService::MAX_PRODUCT_QUANTITY.' of this bouquet.'])
                ->withInput();
        }

        $items[$key] = [
            'type' => 'ready_made',
            'product_id' => (int) $product->getKey(),
            'quantity' => $quantity,
        ];

        $availabilityMessage = $cart->cartAvailabilityMessage($items);
        if ($availabilityMessage !== null) {
            return back()->withErrors(['quantity' => $availabilityMessage])->withInput();
        }

        $cart->saveItems($items);

        return redirect()->route('customer.cart')->with('status', 'Bouquet added to your cart.');
    }

    public function updateProduct(Request $request, Product $product, CustomerCartService $cart): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CustomerCartService::MAX_PRODUCT_QUANTITY],
        ]);

        $items = $cart->storedItems();
        $key = 'product-'.$product->getKey();
        abort_unless(
            isset($items[$key]) && is_array($items[$key]) && ($items[$key]['type'] ?? null) === 'ready_made',
            404,
        );

        $items[$key]['quantity'] = (int) $validated['quantity'];
        $availabilityMessage = $cart->cartAvailabilityMessage($items);
        if ($availabilityMessage !== null) {
            return back()->withErrors(['quantity' => $availabilityMessage])->withInput();
        }

        $cart->saveItems($items);

        return redirect()->route('customer.cart')->with('status', 'Cart quantity updated.');
    }

    public function storeFlowerStem(Request $request, Flower $flower, CustomerCartService $cart): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
        ]);
        abort_unless($flower->is_active, 404);

        $items = $cart->storedItems();
        $key = 'flower-'.$flower->getKey();
        $existing = $items[$key] ?? null;
        $currentQuantity = is_array($existing) && ($existing['type'] ?? null) === 'flower_stem'
            ? max(0, (int) ($existing['quantity'] ?? 0))
            : 0;
        $quantity = $currentQuantity + (int) $validated['quantity'];
        if ($quantity > 4294967295) {
            return back()
                ->withErrors(['quantity' => 'The selected stem quantity exceeds the supported limit.'])
                ->withInput();
        }

        $items[$key] = [
            'type' => 'flower_stem',
            'flower_id' => (int) $flower->getKey(),
            'quantity' => $quantity,
        ];
        $availabilityMessage = $cart->cartAvailabilityMessage($items);
        if ($availabilityMessage !== null) {
            return back()->withErrors(['quantity' => $availabilityMessage])->withInput();
        }

        $cart->saveItems($items);

        return redirect()->route('customer.cart')->with('status', 'Flower stems added to your cart.');
    }

    public function updateFlowerStem(Request $request, Flower $flower, CustomerCartService $cart): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
        ]);
        $items = $cart->storedItems();
        $key = 'flower-'.$flower->getKey();
        abort_unless(
            isset($items[$key]) && is_array($items[$key]) && ($items[$key]['type'] ?? null) === 'flower_stem',
            404,
        );

        $items[$key]['quantity'] = (int) $validated['quantity'];
        $availabilityMessage = $cart->cartAvailabilityMessage($items);
        if ($availabilityMessage !== null) {
            return back()->withErrors(['quantity' => $availabilityMessage])->withInput();
        }

        $cart->saveItems($items);

        return redirect()->route('customer.cart')->with('status', 'Flower stem quantity updated.');
    }

    public function storeDiy(
        Request $request,
        CustomerCartService $cart,
        DiyAdditionalPricingService $diyPricing,
    ): RedirectResponse
    {
        $validated = $request->validate([
            'flowers' => ['required', 'array', 'min:1'],
            'flowers.*.flower_id' => ['required', 'integer', 'distinct', 'exists:flowers,id'],
            'flowers.*.quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'note' => ['nullable', 'string', 'max:300'],
            'edit_item_key' => ['nullable', 'string', 'max:100'],
        ]);

        $quantities = collect($validated['flowers'])
            ->mapWithKeys(fn (array $selection): array => [
                (int) $selection['flower_id'] => (int) $selection['quantity'],
            ])
            ->all();
        $flowers = Flower::query()
            ->whereIn('id', array_keys($quantities))
            ->get()
            ->keyBy('id');

        $availabilityMessage = $cart->diyAvailabilityMessage($flowers, $quantities);
        if ($availabilityMessage !== null) {
            return back()->withErrors(['flowers' => $availabilityMessage])->withInput();
        }

        $pricingTier = $diyPricing->tierForStemCount(array_sum($quantities));
        if ($pricingTier === null) {
            return back()
                ->withErrors(['flowers' => 'This bouquet size is above the configured DIY pricing tiers. Please choose fewer stems or contact us.'])
                ->withInput();
        }

        $items = $cart->storedItems();
        $key = $validated['edit_item_key'] ?? null;
        if ($key !== null) {
            abort_unless(
                isset($items[$key]) && is_array($items[$key]) && ($items[$key]['type'] ?? null) === 'diy',
                404,
            );
        } else {
            $key = 'diy-'.Str::uuid();
        }

        $items[$key] = [
            'type' => 'diy',
            'flowers' => $quantities,
            'note' => $validated['note'] ?? null,
            'additional_fee' => $pricingTier->additional_fee,
        ];

        $availabilityMessage = $cart->cartAvailabilityMessage($items);
        if ($availabilityMessage !== null) {
            return back()->withErrors(['flowers' => $availabilityMessage])->withInput();
        }

        $cart->saveItems($items);

        return redirect()->route('customer.cart')->with(
            'status',
            isset($validated['edit_item_key'])
                ? 'Your custom bouquet was updated.'
                : 'Your custom bouquet was added to the cart.',
        );
    }

    public function removeItem(string $itemKey, CustomerCartService $cart): RedirectResponse
    {
        $items = $cart->storedItems();
        abort_unless(array_key_exists($itemKey, $items), 404);

        unset($items[$itemKey]);
        $cart->saveItems($items);

        return redirect()->route('customer.cart')->with('status', 'Item removed from your cart.');
    }
}
