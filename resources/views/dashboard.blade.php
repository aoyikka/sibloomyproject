@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="mb-7">
        <p class="text-sm text-slate-500">Here is your shop at a glance.</p>
    </div>

    <section aria-label="Store overview" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @php
            $summaryCards = [
                ['label' => 'Active products', 'value' => $activeProductCount, 'description' => 'Ready-made bouquets', 'icon' => 'M4 7.5 12 3l8 4.5v9L12 21l-8-4.5zM4 7.5l8 4.5 8-4.5M12 12v9', 'tone' => 'rose'],
                ['label' => 'Flower varieties', 'value' => $flowerVarietyCount, 'description' => 'Across all categories', 'icon' => 'M12 12c-5-1-6-5-5-9 4 1 6 4 5 9ZM12 12c1-5 5-6 9-5-1 4-4 6-9 5ZM12 12c-1 5-5 6-9 5 1-4 4-6 9-5ZM12 12v9', 'tone' => 'fuchsia'],
                ['label' => 'Pending confirmation', 'value' => $pendingConfirmationCount, 'description' => 'Awaiting review', 'icon' => 'M12 8v4l3 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z', 'tone' => 'amber'],
                ['label' => 'Processing', 'value' => $processingCount, 'description' => 'Currently being prepared', 'icon' => 'M4 12h4l3 8 5-16 3 8h3', 'tone' => 'violet'],
                ['label' => 'Low-stock flowers', 'value' => $lowStockFlowerCount, 'description' => 'At or below ' . $lowStockThreshold . ' stems', 'icon' => 'M12 3 2.8 20h18.4L12 3ZM12 9v5m0 3h.01', 'tone' => 'orange'],
            ];
        @endphp

        @foreach ($summaryCards as $card)
            <article class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/50">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-500">{{ $card['label'] }}</p>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-800">{{ number_format($card['value']) }}</p>
                    </div>
                    <span @class([
                        'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl',
                        'bg-rose-50 text-rose-500' => $card['tone'] === 'rose',
                        'bg-fuchsia-50 text-fuchsia-500' => $card['tone'] === 'fuchsia',
                        'bg-amber-50 text-amber-500' => $card['tone'] === 'amber',
                        'bg-violet-50 text-violet-500' => $card['tone'] === 'violet',
                        'bg-orange-50 text-orange-500' => $card['tone'] === 'orange',
                    ])>
                        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <path d="{{ $card['icon'] }}" />
                        </svg>
                    </span>
                </div>
                <p class="mt-4 text-xs text-slate-400">{{ $card['description'] }}</p>
            </article>
        @endforeach
    </section>

    <section aria-labelledby="recent-orders-title" class="mt-7 overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-rose-50 px-5 py-5 sm:px-6">
            <div>
                <h2 id="recent-orders-title" class="text-base font-semibold text-slate-800">Recent orders</h2>
                <p class="mt-1 text-sm text-slate-500">The latest orders received by your shop.</p>
            </div>
            <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-medium text-rose-600">Latest {{ $recentOrders->count() }}</span>
        </div>

        @if ($recentOrders->isEmpty())
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-400">
                    <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 3h12l2 3v15H4V6zM4 8h16M8 12h8M8 16h5" />
                    </svg>
                </span>
                <p class="mt-4 text-sm font-medium text-slate-700">No orders yet</p>
                <p class="mt-1 text-sm text-slate-400">New orders will appear here.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="bg-rose-50/50 text-xs uppercase tracking-wide text-slate-400">
                        <tr>
                            <th scope="col" class="px-6 py-3 font-medium">Order</th>
                            <th scope="col" class="px-6 py-3 font-medium">Customer</th>
                            <th scope="col" class="px-6 py-3 font-medium">Pickup date</th>
                            <th scope="col" class="px-6 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-50">
                        @foreach ($recentOrders as $order)
                            @php
                                $statusClasses = match ($order->status) {
                                    'pending_confirmation' => 'bg-amber-50 text-amber-700',
                                    'confirmed' => 'bg-sky-50 text-sky-700',
                                    'processing' => 'bg-violet-50 text-violet-700',
                                    'ready_for_pickup' => 'bg-emerald-50 text-emerald-700',
                                    'completed' => 'bg-slate-100 text-slate-600',
                                    'cancelled' => 'bg-rose-50 text-rose-600',
                                    default => 'bg-slate-100 text-slate-600',
                                };
                            @endphp
                            <tr class="transition hover:bg-rose-50/30">
                                <td class="whitespace-nowrap px-6 py-4 font-semibold text-slate-700">{{ $order->order_code }}</td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">{{ $order->customer_name }}</td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">{{ $order->pickup_date->format('M j, Y') }}</td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-medium', $statusClasses])>
                                        {{ \Illuminate\Support\Str::headline($order->status) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
