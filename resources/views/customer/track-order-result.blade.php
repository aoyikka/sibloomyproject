@extends('layouts.customer')

@section('title', 'Order '.$order->order_code)
@section('meta_description', 'View the latest pickup and progress details for your SIBLOOMY order.')

@section('content')
    @php
        $isCancelled = $order->status === \App\Models\Order::STATUS_CANCELLED;
        $currentLabel = $statusLabels[$order->status] ?? ucfirst(str_replace('_', ' ', $order->status));
    @endphp

    <section class="mx-auto max-w-5xl px-4 py-10 sm:px-8 sm:py-14">
        <div class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-500">Your SIBLOOMY order</p>
                <h1 class="mt-2 font-display text-3xl font-medium text-slate-800 sm:text-4xl">Order details</h1>
                <p class="mt-2 text-sm text-slate-500">Order code <span class="font-semibold text-slate-700">{{ $order->order_code }}</span></p>
            </div>
            <a href="{{ route('customer.track') }}" class="inline-flex w-fit items-center justify-center rounded-full border border-rose-200 bg-white px-5 py-2.5 text-sm font-semibold text-rose-600 transition hover:bg-rose-50">Track another order</a>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1.5fr)_minmax(17rem,0.8fr)]">
            <div class="space-y-6">
                <section class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/30 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-rose-50 pb-4">
                        <div>
                            <h2 class="text-xs font-semibold uppercase tracking-[0.15em] text-rose-500">Order status</h2>
                            <p class="mt-2 font-display text-2xl font-medium text-slate-800">{{ $currentLabel }}</p>
                        </div>
                        <span @class([
                            'inline-flex rounded-full px-3 py-1.5 text-xs font-semibold',
                            'bg-rose-100 text-rose-700' => $isCancelled,
                            'bg-emerald-100 text-emerald-700' => $order->status === \App\Models\Order::STATUS_COMPLETED,
                            'bg-amber-100 text-amber-800' => ! $isCancelled && $order->status !== \App\Models\Order::STATUS_COMPLETED,
                        ])>{{ $currentLabel }}</span>
                    </div>

                    @if ($isCancelled)
                        @php
                            $cancellationHistory = $statusHistory->get(\App\Models\Order::STATUS_CANCELLED);
                        @endphp
                        <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-4">
                            <h3 class="font-semibold text-rose-800">Order Cancelled</h3>
                            @if ($cancellationHistory?->reached_at)
                                <p class="mt-1 text-xs text-rose-600">Cancelled {{ $cancellationHistory->reached_at->format('d M Y · H:i') }}</p>
                            @endif
                            @if (filled($order->rejection_reason))
                                <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-rose-700">Reason</p>
                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-rose-800">{{ $order->rejection_reason }}</p>
                            @endif
                        </div>
                    @endif

                    <ol class="mt-5 space-y-0">
                        @foreach ($timelineStatuses as $index => $status)
                            @php
                                $history = $statusHistory->get($status);
                                $reached = $isCancelled
                                    ? $statusHistory->has($status)
                                    : ($currentStatusIndex !== false && $index <= $currentStatusIndex);
                                $isCurrent = ! $isCancelled && $order->status === $status;
                            @endphp
                            <li class="relative flex gap-4 pb-5 last:pb-0">
                                @if (! $loop->last)
                                    <span @class([
                                        'absolute left-[11px] top-6 h-[calc(100%-0.25rem)] w-px',
                                        'bg-rose-300' => $reached,
                                        'bg-slate-200' => ! $reached,
                                    ]) aria-hidden="true"></span>
                                @endif
                                <span @class([
                                    'relative z-10 mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border text-[10px] font-bold',
                                    'border-rose-400 bg-rose-400 text-white' => $reached,
                                    'border-slate-200 bg-white text-slate-300' => ! $reached,
                                    'ring-4 ring-rose-100' => $isCurrent,
                                ]) aria-hidden="true">
                                    @if ($reached)
                                        ✓
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p @class([
                                        'text-sm font-semibold',
                                        'text-slate-800' => $reached,
                                        'text-slate-400' => ! $reached,
                                    ])>{{ $statusLabels[$status] }}</p>
                                    @if ($reached)
                                        @if ($history?->reached_at)
                                            <time class="mt-1 block text-xs text-slate-500" datetime="{{ $history->reached_at->toIso8601String() }}">{{ $history->reached_at->format('d M Y · H:i') }}</time>
                                        @else
                                            <p class="mt-1 text-xs text-slate-400">Time not recorded</p>
                                        @endif
                                    @endif
                                </div>
                                @if ($isCurrent)
                                    <span class="shrink-0 self-start rounded-full bg-rose-50 px-2.5 py-1 text-[10px] font-semibold text-rose-600">Current</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </section>

                <section class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/30 sm:p-6">
                    <div class="flex items-center justify-between border-b border-rose-50 pb-3">
                        <h2 class="text-xs font-semibold uppercase tracking-[0.15em] text-rose-500">Order items</h2>
                        <span class="text-xs text-slate-400">{{ number_format($order->items->count()) }} {{ \Illuminate\Support\Str::plural('item', $order->items->count()) }}</span>
                    </div>

                    <div class="divide-y divide-rose-50">
                        @foreach ($order->items as $item)
                            @php
                                $typeLabel = match ($item->item_type) {
                                    'ready_made' => 'Ready-made bouquet',
                                    'diy' => 'DIY bouquet',
                                    'flower_stem' => 'Individual flower stems',
                                    default => ucfirst(str_replace('_', ' ', $item->item_type)),
                                };
                                $imagePath = $item->product?->image ?? $item->components->first()?->flower?->image;
                                $additionalFee = (float) $item->diy_additional_fee;
                                $flowerSubtotal = (float) $item->subtotal - $additionalFee;
                            @endphp
                            <article class="flex gap-4 py-4 first:pt-4">
                                @if ($imagePath)
                                    <img src="{{ asset('storage/'.$imagePath) }}" alt="" loading="lazy" class="h-16 w-16 shrink-0 rounded-xl border border-rose-100 object-cover sm:h-20 sm:w-20">
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <p class="text-[10px] font-semibold uppercase tracking-wide text-rose-400">{{ $typeLabel }}</p>
                                            <h3 class="mt-1 text-sm font-semibold text-slate-800">{{ $item->item_name }}</h3>
                                            @if ($item->item_type === 'flower_stem')
                                                <p class="mt-1 text-xs text-slate-500">{{ number_format($item->quantity) }} {{ \Illuminate\Support\Str::plural('stem', $item->quantity) }} × Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }} each</p>
                                            @elseif ($item->item_type === 'ready_made')
                                                <p class="mt-1 text-xs text-slate-500">{{ number_format($item->quantity) }} {{ \Illuminate\Support\Str::plural('bouquet', $item->quantity) }} × Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }} each</p>
                                            @else
                                                <p class="mt-1 text-xs text-slate-500">{{ number_format($item->quantity) }} {{ \Illuminate\Support\Str::plural('bouquet', $item->quantity) }}</p>
                                            @endif
                                        </div>
                                        <p class="text-sm font-semibold text-slate-800">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</p>
                                    </div>

                                    @if ($item->item_type === 'diy')
                                        <div class="mt-3 rounded-xl bg-[#fff9f9] px-3 py-3">
                                            <p class="text-[10px] font-semibold uppercase tracking-wide text-rose-500">Bouquet composition</p>
                                            <ul class="mt-2 space-y-1">
                                                @foreach ($item->components as $component)
                                                    <li class="text-xs text-slate-600">{{ $component->flower_name }} × {{ number_format($component->stems_per_unit) }} stems</li>
                                                @endforeach
                                            </ul>
                                            <div class="mt-3 space-y-1 border-t border-rose-100 pt-2 text-xs">
                                                <p class="flex justify-between gap-3 text-slate-500"><span>Flower subtotal</span><span>Rp {{ number_format($flowerSubtotal, 0, ',', '.') }}</span></p>
                                                <p class="flex justify-between gap-3 text-slate-500"><span>DIY additional fee</span><span>Rp {{ number_format($additionalFee, 0, ',', '.') }}</span></p>
                                            </div>
                                            @if (filled($item->customer_note))
                                                <div class="mt-3 border-t border-rose-100 pt-2">
                                                    <p class="text-[10px] font-semibold uppercase tracking-wide text-rose-500">Your note</p>
                                                    <p class="mt-1 whitespace-pre-line text-xs leading-5 text-slate-600">{{ $item->customer_note }}</p>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="space-y-2 border-t border-rose-100 pt-4">
                        <p class="flex justify-between gap-3 text-sm text-slate-500"><span>Subtotal</span><span>Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</span></p>
                        <p class="flex justify-between gap-3 text-base font-semibold text-slate-800"><span>Order total</span><span class="text-rose-600">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</span></p>
                    </div>
                </section>
            </div>

            <aside class="space-y-5 lg:sticky lg:top-6">
                <section class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/30">
                    <h2 class="text-xs font-semibold uppercase tracking-[0.15em] text-rose-500">Order information</h2>
                    <dl class="mt-4 space-y-4 text-sm">
                        <div>
                            <dt class="text-xs text-slate-400">Order date</dt>
                            <dd class="mt-1 font-medium text-slate-700">{{ $order->created_at->format('d M Y · H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Customer</dt>
                            <dd class="mt-1 font-medium text-slate-700">{{ $order->customer_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">WhatsApp</dt>
                            <dd class="mt-1 font-medium text-slate-700">{{ $maskedWhatsapp }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="rounded-2xl border border-rose-100 bg-[#fffaf8] p-5">
                    <h2 class="text-xs font-semibold uppercase tracking-[0.15em] text-rose-500">Pickup only</h2>
                    <p class="mt-3 font-semibold text-slate-800">{{ $order->pickup_date->format('D, d M Y') }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ \Illuminate\Support\Carbon::parse($order->pickup_time)->format('H:i') }}</p>
                    <p class="mt-3 border-t border-rose-100 pt-3 text-xs leading-5 text-slate-500">Your order will be collected at the selected pickup time. SIBLOOMY does not offer delivery for this order.</p>
                </section>

                <section class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/30">
                    <h2 class="text-xs font-semibold uppercase tracking-[0.15em] text-rose-500">Payment method</h2>
                    <p class="mt-3 font-semibold text-slate-800">{{ $payment?->paymentMethod?->display_name ?? 'Not available' }}</p>
                    @if ($payment?->paymentMethod)
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $payment->paymentMethod->type === \App\Models\PaymentMethod::TYPE_QRIS ? 'QRIS' : 'Bank transfer' }}
                        </p>
                    @endif
                    <p class="mt-3 border-t border-rose-50 pt-3 text-xs leading-5 text-slate-500">
                        @if ($payment?->verified_at)
                            Payment was confirmed together with your order.
                        @else
                            Payment confirmation is handled together with order confirmation.
                        @endif
                    </p>
                </section>
            </aside>
        </div>
    </section>
@endsection
