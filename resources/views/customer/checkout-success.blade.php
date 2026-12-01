@extends('layouts.customer')

@section('title', 'Order receipt')
@section('meta_description', 'Your SIBLOOMY digital order receipt.')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-10 sm:px-8 sm:py-14">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-500">Thank you for choosing SIBLOOMY</p>
            <h1 class="mt-2 font-display text-3xl font-medium text-slate-800 sm:text-4xl">Your digital receipt</h1>
            <p class="mt-3 text-sm leading-6 text-slate-500">Your order is awaiting confirmation. Save a copy of your receipt for your records.</p>
        </div>

        <article id="order-receipt" class="mx-auto mt-7 max-w-2xl overflow-hidden rounded-2xl border border-rose-100 bg-white">
            <header class="bg-[#fff8f8] px-5 py-6 text-center sm:px-8 sm:py-7">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-rose-100 text-rose-500">
                    <svg aria-hidden="true" class="h-8 w-8" viewBox="0 0 32 32" fill="none">
                        <path d="M16 17.5c-3.8-3.7-2.3-8.3 0-11 2.3 2.7 3.8 7.3 0 11Z" fill="currentColor"/>
                        <path d="M16 17.5c-5.3.2-7.5-3.6-8.1-7.2 4.1.3 7.9 2.6 8.1 7.2Zm0 0c5.3.2 7.5-3.6 8.1-7.2-4.1.3-7.9 2.6-8.1 7.2Z" fill="currentColor" opacity=".72"/>
                        <path d="M16 17.5c-3.2 4.4-7.7 3.9-10.7 2.2 2.2-3.5 6.1-5.4 10.7-2.2Zm0 0c3.2 4.4 7.7 3.9 10.7 2.2-2.2-3.5-6.1-5.4-10.7-2.2Z" fill="currentColor" opacity=".52"/>
                        <circle cx="16" cy="17" r="2" fill="white"/>
                        <path d="M16 20v7m0-4c-2.2-2.4-4.1-2.6-6.1-2.1M16 25c2.2-2.4 4.1-2.6 6.1-2.1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </div>
                <p class="mt-3 text-lg font-semibold tracking-[0.24em] text-slate-800">SIBLOOMY</p>
                <p class="mt-1 text-[10px] font-medium uppercase tracking-[0.2em] text-rose-400">Bloom your moments</p>
                <div class="mx-auto mt-5 h-px max-w-xs bg-rose-200"></div>
                <p class="mt-5 text-xs font-semibold uppercase tracking-[0.16em] text-rose-500">Order receipt</p>
                <p class="mt-1 break-all font-display text-2xl font-medium tracking-wide text-slate-800 sm:text-3xl">{{ $order->order_code }}</p>
                <span class="mt-3 inline-flex h-6 items-center justify-center whitespace-nowrap rounded-full bg-amber-100 px-2.5 text-[10px] font-semibold leading-none text-amber-800">{{ $orderStatusLabel }}</span>
            </header>

            <div class="space-y-6 px-5 py-6 sm:px-8">
                <section class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <h2 class="text-[10px] font-semibold uppercase tracking-[0.16em] text-rose-500">Customer</h2>
                        <p class="mt-2 text-sm font-semibold text-slate-800">{{ $order->customer_name }}</p>
                        <p class="mt-1 text-sm text-slate-500">WhatsApp {{ $order->whatsapp_number }}</p>
                    </div>
                    <div>
                        <h2 class="text-[10px] font-semibold uppercase tracking-[0.16em] text-rose-500">Pickup</h2>
                        <p class="mt-2 text-sm font-semibold text-slate-800">{{ $order->pickup_date->format('d M Y') }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ \Illuminate\Support\Carbon::parse($order->pickup_time)->format('H:i') }}</p>
                    </div>
                </section>

                <section>
                    <div class="flex items-center justify-between border-b border-rose-100 pb-3">
                        <h2 class="text-[10px] font-semibold uppercase tracking-[0.16em] text-rose-500">Order details</h2>
                        <span class="text-xs text-slate-400">{{ number_format($receiptItems->count()) }} {{ \Illuminate\Support\Str::plural('item', $receiptItems->count()) }}</span>
                    </div>

                    <div class="divide-y divide-rose-50">
                        @foreach ($receiptItems as $item)
                            @php
                                $typeLabel = match ($item->item_type) {
                                    'ready_made' => 'Ready-made bouquet',
                                    'diy' => 'DIY bouquet',
                                    'flower_stem' => 'Individual flower stems',
                                    default => ucfirst(str_replace('_', ' ', $item->item_type)),
                                };
                                $unitPrice = (float) $item->unit_price;
                                $additionalFee = (float) $item->diy_additional_fee;
                                $flowerSubtotal = $unitPrice - $additionalFee;
                            @endphp
                            <article class="py-3">
                                <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1">
                                    <div>
                                        <p class="text-[10px] font-semibold uppercase tracking-wide text-rose-400">{{ $typeLabel }}</p>
                                        <h3 class="mt-1 text-sm font-semibold text-slate-800">{{ $item->item_name }}</h3>
                                        @if ($item->item_type === 'diy')
                                            <p class="mt-1 text-xs text-slate-500">1 bouquet</p>
                                        @elseif ($item->item_type === 'flower_stem')
                                            <p class="mt-1 text-xs text-slate-500">{{ number_format($item->quantity) }} stems × Rp {{ number_format($unitPrice, 0, ',', '.') }} per stem</p>
                                        @else
                                            <p class="mt-1 text-xs text-slate-500">{{ number_format($item->quantity) }} bouquets × Rp {{ number_format($unitPrice, 0, ',', '.') }} each</p>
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
                            </article>
                        @endforeach
                    </div>
                </section>

                <section class="rounded-2xl border border-rose-100 bg-[#fffaf8] p-4">
                    <h2 class="text-[10px] font-semibold uppercase tracking-[0.16em] text-rose-500">Payment method</h2>
                    <p class="mt-2 text-sm font-medium text-slate-800">{{ $payment?->paymentMethod?->display_name ?? 'Not available' }}</p>
                </section>

                <section class="border-t border-rose-200 pt-4">
                    <div class="flex justify-between gap-4 text-sm text-slate-500">
                        <span>Subtotal</span>
                        <span>Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="mt-2 flex justify-between gap-4 text-base font-semibold text-slate-800">
                        <span>Order total</span>
                        <span class="text-rose-600">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</span>
                    </div>
                </section>

                <p class="border-t border-dashed border-rose-200 pt-4 text-center text-xs leading-5 text-slate-400">Thank you for letting SIBLOOMY be part of your moment.</p>
            </div>
        </article>

        <div class="mt-6 flex flex-col-reverse justify-center gap-3 sm:flex-row">
            <a href="{{ route('customer.shop') }}" class="inline-flex justify-center rounded-full border border-rose-200 bg-white px-6 py-3 text-sm font-semibold text-rose-600 transition hover:bg-rose-50">Back to Shop</a>
            <button type="button" data-download-receipt data-order-code="{{ $order->order_code }}"
                class="inline-flex items-center justify-center gap-2 rounded-full bg-rose-400 px-6 py-3 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200 disabled:cursor-wait disabled:opacity-70">
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3"/>
                </svg>
                <span data-receipt-button-label>Download Receipt</span>
            </button>
        </div>
        <p data-receipt-feedback role="status" aria-live="polite" class="mx-auto mt-3 min-h-5 max-w-2xl text-center text-sm text-rose-600"></p>
    </section>
@endsection
