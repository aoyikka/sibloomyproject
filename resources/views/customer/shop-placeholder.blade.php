@extends('layouts.customer')

@section('title', $filterName ? 'Shop '.$filterName : 'Shop')

@section('content')
    <section class="relative isolate overflow-hidden bg-[#fbf8f6]">
        <div aria-hidden="true" class="absolute -right-20 -top-24 -z-10 h-80 w-80 rounded-full bg-rose-100/60 blur-3xl"></div>
        <div class="mx-auto max-w-7xl px-5 py-20 sm:px-8 sm:py-24 lg:px-10">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-rose-500">SIBLOOMY collection</p>
            <h1 class="mt-3 font-display text-5xl font-medium text-slate-800 sm:text-6xl">{{ $filterName ? 'Shop '.$filterName : 'Shop all bouquets' }}</h1>
            @if ($filterName)
                <p class="mt-3 text-sm text-slate-600">Browsing by {{ strtolower($filterType) }}: <span class="font-semibold text-slate-800">{{ $filterName }}</span></p>
            @endif
            <div class="mt-8 max-w-2xl rounded-2xl border border-rose-100 bg-white/85 p-6 shadow-sm shadow-rose-100/30 sm:p-8">
                <p class="font-display text-3xl font-medium text-slate-800">The collection is taking shape.</p>
                <p class="mt-3 text-sm leading-6 text-slate-500">The full bouquet catalogue is coming soon. For now, explore the homepage to see the arrangements currently featured by SIBLOOMY.</p>
                <a href="{{ route('customer.home') }}" class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-rose-500 transition hover:gap-3">Back to home <span aria-hidden="true">&rarr;</span></a>
            </div>
        </div>
    </section>
@endsection
