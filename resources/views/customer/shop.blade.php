@extends('layouts.customer')

@section('title', ($browseCategories ?? false) ? 'Flower Categories' : (($browseOccasions ?? false) ? 'Shop by Occasion' : 'Shop Flowers & Bouquets'))
@section('meta_description', 'Browse SIBLOOMY ready-made bouquets and individual flowers.')

@section('content')
    @if ($browseCategories ?? false)
        <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-10">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-rose-500">Explore the collection</p>
            <h1 class="mt-3 font-display text-5xl font-medium text-slate-800 sm:text-6xl">Flower categories</h1>
            <p class="mt-4 max-w-xl text-sm leading-6 text-slate-600">Browse the flowers and styles that speak to you.</p>

            @if ($categories->isEmpty())
                <div class="mt-8 rounded-2xl border border-dashed border-rose-200 bg-rose-50/30 px-6 py-12 text-center">
                    <p class="font-display text-2xl text-slate-700">Our flower categories are taking shape.</p>
                    <p class="mt-2 text-sm text-slate-500">Check back soon for more ways to explore.</p>
                </div>
            @else
                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($categories as $category)
                        <a href="{{ route('customer.shop', ['category' => $category->slug]) }}" class="group flex min-h-40 items-center justify-between overflow-hidden rounded-2xl border border-rose-100/70 bg-white p-6 shadow-sm shadow-rose-100/30 transition hover:-translate-y-1 hover:border-rose-200 hover:shadow-lg hover:shadow-rose-100/50">
                            <div class="max-w-[70%]">
                                <span class="text-[10px] font-semibold uppercase tracking-[0.17em] text-rose-400">Explore flowers</span>
                                <h2 class="mt-2 font-display text-3xl font-medium text-slate-800 transition group-hover:text-rose-500">{{ $category->name }}</h2>
                                @if ($category->description)
                                    <p class="mt-2 line-clamp-2 text-sm leading-5 text-slate-500">{{ $category->description }}</p>
                                @endif
                            </div>
                            <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-400 transition duration-300 group-hover:rotate-6 group-hover:scale-105">
                                <svg aria-hidden="true" class="h-9 w-9" viewBox="0 0 40 40" fill="none">
                                    <path d="M20 22c-4.5-4.4-2.8-9.8 0-13 2.8 3.2 4.5 8.6 0 13Z" fill="currentColor"/>
                                    <path d="M20 22c-6.2.2-8.8-4.2-9.5-8.5 4.8.4 9.2 3.1 9.5 8.5Zm0 0c6.2.2 8.8-4.2 9.5-8.5-4.8.4-9.2 3.1-9.5 8.5Z" fill="currentColor" opacity=".7"/>
                                    <circle cx="20" cy="21.5" r="2.4" fill="white"/>
                                </svg>
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    @elseif ($browseOccasions ?? false)
        <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-10">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-rose-500">Celebrate every moment</p>
            <h1 class="mt-3 font-display text-5xl font-medium text-slate-800 sm:text-6xl">Shop by occasion</h1>
            <p class="mt-4 max-w-xl text-sm leading-6 text-slate-600">Find a thoughtful bouquet for every moment worth celebrating.</p>

            @if ($occasions->isEmpty())
                <div class="mt-8 rounded-2xl border border-dashed border-rose-200 bg-rose-50/30 px-6 py-12 text-center">
                    <p class="font-display text-2xl text-slate-700">The right occasion is just around the corner.</p>
                    <p class="mt-2 text-sm text-slate-500">Our occasion collection will appear here as it becomes available.</p>
                </div>
            @else
                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($occasions as $occasion)
                        <a href="{{ route('customer.shop', ['occasion' => $occasion->slug]) }}" class="group relative isolate flex min-h-56 items-end overflow-hidden rounded-2xl bg-rose-100 p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
                            @if ($occasion->image)
                                <img src="{{ asset('storage/'.$occasion->image) }}" alt="" loading="lazy" class="absolute inset-0 -z-20 h-full w-full object-cover transition duration-500 group-hover:scale-105">
                                <div class="absolute inset-0 -z-10 bg-gradient-to-t from-slate-900/70 via-slate-900/10 to-transparent"></div>
                                <div class="relative text-white">
                                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-white/75">A moment to celebrate</p>
                                    <h2 class="mt-1 font-display text-3xl font-medium">{{ $occasion->name }}</h2>
                                    @if ($occasion->description)
                                        <p class="mt-1 line-clamp-2 max-w-xs text-sm leading-5 text-white/80">{{ $occasion->description }}</p>
                                    @endif
                                </div>
                            @else
                                <div class="absolute -right-5 -top-8 -z-10 h-40 w-40 rounded-full border border-rose-200/70 transition duration-500 group-hover:scale-110"></div>
                                <div class="absolute right-8 top-7 -z-10 h-24 w-24 rounded-full bg-white/60 blur-sm"></div>
                                <div>
                                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-rose-500">A moment to celebrate</p>
                                    <h2 class="mt-2 font-display text-3xl font-medium text-slate-800">{{ $occasion->name }}</h2>
                                    @if ($occasion->description)
                                        <p class="mt-2 line-clamp-2 max-w-xs text-sm leading-5 text-slate-600">{{ $occasion->description }}</p>
                                    @endif
                                </div>
                            @endif
                            <span class="absolute bottom-6 right-6 flex h-10 w-10 items-center justify-center rounded-full bg-white/90 text-slate-600 transition group-hover:bg-rose-400 group-hover:text-white" aria-hidden="true">&rarr;</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    @else
    <section class="relative isolate overflow-hidden bg-[#fbf8f6]">
        <div aria-hidden="true" class="absolute -right-20 -top-24 -z-10 h-80 w-80 rounded-full bg-rose-100/60 blur-3xl"></div>
        <div class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-10">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-rose-500">The SIBLOOMY collection</p>
            <h1 class="mt-3 font-display text-5xl font-medium text-slate-800 sm:text-6xl">Find your flowers.</h1>
            <p class="mt-4 max-w-xl text-sm leading-6 text-slate-600">Thoughtful ready-made bouquets and individual stems for the moments and people you hold close.</p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-10 sm:px-8 sm:py-14 lg:px-10">
        <form method="GET" action="{{ route('customer.shop') }}" class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/30 sm:p-6">
            <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-[minmax(14rem,1.3fr)_minmax(11rem,1fr)_minmax(11rem,1fr)_minmax(12rem,1fr)]">
                <div>
                    <label for="product-search" class="mb-2 block text-xs font-semibold uppercase tracking-[0.13em] text-slate-500">Search flowers & bouquets</label>
                    <div class="relative">
                        <svg aria-hidden="true" class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="none"><circle cx="8.7" cy="8.7" r="5.7" stroke="currentColor" stroke-width="1.5"/><path d="m13 13 4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                        <input id="product-search" type="search" name="search" value="{{ $search }}" maxlength="255" placeholder="Find a flower or bouquet"
                            class="block w-full rounded-xl border border-rose-100 py-3 pl-10 pr-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                    </div>
                </div>
                <div>
                    <label for="category-filter" class="mb-2 block text-xs font-semibold uppercase tracking-[0.13em] text-slate-500">Flower category</label>
                    <select id="category-filter" name="category" class="block w-full rounded-xl border border-rose-100 bg-white px-3 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="occasion-filter" class="mb-2 block text-xs font-semibold uppercase tracking-[0.13em] text-slate-500">Occasion</label>
                    <select id="occasion-filter" name="occasion" class="block w-full rounded-xl border border-rose-100 bg-white px-3 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                        <option value="">All occasions</option>
                        @foreach ($occasions as $occasion)
                            <option value="{{ $occasion->slug }}" @selected(($filters['occasion'] ?? '') === $occasion->slug)>{{ $occasion->name }}</option>
                        @endforeach
                    </select>
                </div>
                <fieldset>
                    <legend class="mb-2 block text-xs font-semibold uppercase tracking-[0.13em] text-slate-500">Bouquet color</legend>
                    <div class="flex min-h-[46px] flex-wrap items-center gap-2">
                        @foreach ($colors as $color => $colorLabel)
                            <label class="group relative">
                                <input class="peer sr-only" type="radio" name="color" value="{{ $color }}" aria-label="{{ $colorLabel }}" @checked(($filters['color'] ?? '') === $color)>
                                <span data-color="{{ $color }}" class="bouquet-color-swatch block h-7 w-7 cursor-pointer rounded-full border border-slate-200 shadow-sm ring-offset-2 transition peer-checked:ring-2 peer-checked:ring-rose-400 group-hover:scale-110"></span>
                                <span class="pointer-events-none absolute left-1/2 top-full z-10 mt-2 -translate-x-1/2 whitespace-nowrap rounded bg-slate-800 px-2 py-1 text-[10px] text-white opacity-0 transition group-hover:opacity-100 peer-checked:opacity-100">{{ $colorLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </div>
            <div class="mt-5 flex flex-col gap-3 border-t border-rose-50 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-slate-500">Search and flower category apply to both catalogs. Occasion and color apply to bouquets.</p>
                <div class="flex gap-2">
                    <a href="{{ route('customer.shop') }}" class="inline-flex items-center justify-center rounded-full border border-rose-200 px-5 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-rose-50 hover:text-rose-600">Clear filters</a>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-rose-400 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">Show results <span aria-hidden="true">&rarr;</span></button>
                </div>
            </div>
        </form>

        <div class="mb-6 mt-10 flex items-end justify-between gap-4">
            <div>
                <h2 class="font-display text-3xl font-medium text-slate-800 sm:text-4xl">Ready-made bouquets</h2>
                <p class="mt-1 text-sm text-slate-500">{{ number_format($products->total()) }} {{ \Illuminate\Support\Str::plural('bouquet', $products->total()) }} to explore</p>
            </div>
        </div>

        @if ($products->isEmpty())
            <div class="rounded-3xl border border-dashed border-rose-200 bg-rose-50/30 px-6 py-16 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-white text-rose-400 shadow-sm">
                    <svg aria-hidden="true" class="h-7 w-7" viewBox="0 0 40 40" fill="none"><path d="M20 22c-4.5-4.4-2.8-9.8 0-13 2.8 3.2 4.5 8.6 0 13Zm0 0c-6.2.2-8.8-4.2-9.5-8.5 4.8.4 9.2 3.1 9.5 8.5Zm0 0c6.2.2 8.8-4.2 9.5-8.5-4.8.4-9.2 3.1-9.5 8.5Z" fill="currentColor"/><circle cx="20" cy="21.5" r="2.4" fill="white"/></svg>
                </span>
                <h2 class="mt-5 font-display text-3xl font-medium text-slate-800">No bouquets found just yet.</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">Try another search or clear a filter to discover more arrangements.</p>
                <a href="{{ route('customer.shop') }}" class="mt-6 inline-flex rounded-full bg-rose-400 px-6 py-3 text-sm font-semibold text-white transition hover:bg-rose-500">Clear filters</a>
            </div>
        @else
            <div class="grid gap-x-5 gap-y-9 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    @php
                        $productCategories = $product->ingredients
                            ->map(fn ($ingredient) => $ingredient->flower?->category)
                            ->filter()
                            ->unique('id')
                            ->values();
                    @endphp
                    <article class="group">
                        <a href="{{ route('customer.products.show', $product) }}" class="relative block overflow-hidden rounded-2xl bg-rose-50">
                            @if ($product->image)
                                <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" loading="lazy" class="block aspect-square w-full object-cover transition duration-500 group-hover:scale-[1.035]">
                            @else
                                <div class="flex aspect-square items-center justify-center bg-gradient-to-br from-rose-50 via-[#fffaf6] to-amber-50">
                                    <svg aria-hidden="true" class="h-24 w-24 text-rose-300 transition duration-500 group-hover:scale-110" viewBox="0 0 40 40" fill="none"><path d="M20 22c-4.5-4.4-2.8-9.8 0-13 2.8 3.2 4.5 8.6 0 13Zm0 0c-6.2.2-8.8-4.2-9.5-8.5 4.8.4 9.2 3.1 9.5 8.5Zm0 0c6.2.2 8.8-4.2 9.5-8.5-4.8.4-9.2 3.1-9.5 8.5Z" fill="currentColor"/><circle cx="20" cy="21.5" r="2.4" fill="white"/></svg>
                                </div>
                            @endif
                            <span class="absolute bottom-4 right-4 inline-flex h-10 w-10 translate-y-2 items-center justify-center rounded-full bg-white text-slate-700 opacity-0 shadow-md transition group-hover:translate-y-0 group-hover:opacity-100" aria-hidden="true">&rarr;</span>
                        </a>
                        <div class="flex items-start justify-between gap-3 pt-4">
                            <div class="min-w-0">
                                <h3 class="font-display text-2xl font-medium text-slate-800 transition group-hover:text-rose-500">
                                    <a href="{{ route('customer.products.show', $product) }}">{{ $product->name }}</a>
                                </h3>
                                <div class="mt-1.5 flex flex-wrap gap-x-2 gap-y-1 text-xs text-slate-400">
                                    @foreach ($productCategories->take(2) as $category)
                                        <span>{{ $category->name }}</span>
                                    @endforeach
                                    @if ($product->occasions->isNotEmpty())
                                        <span>{{ $productCategories->isNotEmpty() ? '·' : '' }} {{ $product->occasions->take(2)->pluck('name')->join(' · ') }}</span>
                                    @endif
                                </div>
                            </div>
                            <p class="shrink-0 pt-1 text-sm font-semibold text-slate-700">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</p>
                        </div>
                        @if ($product->primary_color && isset($colors[$product->primary_color]))
                            <div class="mt-3 flex items-center gap-2">
                                <span data-color="{{ $product->primary_color }}" class="bouquet-color-swatch h-3 w-3 rounded-full border border-slate-200"></span>
                                <span class="text-xs text-slate-500">{{ $colors[$product->primary_color] }}{{ count($product->secondary_colors ?? []) > 0 ? ' blend' : '' }}</span>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
            @if ($products->hasPages())
                <div class="mt-10 border-t border-rose-100 pt-5">
                    {{ $products->links() }}
                </div>
            @endif
        @endif

        <div class="mb-6 mt-14 flex items-end justify-between gap-4 border-t border-rose-100 pt-10">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-500">By the stem</p>
                <h2 class="mt-2 font-display text-3xl font-medium text-slate-800 sm:text-4xl">Individual flowers</h2>
                <p class="mt-1 text-sm text-slate-500">{{ number_format($flowers->total()) }} {{ \Illuminate\Support\Str::plural('flower', $flowers->total()) }} available to add by the stem</p>
            </div>
        </div>

        @if ($flowers->isEmpty())
            <p class="rounded-2xl border border-dashed border-rose-200 bg-rose-50/30 px-6 py-10 text-center text-sm text-slate-500">
                No individual flowers match these filters. Try another search or category.
            </p>
        @else
            <div class="grid auto-rows-fr gap-x-5 gap-y-9 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($flowers as $flower)
                    <article class="flex h-full flex-col overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/30">
                        <div class="relative block overflow-hidden rounded-2xl bg-rose-50">
                            <img src="{{ $flower->image ? asset('storage/'.$flower->image) : asset('images/customer/flower-placeholder.svg') }}"
                                alt="{{ $flower->name }}" loading="lazy" class="aspect-square w-full object-cover">
                        </div>
                        <div class="flex flex-1 flex-col p-4">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-rose-400">Individual flower · {{ $flower->category?->name ?? 'Flowers' }}</p>
                            <h3 class="mt-1 font-display text-2xl font-medium text-slate-800">{{ $flower->name }}</h3>
                            @if ($flower->description)
                                <p class="mt-1 line-clamp-2 text-sm leading-5 text-slate-500">{{ $flower->description }}</p>
                            @endif
                            <div class="mt-auto flex items-center justify-between gap-3 pt-4">
                                <p class="text-sm font-semibold text-slate-700">Rp {{ number_format((float) $flower->price_per_stem, 0, ',', '.') }} <span class="font-normal text-slate-400">/ stem</span></p>
                                <form method="POST" action="{{ route('customer.cart.flowers.store', $flower) }}" class="flex items-center gap-2">
                                    @csrf
                                    <label class="sr-only" for="flower-quantity-{{ $flower->id }}">Quantity of {{ $flower->name }} stems</label>
                                    <input id="flower-quantity-{{ $flower->id }}" name="quantity" type="number" min="1" max="4294967295" value="1" required
                                        class="w-20 rounded-lg border border-rose-100 px-2 py-2 text-center text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-2 focus:ring-rose-100">
                                    <button type="submit" class="rounded-full bg-rose-400 px-4 py-2 text-xs font-semibold text-white transition hover:bg-rose-500">Add stems</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            @if ($flowers->hasPages())
                <div class="mt-10 border-t border-rose-100 pt-5">
                    {{ $flowers->links() }}
                </div>
            @endif
        @endif
    </section>
    @endif
@endsection
