@extends('layouts.admin')

@section('title', 'Order '.$order->order_code)

@section('content')
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.orders.index') }}" class="text-sm font-medium text-rose-500 hover:text-rose-700">← Orders</a>
            <p class="mt-2 text-sm text-slate-500">Review customer details, bouquet snapshots, and payment proof.</p>
        </div>
        <span class="inline-flex w-fit rounded-full bg-rose-50 px-3 py-1.5 text-sm font-semibold text-rose-700">{{ $statuses[$order->status] ?? ucfirst(str_replace('_', ' ', $order->status)) }}</span>
    </div>

    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <p class="font-semibold">Unable to update this order.</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_21rem]">
        <div class="space-y-5">
            <section class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/50 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-rose-50 pb-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-rose-400">Order code</p>
                        <h2 class="mt-1 text-xl font-semibold text-slate-800">{{ $order->order_code }}</h2>
                    </div>
                    <span class="text-xs text-slate-400">Placed {{ $order->created_at->format('M j, Y · g:i A') }}</span>
                </div>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Customer</p>
                        <p class="mt-2 font-semibold text-slate-700">{{ $order->customer_name }}</p>
                        <p class="mt-1 text-sm text-slate-600">{{ $order->whatsapp_number }}</p>
                        @if ($order->customer_email)
                            <a href="mailto:{{ $order->customer_email }}" class="mt-1 inline-block text-sm text-rose-600 hover:underline">{{ $order->customer_email }}</a>
                        @else
                            <p class="mt-1 text-sm text-slate-400">No email provided</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Pickup</p>
                        <p class="mt-2 font-semibold text-slate-700">{{ $order->pickup_date->format('l, M j, Y') }}</p>
                        <p class="mt-1 text-sm text-slate-600">{{ \Illuminate\Support\Carbon::parse($order->pickup_time)->format('g:i A') }}</p>
                    </div>
                </div>
                @if ($order->rejection_reason)
                    <div class="mt-5 rounded-xl border border-rose-100 bg-rose-50 px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-rose-600">Rejection reason</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-rose-700">{{ $order->rejection_reason }}</p>
                    </div>
                @endif
            </section>

            <section class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
                <div class="border-b border-rose-50 px-5 py-5 sm:px-6">
                    <h2 class="font-semibold text-slate-800">Order items</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ number_format($order->items->count()) }} {{ \Illuminate\Support\Str::plural('item', $order->items->count()) }} · snapshot details</p>
                </div>
                @if ($order->items->isEmpty())
                    <div class="px-6 py-10 text-center text-sm text-slate-400">This order has no recorded items.</div>
                @else
                    <div class="divide-y divide-rose-50">
                        @foreach ($order->items as $item)
                            @php
                                $typeLabel = match ($item->item_type) {
                                    'ready_made' => 'Ready-made bouquet',
                                    'diy' => 'DIY bouquet',
                                    'flower_stem' => 'Single flower',
                                    default => ucfirst(str_replace('_', ' ', $item->item_type)),
                                };
                            @endphp
                            <article class="px-5 py-5 sm:px-6">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <span class="rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-medium text-rose-600">{{ $typeLabel }}</span>
                                        <h3 class="mt-2 font-semibold text-slate-800">{{ $item->item_name }}</h3>
                                        <p class="mt-1 text-sm text-slate-500">Qty {{ number_format($item->quantity) }} × {{ number_format((float) $item->unit_price, 2) }}</p>
                                        @if ($item->item_type === 'diy')
                                            <p class="mt-1 text-xs text-slate-500">Flower subtotal {{ number_format((float) $item->unit_price - (float) $item->diy_additional_fee, 2) }}</p>
                                            <p class="mt-1 text-xs text-slate-500">DIY additional service fee {{ number_format((float) $item->diy_additional_fee, 2) }}</p>
                                        @endif
                                    </div>
                                    <p class="whitespace-nowrap text-right font-semibold text-slate-700">{{ number_format((float) $item->subtotal, 2) }}</p>
                                </div>
                                @if ($item->customer_note)
                                    <div class="mt-4 rounded-xl border border-rose-100 bg-[#fffaf8] px-4 py-3">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-rose-500">Customer note</p>
                                        <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $item->customer_note }}</p>
                                    </div>
                                @endif
                                @if ($item->components->isNotEmpty())
                                    <div class="mt-4 rounded-xl bg-rose-50/50 px-4 py-3">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Flower components</p>
                                        <ul class="mt-2 space-y-1.5">
                                            @foreach ($item->components as $component)
                                                <li class="flex flex-wrap justify-between gap-2 text-sm text-slate-600">
                                                    <span>{{ $component->flower_name }} <span class="text-xs text-slate-400">({{ number_format($component->stems_per_unit) }} per item)</span></span>
                                                    <span class="font-medium text-slate-700">{{ number_format($component->stems_per_unit * $item->quantity) }} stems total</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @elseif (in_array($item->item_type, ['ready_made', 'diy', 'flower_stem'], true))
                                    <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">No flower component snapshot is recorded for this item.</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
                <div class="space-y-2 border-t border-rose-100 bg-rose-50/40 px-5 py-4 sm:px-6">
                    <div class="flex justify-between gap-3 text-sm text-slate-600"><span>Subtotal</span><span>{{ number_format((float) $order->subtotal, 2) }}</span></div>
                    <div class="flex justify-between gap-3 text-base font-semibold text-slate-800"><span>Total</span><span>{{ number_format((float) $order->total, 2) }}</span></div>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
                <div class="border-b border-rose-50 px-5 py-5 sm:px-6">
                    <h2 class="font-semibold text-slate-800">Payment</h2>
                    <p class="mt-1 text-sm text-slate-500">Payment verification is handled together with order confirmation.</p>
                </div>
                @if ($order->payments->isEmpty())
                    <div class="px-6 py-10 text-center">
                        <p class="text-sm font-medium text-slate-700">No payment record</p>
                        <p class="mt-1 text-sm text-slate-400">This order cannot be confirmed until its payment data is complete.</p>
                    </div>
                @else
                    <div class="divide-y divide-rose-50">
                        @foreach ($order->payments as $payment)
                            @php
                                $paymentClass = match ($payment->status) {
                                    'verified' => 'bg-emerald-50 text-emerald-700',
                                    'rejected' => 'bg-rose-50 text-rose-700',
                                    default => 'bg-amber-50 text-amber-700',
                                };
                            @endphp
                            <article class="grid gap-4 p-5 sm:grid-cols-[minmax(0,1fr)_minmax(14rem,0.8fr)] sm:p-6">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="font-semibold text-slate-700">{{ $payment->paymentMethod?->display_name ?? 'Payment method unavailable' }}</h3>
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $paymentClass }}">{{ ucfirst($payment->status) }}</span>
                                    </div>
                                    <p class="mt-2 text-sm text-slate-500">{{ ucfirst(str_replace('_', ' ', $payment->paymentMethod?->type ?? 'unknown')) }}</p>
                                    <p class="mt-2 text-sm text-slate-600">Amount <strong class="text-slate-800">{{ number_format((float) $payment->amount, 2) }}</strong></p>
                                    @if ($payment->verified_at)
                                        <p class="mt-1 text-xs text-slate-400">Verified {{ $payment->verified_at->format('M j, Y · g:i A') }}</p>
                                    @endif
                                </div>
                                <div>
                                    @if ($payment->proof_image)
                                        <x-image-lightbox-trigger :src="asset('storage/'.$payment->proof_image)" :alt="'Payment proof for '.$order->order_code" class="block w-full rounded-xl focus:outline-none focus:ring-4 focus:ring-rose-200">
                                            <img src="{{ asset('storage/'.$payment->proof_image) }}" alt="Payment proof for {{ $order->order_code }}" class="max-h-72 w-full rounded-xl border border-rose-100 bg-rose-50 object-contain">
                                            <span class="mt-2 inline-block text-xs font-medium text-rose-600 hover:underline">View payment proof</span>
                                        </x-image-lightbox-trigger>
                                    @else
                                        <p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">No payment proof image was uploaded.</p>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <aside class="space-y-5">
            <section class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/50">
                <h2 class="font-semibold text-slate-800">Order actions</h2>
                <p class="mt-1 text-sm text-slate-500">Only the next valid action is available.</p>
                <div class="mt-5 space-y-3">
                    @if ($order->status === \App\Models\Order::STATUS_PENDING_CONFIRMATION)
                        <form method="POST" action="{{ route('admin.orders.confirm', $order) }}" onsubmit="return confirm('Confirm this order and verify its payment together?')">
                            @csrf
                            <button type="submit" class="w-full rounded-xl bg-emerald-500 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-100">Confirm order & payment</button>
                        </form>
                        <form method="POST" action="{{ route('admin.orders.reject', $order) }}" onsubmit="return confirm('Reject and cancel this order?')">
                            @csrf
                            <label for="rejection-reason" class="mb-1.5 block text-sm font-medium text-slate-700">Rejection reason <span class="text-rose-500">*</span></label>
                            <textarea id="rejection-reason" name="reason" rows="3" required minlength="3" maxlength="2000" class="block w-full rounded-xl border border-rose-100 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100" placeholder="Explain why this order is rejected...">{{ old('reason') }}</textarea>
                            @error('reason')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                            <button type="submit" class="mt-3 w-full rounded-xl border border-rose-200 bg-white px-4 py-3 text-sm font-semibold text-rose-600 transition hover:bg-rose-50 focus:outline-none focus:ring-4 focus:ring-rose-100">Reject order</button>
                        </form>
                    @elseif ($order->status === \App\Models\Order::STATUS_CONFIRMED)
                        <form method="POST" action="{{ route('admin.orders.start-processing', $order) }}" onsubmit="return confirm('Start processing? Flower stock will be deducted now and cannot be restored by a status change.')">
                            @csrf
                            <button type="submit" class="w-full rounded-xl bg-violet-500 px-4 py-3 text-sm font-semibold text-white transition hover:bg-violet-600 focus:outline-none focus:ring-4 focus:ring-violet-100">Start processing & deduct stock</button>
                        </form>
                    @elseif ($order->status === \App\Models\Order::STATUS_PROCESSING)
                        <form method="POST" action="{{ route('admin.orders.ready-for-pickup', $order) }}" onsubmit="return confirm('Mark this order ready for pickup?')">
                            @csrf
                            <button type="submit" class="w-full rounded-xl bg-emerald-500 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-100">Mark ready for pickup</button>
                        </form>
                    @elseif ($order->status === \App\Models\Order::STATUS_READY_FOR_PICKUP)
                        <form method="POST" action="{{ route('admin.orders.complete', $order) }}" onsubmit="return confirm('Confirm the customer has picked up or received this order, then mark it completed?')">
                            @csrf
                            <button type="submit" class="w-full rounded-xl bg-slate-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-slate-200">Confirm pickup & complete</button>
                        </form>
                    @else
                        <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">No further status actions are available.</p>
                    @endif
                </div>
            </section>

            <section class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/50">
                <h2 class="font-semibold text-slate-800">Inventory</h2>
                @if ($order->stock_deducted_at)
                    <p class="mt-2 text-sm text-emerald-700">Stock deducted {{ $order->stock_deducted_at->format('M j, Y · g:i A') }}.</p>
                @else
                    <p class="mt-2 text-sm text-slate-500">No stock has been deducted. Deduction happens only when processing starts.</p>
                @endif
            </section>
        </aside>
    </div>
@endsection
