<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SalesReportController extends Controller
{
    public function __invoke(Request $request): View
    {
        $today = now()->toDateString();
        $request->merge([
            'start_date' => $request->query('start_date', now()->startOfMonth()->toDateString()),
            'end_date' => $request->query('end_date', $today),
        ]);
        $dates = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);

        $start = Carbon::createFromFormat('Y-m-d', $dates['start_date'])->startOfDay();
        $endExclusive = Carbon::createFromFormat('Y-m-d', $dates['end_date'])->addDay()->startOfDay();
        $ordersInPeriod = Order::query()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $endExclusive);

        $completedOrders = (clone $ordersInPeriod)
            ->where('status', Order::STATUS_COMPLETED);
        $cancelledOrders = (clone $ordersInPeriod)
            ->where('status', Order::STATUS_CANCELLED);

        $transactions = (clone $ordersInPeriod)
            ->whereIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])
            ->with(['items:id,order_id,item_type,item_name,quantity'])
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Order $order): array {
                $itemsSummary = $order->items
                    ->map(function (OrderItem $item): string {
                        $unit = match ($item->item_type) {
                            OrderItem::TYPE_READY_MADE => Str::plural('bouquet', $item->quantity),
                            OrderItem::TYPE_DIY => Str::plural('DIY bouquet', $item->quantity),
                            OrderItem::TYPE_FLOWER_STEM => Str::plural('stem', $item->quantity),
                            default => Str::plural('item', $item->quantity),
                        };

                        return $item->item_name.' × '.number_format($item->quantity).' '.$unit;
                    })
                    ->implode(', ');

                return [
                    'order' => $order,
                    'items_summary' => $itemsSummary !== '' ? $itemsSummary : '—',
                ];
            });

        $bestSellingItems = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', Order::STATUS_COMPLETED)
            ->where('orders.created_at', '>=', $start)
            ->where('orders.created_at', '<', $endExclusive)
            ->select('order_items.item_type')
            ->selectRaw("
                CASE
                    WHEN order_items.product_id IS NOT NULL THEN CONCAT('product:', order_items.product_id)
                    ELSE CONCAT('snapshot:', order_items.item_name)
                END AS item_key
            ")
            ->selectRaw('MAX(order_items.item_name) AS item_name')
            ->selectRaw('SUM(order_items.quantity) AS quantity_sold')
            ->selectRaw('SUM(order_items.subtotal) AS sales_value')
            ->groupBy('order_items.item_type')
            ->groupByRaw("
                CASE
                    WHEN order_items.product_id IS NOT NULL THEN CONCAT('product:', order_items.product_id)
                    ELSE CONCAT('snapshot:', order_items.item_name)
                END
            ")
            ->orderByDesc('quantity_sold')
            ->orderByDesc('sales_value')
            ->orderBy('item_name')
            ->limit(5)
            ->get()
            ->map(function (object $item): object {
                $item->type_label = match ($item->item_type) {
                    OrderItem::TYPE_READY_MADE => 'Ready-made bouquet',
                    OrderItem::TYPE_DIY => 'DIY bouquet',
                    OrderItem::TYPE_FLOWER_STEM => 'Individual flower',
                    default => ucfirst(str_replace('_', ' ', $item->item_type)),
                };
                $item->quantity_unit = match ($item->item_type) {
                    OrderItem::TYPE_READY_MADE => Str::plural('bouquet', (int) $item->quantity_sold),
                    OrderItem::TYPE_DIY => Str::plural('DIY bouquet', (int) $item->quantity_sold),
                    OrderItem::TYPE_FLOWER_STEM => Str::plural('stem', (int) $item->quantity_sold),
                    default => Str::plural('item', (int) $item->quantity_sold),
                };

                return $item;
            });

        return view('admin.reports.sales', [
            'startDate' => $dates['start_date'],
            'endDate' => $dates['end_date'],
            'completedCount' => (clone $completedOrders)->count(),
            'revenue' => (clone $completedOrders)->sum('total'),
            'cancelledCount' => (clone $cancelledOrders)->count(),
            'cancelledValue' => (clone $cancelledOrders)->sum('total'),
            'transactions' => $transactions,
            'bestSellingItems' => $bestSellingItems,
            'statuses' => Order::STATUSES,
        ]);
    }
}
