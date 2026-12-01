<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Services\Customer\CustomerCartService;
use App\Services\Customer\CustomerCheckoutService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CheckoutController extends Controller
{
    public function create(CustomerCartService $cart): View|RedirectResponse
    {
        $storedItems = $cart->storedItems();
        if ($storedItems === []) {
            return redirect()->route('customer.cart')->with('status', 'Add a bouquet to your cart before checking out.');
        }

        $paymentMethods = PaymentMethod::query()
            ->active()
            ->whereIn('type', [PaymentMethod::TYPE_QRIS, PaymentMethod::TYPE_BANK_TRANSFER])
            ->orderBy('display_name')
            ->get();
        $cartDisplayItems = $cart->itemsForDisplay();
        return view('customer.checkout', [
            'cartItems' => $cartDisplayItems,
            'cartTotal' => collect($cartDisplayItems)->sum(fn (array $item) => (float) ($item['subtotal'] ?? 0)),
            'availabilityMessage' => $cart->cartAvailabilityMessage($storedItems),
            'paymentMethods' => $paymentMethods,
            'paymentMethodOptions' => $paymentMethods->map(fn (PaymentMethod $method): array => [
                'id' => $method->getKey(),
                'type' => $method->type,
                'display_name' => $method->display_name,
                'account_name' => $method->account_name,
                'account_number' => $method->account_number,
                'qris_url' => $method->qris_image === null
                    ? null
                    : asset('storage/'.$method->qris_image),
                'qris_download_url' => $method->qris_image === null
                    ? null
                    : route('customer.payment-methods.qris.download', $method),
            ])->values()->all(),
            'minimumPickupDate' => today()->toDateString(),
        ]);
    }

    public function downloadQris(PaymentMethod $paymentMethod): StreamedResponse
    {
        $path = $paymentMethod->qris_image;
        abort_unless(
            $paymentMethod->type === PaymentMethod::TYPE_QRIS
                && is_string($path)
                && preg_match('#\Apayment-methods/[A-Za-z0-9._-]+\.(?:jpe?g|png|webp)\z#i', $path) === 1
                && Storage::disk('public')->exists($path),
            404,
        );

        return Storage::disk('public')->download($path, basename($path));
    }

    public function store(
        Request $request,
        CustomerCartService $cart,
        CustomerCheckoutService $checkout,
    ): RedirectResponse {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'whatsapp_number' => ['required', 'string', 'max:32'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'pickup_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'pickup_time' => ['required', 'date_format:H:i'],
            'payment_method_id' => [
                'required',
                'integer',
                Rule::exists('payment_methods', 'id')->where(function ($query): void {
                    $query->where('is_active', true)
                        ->whereIn('type', [PaymentMethod::TYPE_QRIS, PaymentMethod::TYPE_BANK_TRANSFER]);
                }),
            ],
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'payment_method_id.exists' => 'Choose an active QRIS or bank transfer payment method.',
            'payment_proof.required' => 'Upload your payment proof image to place the order.',
            'payment_proof.image' => 'The payment proof must be an image.',
            'payment_proof.mimes' => 'The payment proof must be a JPG, PNG, or WebP image.',
            'payment_proof.max' => 'The payment proof must not exceed 5 MB.',
        ]);

        $storedItems = $cart->storedItems();
        if ($storedItems === []) {
            return redirect()->route('customer.cart')->with('status', 'Your cart is empty.');
        }

        $proofPath = $request->file('payment_proof')?->store('payment-proofs', 'public');
        if (! is_string($proofPath)) {
            throw new RuntimeException('The payment proof could not be stored. Please try uploading it again.');
        }

        try {
            $order = $checkout->placeOrder($validated, $storedItems, $proofPath);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($proofPath);

            throw $exception;
        }

        $cart->saveItems([]);
        $receiptCodes = $request->session()->get('customer.authorized_receipt_codes', []);
        $receiptCodes = is_array($receiptCodes) ? $receiptCodes : [];
        $receiptCodes[] = $order->order_code;
        $request->session()->put('customer.authorized_receipt_codes', array_values(array_unique($receiptCodes)));

        return redirect()->route('customer.checkout.success', ['orderCode' => $order->order_code]);
    }

    public function success(string $orderCode, Request $request): View
    {
        $receiptCodes = $request->session()->get('customer.authorized_receipt_codes', []);
        $isAuthorized = is_array($receiptCodes)
            && in_array($orderCode, $receiptCodes, true);

        if (! $isAuthorized) {
            $legacyOrderCode = $request->session()->get('customer.last_order_code');
            $isAuthorized = is_string($legacyOrderCode)
                && hash_equals($legacyOrderCode, $orderCode);

            if ($isAuthorized) {
                $receiptCodes = is_array($receiptCodes) ? $receiptCodes : [];
                $receiptCodes[] = $legacyOrderCode;
                $request->session()->put('customer.authorized_receipt_codes', array_values(array_unique($receiptCodes)));
                $request->session()->forget('customer.last_order_code');
            }
        }

        abort_unless($isAuthorized, 404);

        $order = Order::query()
            ->with(['items.components', 'payments.paymentMethod'])
            ->where('order_code', $orderCode)
            ->firstOrFail();
        $receiptItems = $order->items->sortBy('id')->values();
        $payment = $order->payments->first();

        return view('customer.checkout-success', [
            'order' => $order,
            'receiptItems' => $receiptItems,
            'payment' => $payment,
            'orderStatusLabel' => Order::STATUSES[$order->status] ?? ucfirst(str_replace('_', ' ', $order->status)),
        ]);
    }
}
