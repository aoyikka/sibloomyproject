@extends('layouts.customer')

@section('title', 'Track Your Order')
@section('meta_description', 'Track your SIBLOOMY order using your order code and checkout WhatsApp number.')

@section('content')
    <section class="relative isolate overflow-hidden bg-[#fbf8f6]">
        <div aria-hidden="true" class="absolute -right-20 -top-24 -z-10 h-80 w-80 rounded-full bg-rose-100/60 blur-3xl"></div>
        <div class="mx-auto max-w-5xl px-5 py-12 sm:px-8 sm:py-16 lg:px-10">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-rose-500">A little peace of mind</p>
            <h1 class="mt-3 font-display text-4xl font-medium text-slate-800 sm:text-5xl">Track your order.</h1>
            <p class="mt-4 max-w-xl text-sm leading-6 text-slate-600">Enter your order code and the WhatsApp number used at checkout to see your order updates.</p>

            <form method="POST" action="{{ route('customer.track.verify') }}" class="mt-8 max-w-xl rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/30 sm:p-7">
                @csrf
                @if ($errors->has('tracking'))
                    <p role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first('tracking') }}</p>
                @endif

                <div>
                    <label for="order-code" class="mb-2 block text-sm font-medium text-slate-700">Order code</label>
                    <input id="order-code" name="order_code" type="text" value="{{ old('order_code') }}" required maxlength="255" autocomplete="off"
                        class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                        placeholder="Enter the code shown on your receipt">
                    @error('order_code')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="mt-5">
                    <label for="whatsapp-number" class="mb-2 block text-sm font-medium text-slate-700">WhatsApp number</label>
                    <input id="whatsapp-number" name="whatsapp_number" type="tel" required maxlength="255" autocomplete="off"
                        class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                        placeholder="Use the same number entered at checkout">
                    @error('whatsapp_number')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                    <p class="mt-2 text-xs leading-5 text-slate-400">Enter the number exactly as you did at checkout. Accidental spaces at the beginning or end are okay.</p>
                </div>

                <button type="submit" class="mt-6 w-full rounded-full bg-rose-400 px-6 py-3 text-sm font-semibold text-white transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200 sm:w-auto">
                    Find my order
                </button>
            </form>
        </div>
    </section>
@endsection
