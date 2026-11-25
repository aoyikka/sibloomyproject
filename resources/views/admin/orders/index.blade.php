@extends('layouts.admin')

@section('title', 'Orders')

@section('content')
    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="grid gap-3 border-b border-rose-50 p-5 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_13rem_13rem_auto] lg:items-end sm:p-6">
            <div>
                <label for="order-search" class="mb-1.5 block text-xs font-medium text-slate-500">Search orders</label>
                <input id="order-search" name="search" type="search" value="{{ $filters['search'] }}" placeholder="Code, customer, or WhatsApp..."
                    class="block w-full rounded-xl border border-rose-100 px-4 py-2.5 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
            </div>
            <div>
                <label for="order-status" class="mb-1.5 block text-xs font-medium text-slate-500">Order status</label>
                <select id="order-status" name="status" class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-2.5 text-sm text-slate-600 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="pickup-date" class="mb-1.5 block text-xs font-medium text-slate-500">Pickup date</label>
                <input id="pickup-date" name="pickup_date" type="date" value="{{ $filters['pickup_date'] }}"
                    class="block w-full rounded-xl border border-rose-100 px-4 py-2.5 text-sm text-slate-600 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">Apply</button>
                @if ($filters['search'] !== '' || $filters['status'] !== '' || $filters['pickup_date'] !== '')
                    <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center rounded-xl px-3 py-2.5 text-sm font-medium text-slate-500 hover:bg-rose-50 hover:text-rose-600">Clear</a>
                @endif
            </div>
        </form>

        @if ($orders->isEmpty())
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-400">
                    <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12l2 3v15H4V6zM8 10h8M8 14h8M8 18h5" /></svg>
                </span>
                <p class="mt-4 text-sm font-medium text-slate-700">No orders found</p>
                <p class="mt-1 text-sm text-slate-400">Orders will appear here when customers check out.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1050px] text-left text-sm">
                    <thead class="bg-rose-50/50 text-xs uppercase tracking-wide text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Order</th>
                            <th scope="col" class="px-5 py-3 font-medium">Customer</th>
                            <th scope="col" class="px-5 py-3 font-medium">Pickup</th>
                            <th scope="col" class="px-5 py-3 font-medium">Total</th>
                            <th scope="col" class="px-5 py-3 font-medium">Payment</th>
                            <th scope="col" class="px-5 py-3 font-medium">Order status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-50">
                        @foreach ($orders as $order)
                            @php
                                $statusClass = match ($order->status) {
                                    'pending_confirmation' => 'bg-amber-50 text-amber-700',
                                    'confirmed' => 'bg-sky-50 text-sky-700',
                                    'processing' => 'bg-violet-50 text-violet-700',
                                    'ready_for_pickup' => 'bg-emerald-50 text-emerald-700',
                                    'completed' => 'bg-slate-100 text-slate-600',
                                    default => 'bg-rose-50 text-rose-700',
                                };
                            @endphp
                            <tr class="align-top transition hover:bg-rose-50/30">
                                <td class="whitespace-nowrap px-5 py-4">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-rose-600 hover:text-rose-700">{{ $order->order_code }}</a>
                                    <p class="mt-1 text-xs text-slate-400">Placed {{ $order->created_at->format('M j, Y') }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-700">{{ $order->customer_name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $order->whatsapp_number }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                    <p>{{ $order->pickup_date->format('M j, Y') }}</p>
                                    <p class="mt-1 text-xs text-slate-400">{{ \Illuminate\Support\Carbon::parse($order->pickup_time)->format('g:i A') }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-700">{{ number_format((float) $order->total, 2) }}</td>
                                <td class="px-5 py-4">
                                    @forelse ($order->payments->pluck('status')->unique() as $paymentStatus)
                                        @php
                                            $paymentClass = match ($paymentStatus) {
                                                'verified' => 'bg-emerald-50 text-emerald-700',
                                                'rejected' => 'bg-rose-50 text-rose-700',
                                                default => 'bg-amber-50 text-amber-700',
                                            };
                                        @endphp
                                        <span class="mb-1 inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $paymentClass }}">{{ ucfirst($paymentStatus) }}</span>
                                    @empty
                                        <span class="text-xs text-slate-400">No payment</span>
                                    @endforelse
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $statusClass }}">{{ $statuses[$order->status] ?? ucfirst(str_replace('_', ' ', $order->status)) }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($orders->hasPages())
                <div class="flex flex-col gap-3 border-t border-rose-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="text-sm text-slate-500">Showing {{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ number_format($orders->total()) }} orders</p>
                    <div class="flex items-center gap-1">
                        @if ($orders->onFirstPage())
                            <span aria-disabled="true" class="rounded-lg px-3 py-2 text-sm text-slate-300">Previous</span>
                        @else
                            <a href="{{ $orders->previousPageUrl() }}" rel="prev" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">Previous</a>
                        @endif
                        @foreach ($orders->getUrlRange(max(1, $orders->currentPage() - 1), min($orders->lastPage(), $orders->currentPage() + 1)) as $page => $url)
                            @if ($page === $orders->currentPage())
                                <span aria-current="page" class="rounded-lg bg-rose-400 px-3 py-2 text-sm font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">{{ $page }}</a>
                            @endif
                        @endforeach
                        @if ($orders->hasMorePages())
                            <a href="{{ $orders->nextPageUrl() }}" rel="next" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">Next</a>
                        @else
                            <span aria-disabled="true" class="rounded-lg px-3 py-2 text-sm text-slate-300">Next</span>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    </section>
@endsection
