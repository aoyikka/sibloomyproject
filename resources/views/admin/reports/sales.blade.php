@extends('layouts.admin')

@section('title', 'Sales Report')

@section('content')
    <style>
        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm;
            }

            body * {
                visibility: hidden !important;
            }

            #sales-report,
            #sales-report * {
                visibility: visible !important;
            }

            #sales-report {
                position: fixed;
                inset: 0;
                width: 100%;
                max-width: none;
                padding: 0;
                color: #1e293b;
            }

            #sales-report .no-print {
                display: none !important;
            }

            #sales-report .overflow-x-auto {
                overflow: visible !important;
            }

            #sales-report table {
                width: 100% !important;
                min-width: 0 !important;
                border-collapse: collapse;
                font-size: 9pt;
            }

            #sales-report th,
            #sales-report td {
                padding: 5px !important;
                border-bottom: 1px solid #e2e8f0;
            }

            #sales-report .report-card {
                break-inside: avoid;
                box-shadow: none !important;
            }

            #sales-report section {
                break-inside: avoid;
            }
        }
    </style>

    <div id="sales-report" class="mx-auto max-w-7xl">
        <form method="GET" action="{{ route('admin.reports.sales') }}" class="no-print mb-6 rounded-2xl border border-rose-100 bg-white p-5 shadow-sm sm:p-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto] lg:items-end">
                <div>
                    <label for="start-date" class="mb-1.5 block text-sm font-medium text-slate-600">Start date</label>
                    <input id="start-date" name="start_date" type="date" value="{{ $startDate }}" required
                        class="block w-full rounded-xl border border-rose-100 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                </div>
                <div>
                    <label for="end-date" class="mb-1.5 block text-sm font-medium text-slate-600">End date</label>
                    <input id="end-date" name="end_date" type="date" value="{{ $endDate }}" required
                        class="block w-full rounded-xl border border-rose-100 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-rose-400 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">Generate Report</button>
                    <button type="button" onclick="window.print()" class="inline-flex items-center justify-center rounded-xl border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-600 transition hover:bg-rose-50 focus:outline-none focus:ring-4 focus:ring-rose-100">Print / Save as PDF</button>
                </div>
            </div>
            @if ($errors->any())
                <div role="alert" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif
        </form>

        <header class="mb-6 border-b border-rose-100 pb-5">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-rose-500">SIBLOOMY</p>
            <h2 class="mt-1 text-2xl font-semibold text-slate-800 sm:text-3xl">Sales Report</h2>
            <p class="mt-2 text-sm text-slate-500">
                {{ \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $startDate)->format('M j, Y') }}
                – {{ \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $endDate)->format('M j, Y') }}
            </p>
        </header>

        <section aria-label="Sales summary" class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="report-card rounded-2xl border border-rose-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Total Revenue</p>
                <p class="mt-2 text-2xl font-semibold text-slate-800">Rp {{ number_format((float) $revenue, 0, ',', '.') }}</p>
            </article>
            <article class="report-card rounded-2xl border border-rose-100 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Completed Orders</p>
                <p class="mt-2 text-2xl font-semibold text-slate-800">{{ number_format($completedCount) }}</p>
            </article>
            <article class="report-card rounded-2xl border border-rose-100 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Cancelled Orders</p>
                <p class="mt-2 text-2xl font-semibold text-slate-800">{{ number_format($cancelledCount) }}</p>
            </article>
            <article class="report-card rounded-2xl border border-rose-100 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Cancelled Value</p>
                <p class="mt-2 text-2xl font-semibold text-slate-800">Rp {{ number_format((float) $cancelledValue, 0, ',', '.') }}</p>
            </article>
        </section>

        <section aria-labelledby="transactions-heading" class="mb-8 overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm">
            <div class="border-b border-rose-50 px-5 py-4">
                <h3 id="transactions-heading" class="text-lg font-semibold text-slate-800">Sales Transactions</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-rose-50/60 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Order code</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Order date</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Customer</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Items</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-50">
                        @forelse ($transactions as $transaction)
                            @php($order = $transaction['order'])
                            <tr class="align-top">
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-700">{{ $order->order_code }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $order->created_at->format('M j, Y') }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $order->customer_name }}</td>
                                <td class="max-w-sm px-4 py-3 text-slate-600">{{ $transaction['items_summary'] }}</td>
                                <td class="px-4 py-3">
                                    <span @class([
                                        'inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                        'bg-emerald-50 text-emerald-700' => $order->status === \App\Models\Order::STATUS_COMPLETED,
                                        'bg-rose-50 text-rose-700' => $order->status === \App\Models\Order::STATUS_CANCELLED,
                                    ])>{{ $statuses[$order->status] ?? ucfirst($order->status) }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-slate-700">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">No completed or cancelled orders in this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section aria-labelledby="best-sellers-heading" class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm">
            <div class="border-b border-rose-50 px-5 py-4">
                <h3 id="best-sellers-heading" class="text-lg font-semibold text-slate-800">Best-selling Items</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[620px] text-left text-sm">
                    <thead class="bg-rose-50/60 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Item</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Type</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Quantity sold</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Sales value</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-50">
                        @forelse ($bestSellingItems as $item)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-700">{{ $item->item_name }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $item->type_label }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-slate-600">{{ number_format((int) $item->quantity_sold) }} {{ $item->quantity_unit }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-slate-700">Rp {{ number_format((float) $item->sales_value, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">No completed item sales in this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
