@extends('layouts.customer')

@section('title', 'Find Your Perfect Bouquet')
@section('meta_description', 'Find a SIBLOOMY ready-made bouquet matched to your budget and preferences.')

@section('content')
    <section class="relative isolate overflow-hidden bg-[#fbf8f6]">
        <div aria-hidden="true" class="absolute -right-16 -top-20 -z-10 h-72 w-72 rounded-full bg-rose-100/60 blur-3xl"></div>
        <div class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-10">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-rose-500">A little help finding your flowers</p>
            <h1 class="mt-3 font-display text-4xl font-medium text-slate-800 sm:text-6xl">Find Your Perfect Bouquet</h1>
            <p class="mt-4 max-w-2xl text-sm leading-6 text-slate-600">Share your budget and preferences, and we’ll rank our ready-made bouquets to help you find one for your moment.</p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-10 sm:px-8 sm:py-14 lg:px-10">
        <form method="POST" action="{{ route('customer.recommendations.store') }}" class="rounded-3xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/40 sm:p-8">
            @csrf
            <div class="mb-6">
                <h2 class="font-display text-3xl font-medium text-slate-800">What are you looking for?</h2>
                <p class="mt-1 text-sm text-slate-500">Choose one option for each preference to see your ranked matches.</p>
            </div>

            @if ($errors->any())
                <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <p class="font-semibold">Please review your selections.</p>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($occasions->isEmpty())
                <p class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">There are no active occasions to choose from right now. Please check back soon or browse the <a href="{{ route('customer.shop') }}" class="font-semibold underline">Shop</a>.</p>
            @endif

            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label for="recommendation-budget" class="mb-2 block text-sm font-semibold text-slate-700">Maximum budget <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-slate-400">Rp</span>
                        <input id="recommendation-budget" name="budget" type="number" min="0" step="0.01" value="{{ old('budget', $criteria['budget'] ?? '') }}" required
                            class="block w-full rounded-xl border border-rose-100 py-3 pl-12 pr-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                            placeholder="Enter your maximum budget">
                    </div>
                    @error('budget')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="recommendation-occasion" class="mb-2 block text-sm font-semibold text-slate-700">Occasion <span class="text-rose-500">*</span></label>
                    <select id="recommendation-occasion" name="occasion" required @disabled($occasions->isEmpty())
                        class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                        <option value="">Choose an occasion</option>
                        @foreach ($occasions as $occasion)
                            <option value="{{ $occasion->slug }}" @selected(old('occasion', $criteria['occasion'] ?? '') === $occasion->slug)>{{ $occasion->name }}</option>
                        @endforeach
                    </select>
                    @error('occasion')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="recommendation-color" class="mb-2 block text-sm font-semibold text-slate-700">Preferred flower color <span class="text-rose-500">*</span></label>
                    <select id="recommendation-color" name="color" required
                        class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                        <option value="">Choose a color</option>
                        @foreach ($colors as $value => $label)
                            <option value="{{ $value }}" @selected(old('color', $criteria['color'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('color')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="recommendation-flower-type" class="mb-2 block text-sm font-semibold text-slate-700">Preferred flower type <span class="text-rose-500">*</span></label>
                    <select id="recommendation-flower-type" name="flower_type" required
                        class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                        <option value="">Choose a flower type</option>
                        @foreach ($flowerTypes as $flowerType)
                            <option value="{{ $flowerType->slug }}" @selected(old('flower_type', $criteria['flower_type'] ?? '') === $flowerType->slug)>{{ $flowerType->name }}</option>
                        @endforeach
                    </select>
                    @error('flower_type')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="mt-7 flex flex-col gap-3 border-t border-rose-50 pt-6 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs leading-5 text-slate-500">Recommendations include ready-made bouquets only. Your preferences are used to calculate these results and are not saved as a profile.</p>
                <button type="submit" @disabled($occasions->isEmpty()) class="inline-flex shrink-0 items-center justify-center gap-2 rounded-full bg-rose-400 px-7 py-3 text-sm font-semibold text-white transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200 disabled:cursor-not-allowed disabled:opacity-50">
                    Find my bouquet <span aria-hidden="true">&rarr;</span>
                </button>
            </div>
        </form>

        @if (is_iterable($recommendations))
            <section aria-labelledby="recommendation-results-heading" class="mt-12">
                <div class="mb-6">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-500">Your bouquet matches</p>
                    <h2 id="recommendation-results-heading" class="mt-2 font-display text-3xl font-medium text-slate-800 sm:text-4xl">Ready-made bouquets for you</h2>
                </div>

                @if ($recommendations->isEmpty())
                    <div class="rounded-3xl border border-dashed border-rose-200 bg-rose-50/30 px-6 py-12 text-center">
                        <h3 class="font-display text-2xl font-medium text-slate-800">No bouquets fit that budget right now.</h3>
                        <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500">Try a higher maximum budget, or explore all ready-made bouquets in our <a href="{{ route('customer.shop') }}" class="font-semibold text-rose-500 hover:text-rose-600">Shop</a>.</p>
                    </div>
                @else
                    <div class="grid gap-5 lg:grid-cols-2">
                        @foreach ($recommendations as $recommendation)
                            @php
                                $product = $recommendation['product'];
                                $dominantLabels = collect($recommendation['dominant_types'])
                                    ->map(fn ($type) => \Illuminate\Support\Str::headline($type));
                            @endphp
                            <article @class([
                                'relative overflow-hidden rounded-2xl border bg-white',
                                'border-rose-300 bg-gradient-to-br from-white via-white to-rose-50/80 shadow-xl shadow-rose-200/60 ring-1 ring-rose-200/70' => $recommendation['rank'] === 1,
                                'border-rose-100 shadow-sm shadow-rose-100/30' => $recommendation['rank'] !== 1,
                            ])>
                                @if ($recommendation['rank'] === 1)
                                    <div aria-hidden="true" class="pointer-events-none absolute -right-14 -top-16 z-0 h-36 w-36 rounded-full bg-rose-200/50 blur-3xl"></div>
                                    <div aria-hidden="true" class="absolute inset-x-0 top-0 z-20 h-1 bg-gradient-to-r from-rose-200 via-rose-400 to-amber-200"></div>
                                @endif
                                <div class="relative z-10 grid sm:grid-cols-[minmax(10rem,0.8fr)_minmax(0,1.2fr)]">
                                    <a href="{{ route('customer.products.show', $product) }}" class="relative block aspect-[4/3] self-start overflow-hidden bg-rose-50 sm:aspect-square">
                                        @if ($product->image)
                                            <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
                                        @else
                                            <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-rose-50 via-[#fffaf6] to-amber-50">
                                                <svg aria-hidden="true" class="h-20 w-20 text-rose-300" viewBox="0 0 40 40" fill="none"><path d="M20 22c-4.5-4.4-2.8-9.8 0-13 2.8 3.2 4.5 8.6 0 13Zm0 0c-6.2.2-8.8-4.2-9.5-8.5 4.8.4 9.2 3.1 9.5 8.5Zm0 0c6.2.2 8.8-4.2 9.5-8.5-4.8.4-9.2 3.1-9.5 8.5Z" fill="currentColor"/><circle cx="20" cy="21.5" r="2.4" fill="white"/></svg>
                                            </div>
                                        @endif
                                    </a>
                                    <div class="flex min-w-0 flex-col p-5 sm:p-6">
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-full bg-rose-50 px-2 text-sm font-semibold text-rose-600">#{{ $recommendation['rank'] }}</span>
                                            @if ($recommendation['rank'] === 1)
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-rose-400 to-pink-500 px-3 py-1.5 text-[10px] font-semibold uppercase tracking-[0.12em] text-white shadow-sm shadow-rose-300/70 ring-1 ring-white/70">
                                                    <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                                        <path d="m10 1.5 1.8 5.2L17 8.5l-5.2 1.8L10 15.5l-1.8-5.2L3 8.5l5.2-1.8L10 1.5Z"/>
                                                        <path d="m16 12 .9 2.1L19 15l-2.1.9L16 18l-.9-2.1L13 15l2.1-.9L16 12Z"/>
                                                    </svg>
                                                    Best Match
                                                </span>
                                            @endif
                                        </div>
                                        <h3 class="mt-3 font-display text-2xl font-medium leading-tight text-slate-800">
                                            <a href="{{ route('customer.products.show', $product) }}" class="transition hover:text-rose-500">{{ $product->name }}</a>
                                        </h3>
                                        @if ($product->description)
                                            <p class="mt-2 line-clamp-2 text-sm leading-5 text-slate-500">{{ $product->description }}</p>
                                        @endif

                                        <div class="mt-4 flex flex-wrap gap-2 text-xs">
                                            @if ($product->primary_color && isset($colors[$product->primary_color]))
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1.5 text-rose-700">
                                                    <span data-color="{{ $product->primary_color }}" class="bouquet-color-swatch h-3 w-3 rounded-full border border-slate-200"></span>
                                                    {{ $colors[$product->primary_color] }} primary
                                                </span>
                                            @else
                                                <span class="rounded-full bg-slate-50 px-3 py-1.5 text-slate-500">Primary color not specified</span>
                                            @endif
                                            @foreach ($product->occasions->take(2) as $occasion)
                                                <span class="rounded-full bg-slate-50 px-3 py-1.5 text-slate-600">{{ $occasion->name }}</span>
                                            @endforeach
                                        </div>
                                        <p class="mt-3 text-xs text-slate-500">
                                            Dominant flower type:
                                            {{ $dominantLabels->isNotEmpty() ? $dominantLabels->join(', ') : 'Not specified' }}
                                        </p>

                                        <div class="mt-auto border-t border-rose-50 pt-4">
                                            <div class="flex items-end justify-between gap-3">
                                                <div>
                                                    <p class="text-xs text-slate-500">Price</p>
                                                    <p class="mt-0.5 text-base font-semibold text-slate-800">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</p>
                                                </div>
                                                <div class="text-right">
                                                    <p class="text-xs text-slate-500">Preference score</p>
                                                    <p class="mt-0.5 font-mono text-lg font-semibold text-rose-600">{{ number_format($recommendation['score'], 4, '.', '') }}</p>
                                                </div>
                                            </div>
                                            <div class="mt-4 flex flex-wrap gap-2">
                                                <a href="{{ route('customer.products.show', $product) }}" class="inline-flex flex-1 items-center justify-center rounded-full border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-600 transition hover:bg-rose-50">View Details</a>
                                                <form method="POST" action="{{ route('customer.cart.products.store', $product) }}" class="flex-1">
                                                    @csrf
                                                    <input type="hidden" name="quantity" value="1">
                                                    <button type="submit" class="w-full rounded-full bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-500">Add to Cart</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
    </section>
@endsection
