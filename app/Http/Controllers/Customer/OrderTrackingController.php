<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderTrackingController extends Controller
{
    private const ORDER_NOT_FOUND = 'Order not found. Please check your order code and WhatsApp number.';

    public function verify(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_code' => ['required', 'string', 'max:255'],
            'whatsapp_number' => ['required', 'string', 'max:255'],
        ]);

        $request->session()->forget('customer.authorized_tracking_order_id');

        $order = Order::query()
            ->where('order_code', trim($validated['order_code']))
            ->first();

        if (
            ! $order
            || ! hash_equals(trim((string) $order->whatsapp_number), trim($validated['whatsapp_number']))
        ) {
            return back()
                ->withInput(['order_code' => $validated['order_code']])
                ->withErrors(['tracking' => self::ORDER_NOT_FOUND]);
        }

        $request->session()->put('customer.authorized_tracking_order_id', $order->getKey());

        return redirect()->route('customer.track.result');
    }

    public function show(Request $request): View|RedirectResponse
    {
        $orderId = $request->session()->get('customer.authorized_tracking_order_id');
        if (! is_numeric($orderId) || (int) $orderId < 1) {
            return redirect()->route('customer.track');
        }

        $order = Order::query()
            ->with([
                'items' => fn ($query) => $query->orderBy('id'),
                'items.product:id,image',
                'items.components.flower:id,image',
                'payments.paymentMethod:id,type,display_name',
                'statusHistory',
            ])
            ->find($orderId);

        if (! $order) {
            $request->session()->forget('customer.authorized_tracking_order_id');

            return redirect()->route('customer.track');
        }

        $statusLabels = [
            Order::STATUS_PENDING_CONFIRMATION => 'Waiting for Confirmation',
            Order::STATUS_CONFIRMED => 'Order Confirmed',
            Order::STATUS_PROCESSING => 'Preparing Your Order',
            Order::STATUS_READY_FOR_PICKUP => 'Ready for Pickup',
            Order::STATUS_COMPLETED => 'Completed',
            Order::STATUS_CANCELLED => 'Cancelled',
        ];
        $timelineStatuses = [
            Order::STATUS_PENDING_CONFIRMATION,
            Order::STATUS_CONFIRMED,
            Order::STATUS_PROCESSING,
            Order::STATUS_READY_FOR_PICKUP,
            Order::STATUS_COMPLETED,
        ];

        return view('customer.track-order-result', [
            'order' => $order,
            'statusLabels' => $statusLabels,
            'timelineStatuses' => $timelineStatuses,
            'statusHistory' => $order->statusHistory->keyBy('status'),
            'currentStatusIndex' => array_search($order->status, $timelineStatuses, true),
            'payment' => $order->payments->first(),
            'maskedWhatsapp' => $this->maskWhatsapp($order->whatsapp_number),
        ]);
    }

    private function maskWhatsapp(string $number): string
    {
        $number = trim($number);
        $length = mb_strlen($number);

        if ($length <= 2) {
            return str_repeat('•', max(4, $length));
        }

        return str_repeat('•', max(4, $length - 2)).mb_substr($number, -2);
    }
}
