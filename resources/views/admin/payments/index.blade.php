@extends('layouts.admin')

@section('title', 'Payments')

@section('content')
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <p class="text-sm text-slate-500">Inspect payment records and proofs. Payment verification stays with order confirmation.</p>
        <a href="{{ route('admin.payment-methods.index') }}" class="inline-flex justify-center rounded-xl border border-rose-100 bg-white px-4 py-2.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50">Manage payment methods</a>
    </div>

    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
        <form method="GET" action="{{ route('admin.payments.index') }}" class="grid gap-3 border-b border-rose-50 p-5 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_13rem_15rem_auto] lg:items-end sm:p-6">
            <div>
                <label for="payment-search" class="mb-1.5 block text-xs font-medium text-slate-500">Search payments</label>
                <input id="payment-search" name="search" type="search" value="{{ $filters['search'] }}" placeholder="Order code or customer name..."
                    class="block w-full rounded-xl border border-rose-100 px-4 py-2.5 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
            </div>
            <div>
                <label for="payment-status" class="mb-1.5 block text-xs font-medium text-slate-500">Payment status</label>
                <select id="payment-status" name="status" class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-2.5 text-sm text-slate-600 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                    <option value="">All statuses</option>
                    <option value="pending" @selected($filters['status'] === 'pending')>Pending</option>
                    <option value="verified" @selected($filters['status'] === 'verified')>Verified</option>
                    <option value="rejected" @selected($filters['status'] === 'rejected')>Rejected</option>
                </select>
            </div>
            <div>
                <label for="payment-method" class="mb-1.5 block text-xs font-medium text-slate-500">Payment method</label>
                <select id="payment-method" name="payment_method_id" class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-2.5 text-sm text-slate-600 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                    <option value="">All methods</option>
                    @foreach ($paymentMethods as $method)
                        <option value="{{ $method->id }}" @selected((string) $filters['payment_method_id'] === (string) $method->id)>{{ $method->display_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">Apply</button>
                @if ($filters['search'] !== '' || $filters['status'] !== '' || $filters['payment_method_id'] !== '')
                    <a href="{{ route('admin.payments.index') }}" class="inline-flex items-center rounded-xl px-3 py-2.5 text-sm font-medium text-slate-500 hover:bg-rose-50 hover:text-rose-600">Clear</a>
                @endif
            </div>
        </form>

        @if ($payments->isEmpty())
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-400">
                    <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18v13H3zM3 10h18M7 15h4" /></svg>
                </span>
                <p class="mt-4 text-sm font-medium text-slate-700">No payment records found</p>
                <p class="mt-1 text-sm text-slate-400">Payment records submitted with orders will appear here.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1050px] text-left text-sm">
                    <thead class="bg-rose-50/50 text-xs uppercase tracking-wide text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Order</th>
                            <th scope="col" class="px-5 py-3 font-medium">Customer</th>
                            <th scope="col" class="px-5 py-3 font-medium">Payment method</th>
                            <th scope="col" class="px-5 py-3 font-medium">Amount</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status</th>
                            <th scope="col" class="px-5 py-3 font-medium">Submitted / verified</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-50">
                        @foreach ($payments as $payment)
                            @php
                                $statusClass = match ($payment->status) {
                                    'verified' => 'bg-emerald-50 text-emerald-700',
                                    'rejected' => 'bg-rose-50 text-rose-700',
                                    default => 'bg-amber-50 text-amber-700',
                                };
                            @endphp
                            <tr class="align-top transition hover:bg-rose-50/30">
                                <td class="whitespace-nowrap px-5 py-4">
                                    @if ($payment->order)
                                        <a href="{{ route('admin.orders.show', $payment->order) }}" class="font-semibold text-rose-600 hover:text-rose-700">{{ $payment->order->order_code }}</a>
                                    @else
                                        <span class="text-slate-400">Order unavailable</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-slate-700">{{ $payment->order?->customer_name ?? '—' }}</td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-700">{{ $payment->paymentMethod?->display_name ?? 'Method unavailable' }}</p>
                                    <p class="mt-1 text-xs text-slate-400">{{ ucfirst(str_replace('_', ' ', $payment->paymentMethod?->type ?? 'unknown')) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-700">{{ number_format((float) $payment->amount, 2) }}</td>
                                <td class="whitespace-nowrap px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $statusClass }}">{{ ucfirst($payment->status) }}</span></td>
                                <td class="whitespace-nowrap px-5 py-4 text-xs text-slate-500">
                                    <p>{{ $payment->created_at->format('M j, Y · g:i A') }}</p>
                                    @if ($payment->verified_at)
                                        <p class="mt-1 text-emerald-700">Verified {{ $payment->verified_at->format('M j, Y · g:i A') }}</p>
                                    @else
                                        <p class="mt-1 text-slate-400">Not verified</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <a href="{{ route('admin.payments.show', $payment) }}" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50">View details</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($payments->hasPages())
                <div class="flex flex-col gap-3 border-t border-rose-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="text-sm text-slate-500">Showing {{ $payments->firstItem() }}–{{ $payments->lastItem() }} of {{ number_format($payments->total()) }} payments</p>
                    {{ $payments->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection
