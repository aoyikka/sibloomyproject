@extends('layouts.customer')

@section('title', $product->name)

@section('content')
    <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-10">
        <a href="{{ route('customer.shop') }}" class="inline-flex items-center gap-2 text-sm font-medium text-rose-500 transition hover:text-rose-700"><span aria-hidden="true">&larr;</span> Back to the collection</a>
        <div class="mt-8 grid gap-10 lg:grid-cols-2 lg:gap-16">
            <div class="overflow-hidden rounded-3xl bg-rose-50">
                @if ($product->image)
                    <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" class="aspect-square w-full object-cover">
                @else
                    <div class="flex aspect-square items-center justify-center bg-gradient-to-br from-rose-50 via-[#fffaf6] to-amber-50">
                        <svg aria-hidden="true" class="h-32 w-32 text-rose-300" viewBox="0 0 40 40" fill="none"><path d="M20 22c-4.5-4.4-2.8-9.8 0-13 2.8 3.2 4.5 8.6 0 13Zm0 0c-6.2.2-8.8-4.2-9.5-8.5 4.8.4 9.2 3.1 9.5 8.5Zm0 0c6.2.2 8.8-4.2 9.5-8.5-4.8.4-9.2 3.1-9.5 8.5Z" fill="currentColor"/><circle cx="20" cy="21.5" r="2.4" fill="white"/></svg>
                    </div>
                @endif
            </div>
            <div class="flex flex-col justify-center py-2">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-400">Ready-made bouquet</p>
                <h1 class="mt-3 font-display text-5xl font-medium leading-tight text-slate-800 sm:text-6xl">{{ $product->name }}</h1>
                <p class="mt-4 text-xl font-medium text-slate-700">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</p>
                @if ($product->description)
                    <p class="mt-5 max-w-lg text-sm leading-7 text-slate-600">{{ $product->description }}</p>
                @endif
                @if ($product->occasions->isNotEmpty())
                    <div class="mt-6">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-500">For these moments</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($product->occasions as $occasion)
                                <a href="{{ route('customer.shop', ['occasion' => $occasion->slug]) }}" class="rounded-full bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-100">{{ $occasion->name }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
                <div class="mt-8 rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-3 text-sm leading-6 text-amber-800">
                    Online ordering is coming soon. This page is currently a preview of the bouquet.
                </div>
                <a href="{{ route('customer.shop') }}" class="mt-6 inline-flex w-fit items-center gap-2 text-sm font-semibold text-rose-500 transition hover:gap-3">Continue exploring <span aria-hidden="true">&rarr;</span></a>
            </div>
        </div>
    </section>
@endsection
