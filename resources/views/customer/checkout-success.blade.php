@extends('layouts.customer')

@section('title', 'Order received')
@section('meta_description', 'Your SIBLOOMY order has been received and is awaiting confirmation.')

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-16 text-center sm:px-8 sm:py-24">
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-rose-50 text-rose-500">
            <svg aria-hidden="true" class="h-8 w-8" viewBox="0 0 32 32" fill="none">
                <path d="m8 16 5 5L24 10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="16" cy="16" r="13" stroke="currentColor" stroke-width="1.5"/>
            </svg>
        </span>
        <p class="mt-6 text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-500">Thank you for choosing SIBLOOMY</p>
        <h1 class="mt-2 font-display text-4xl font-medium text-slate-800 sm:text-5xl">Your order is in bloom.</h1>
        <p class="mx-auto mt-4 max-w-xl text-sm leading-7 text-slate-500">
            We have received your order and payment proof. It is now awaiting admin confirmation. We will follow up using the WhatsApp number you provided.
        </p>

        <div class="mx-auto mt-8 max-w-md rounded-2xl border border-rose-100 bg-[#fffaf8] p-6 text-left">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Order code</p>
                    <p class="mt-1 text-lg font-semibold tracking-wide text-rose-600">{{ $order->order_code }}</p>
                </div>
                <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700">Awaiting confirmation</span>
            </div>
            <div class="mt-5 grid grid-cols-2 gap-4 border-t border-rose-100 pt-4 text-sm">
                <div>
                    <p class="text-xs text-slate-400">Pickup date</p>
                    <p class="mt-1 font-medium text-slate-700">{{ $order->pickup_date->format('d M Y') }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-400">Pickup time</p>
                    <p class="mt-1 font-medium text-slate-700">{{ \Illuminate\Support\Carbon::parse($order->pickup_time)->format('H:i') }}</p>
                </div>
                <div class="col-span-2">
                    <p class="text-xs text-slate-400">Order total</p>
                    <p class="mt-1 font-semibold text-slate-700">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        <a href="{{ route('customer.shop') }}" class="mt-8 inline-flex justify-center rounded-full bg-rose-400 px-6 py-3 text-sm font-semibold text-white transition hover:bg-rose-500">Back to the shop</a>
    </section>
@endsection
