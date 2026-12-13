@extends('layouts.customer')

@section('title', $product->name)
@section('meta_description', $product->description ?: 'Discover '.$product->name.' from the SIBLOOMY ready-made bouquet collection.')

@section('content')
    <section class="mx-auto max-w-7xl px-5 py-10 sm:px-8 sm:py-14 lg:px-10">
        <a href="{{ route('customer.shop') }}" class="inline-flex items-center gap-2 text-sm font-medium text-rose-500 transition hover:text-rose-700"><span aria-hidden="true">&larr;</span> Back to Shop</a>
        <div class="mt-7 grid items-start gap-9 lg:grid-cols-[minmax(0,1.05fr)_minmax(20rem,0.95fr)] lg:gap-14">
            <div class="overflow-hidden rounded-3xl bg-rose-50">
                @if ($product->image)
                    <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" class="block aspect-square w-full object-cover">
                @else
                    <div class="flex aspect-square items-center justify-center bg-gradient-to-br from-rose-50 via-[#fffaf6] to-amber-50">
                        <svg aria-hidden="true" class="h-32 w-32 text-rose-300" viewBox="0 0 40 40" fill="none"><path d="M20 22c-4.5-4.4-2.8-9.8 0-13 2.8 3.2 4.5 8.6 0 13Zm0 0c-6.2.2-8.8-4.2-9.5-8.5 4.8.4 9.2 3.1 9.5 8.5Zm0 0c6.2.2 8.8-4.2 9.5-8.5-4.8.4-9.2 3.1-9.5 8.5Z" fill="currentColor"/><circle cx="20" cy="21.5" r="2.4" fill="white"/></svg>
                    </div>
                @endif
            </div>
            <div class="py-2 lg:sticky lg:top-28">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-400">Ready-made bouquet</p>
                <h1 class="mt-3 font-display text-5xl font-medium leading-tight text-slate-800 sm:text-6xl">{{ $product->name }}</h1>
                <p class="mt-4 text-2xl font-medium text-slate-700">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</p>
                @if ($product->description)
                    <p class="mt-5 max-w-lg text-sm leading-7 text-slate-600">{{ $product->description }}</p>
                @endif

                @php
                    $categories = $product->ingredients
                        ->map(fn ($ingredient) => $ingredient->flower?->category)
                        ->filter()
                        ->unique('id')
                        ->values();
                    $totalStems = $product->ingredients->sum('stems_required');
                    $selectedColors = collect([$product->primary_color])
                        ->merge($product->secondary_colors ?? [])
                        ->filter(fn ($color) => isset(\App\Models\Product::COLORS[$color]))
                        ->unique()
                        ->values();
                @endphp

                <div class="mt-6 grid gap-4 border-y border-rose-100 py-5 sm:grid-cols-2">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.15em] text-slate-400">Flower category</p>
                        @if ($categories->isNotEmpty())
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($categories as $category)
                                    <a href="{{ route('customer.shop', ['category' => $category->slug]) }}" class="rounded-full bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-100">{{ $category->name }}</a>
                                @endforeach
                            </div>
                        @else
                            <p class="mt-2 text-sm text-slate-500">Not specified</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.15em] text-slate-400">Bouquet colors</p>
                        @if ($selectedColors->isNotEmpty())
                            <div class="mt-2 flex flex-wrap items-center gap-3">
                                @foreach ($selectedColors as $color)
                                    <span class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                                        <span data-color="{{ $color }}" class="bouquet-color-swatch h-4 w-4 rounded-full border border-slate-200"></span>
                                        {{ \App\Models\Product::COLORS[$color] }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <p class="mt-2 text-sm text-slate-500">Not specified</p>
                        @endif
                    </div>
                </div>

                @if ($product->occasions->isNotEmpty())
                    <div class="mt-5">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.15em] text-slate-400">Lovely for</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($product->occasions as $occasion)
                                <a href="{{ route('customer.shop', ['occasion' => $occasion->slug]) }}" class="rounded-full border border-rose-100 px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600">{{ $occasion->name }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mt-6 rounded-2xl border border-rose-100 bg-[#fffdfc] p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-700">Bouquet composition</p>
                            @if ($product->ingredients->isNotEmpty())
                                <p class="mt-1 text-xs text-slate-500">{{ $totalStems }} {{ \Illuminate\Support\Str::plural('stem', $totalStems) }} in each bouquet</p>
                            @endif
                        </div>
                        <svg aria-hidden="true" class="h-5 w-5 shrink-0 text-rose-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21V9m0 4c-4-1-5-4-4-7 3 1 4 3 4 7Zm0 2c4-1 5-4 4-7-3 1-4 3-4 7Z"/></svg>
                    </div>
                    @if ($product->ingredients->isNotEmpty())
                        <ul class="mt-4 divide-y divide-rose-50">
                            @foreach ($product->ingredients as $ingredient)
                                <li class="flex items-center justify-between gap-4 py-2.5 text-sm first:pt-0 last:pb-0">
                                    <span class="text-slate-600">{{ $ingredient->flower?->name ?? 'Flower variety' }}</span>
                                    <span class="shrink-0 text-xs text-slate-400">{{ number_format($ingredient->stems_required) }} {{ \Illuminate\Support\Str::plural('stem', $ingredient->stems_required) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-3 text-sm text-slate-500">Composition details are not available for this bouquet yet.</p>
                    @endif
                </div>

                <form method="POST" action="{{ route('customer.cart.products.store', $product) }}" class="mt-6">
                    @csrf
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="w-32">
                            <label for="quantity" class="mb-2 block text-xs font-semibold uppercase tracking-[0.13em] text-slate-500">Quantity</label>
                            <input id="quantity" name="quantity" type="number" min="1" max="99" value="{{ old('quantity', 1) }}" inputmode="numeric" aria-describedby="cart-note"
                                class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-center text-sm font-medium text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                        </div>
                        <button type="submit" aria-describedby="cart-note" class="inline-flex min-h-[46px] flex-1 items-center justify-center gap-2 rounded-full bg-rose-400 px-6 py-3 text-sm font-semibold text-white transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 4h2l2.2 10.1a2 2 0 0 0 2 1.6h7.6a2 2 0 0 0 1.9-1.4L21 8H6.1"/><circle cx="10" cy="19" r="1.2"/><circle cx="17.5" cy="19" r="1.2"/></svg>
                            Add to Cart
                        </button>
                    </div>
                    @error('quantity')
                        <p role="alert" class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                    <p id="cart-note" class="mt-2 text-xs leading-5 text-slate-400">Flower inventory is checked when order processing begins.</p>
                </form>
            </div>
        </div>
    </section>
@endsection
