<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Admin\OrderWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(array_keys(Order::STATUSES))],
            'pickup_date' => ['nullable', 'date'],
        ]);
        $search = trim($filters['search'] ?? '');

        $orders = Order::query()
            ->with(['payments:id,order_id,status'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('order_code', 'like', '%'.$search.'%')
                        ->orWhere('customer_name', 'like', '%'.$search.'%')
                        ->orWhere('whatsapp_number', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['pickup_date'] ?? null, fn ($query, $date) => $query->whereDate('pickup_date', $date))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => [
                'search' => $search,
                'status' => $filters['status'] ?? '',
                'pickup_date' => $filters['pickup_date'] ?? '',
            ],
            'statuses' => Order::STATUSES,
        ]);
    }

    public function show(Order $order): View
    {
        $order->load([
            'items' => fn ($query) => $query->orderBy('id'),
            'items.components' => fn ($query) => $query->orderBy('id'),
            'payments' => fn ($query) => $query->with('paymentMethod')->orderBy('id'),
        ]);

        return view('admin.orders.show', [
            'order' => $order,
            'statuses' => Order::STATUSES,
        ]);
    }

    public function confirm(Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $workflow->confirm($order);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Order confirmed and payment verified.');
    }

    public function reject(Request $request, Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);
        $workflow->reject($order, trim($validated['reason']));

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Order rejected and cancelled.');
    }

    public function startProcessing(Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $workflow->startProcessing($order);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Processing started and flower inventory deducted.');
    }

    public function markReadyForPickup(Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $workflow->markReadyForPickup($order);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Order marked ready for pickup.');
    }

    public function complete(Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $workflow->complete($order);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Order marked completed.');
    }
}
