<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Flower;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    private const LOW_STOCK_THRESHOLD = 10;

    public function __invoke(): View
    {
        $orderCounts = Order::query()
            ->whereIn('status', [
                Order::STATUS_PENDING_CONFIRMATION,
                Order::STATUS_PROCESSING,
            ])
            ->select('status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('dashboard', [
            'activeProductCount' => Product::query()->where('is_active', true)->count(),
            'flowerVarietyCount' => Flower::query()->count(),
            'pendingConfirmationCount' => $orderCounts->get(Order::STATUS_PENDING_CONFIRMATION, 0),
            'processingCount' => $orderCounts->get(Order::STATUS_PROCESSING, 0),
            'lowStockFlowerCount' => Flower::query()
                ->where('stock', '<=', self::LOW_STOCK_THRESHOLD)
                ->count(),
            'lowStockThreshold' => self::LOW_STOCK_THRESHOLD,
            'recentOrders' => Order::query()
                ->latest()
                ->limit(8)
                ->get([
                    'id',
                    'order_code',
                    'customer_name',
                    'pickup_date',
                    'status',
                    'created_at',
                ]),
        ]);
    }
}
