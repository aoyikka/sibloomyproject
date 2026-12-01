@extends('layouts.customer')

@section('title', 'DIY Bouquet Builder')
@section('meta_description', 'Create a personal bouquet with fresh flowers from SIBLOOMY.')

@php
    $editingItemKey = $editingItemKey ?? null;
    $initialSelections = $initialSelections ?? [];
    $initialNote = $initialNote ?? '';
    $pricingTiers = $pricingTiers ?? [];
@endphp

@section('content')
    <section class="relative isolate overflow-hidden bg-[#fffaf8]">
        <div aria-hidden="true" class="absolute -right-20 -top-24 -z-10 h-80 w-80 rounded-full bg-rose-100/70 blur-3xl"></div>
        <div aria-hidden="true" class="absolute -bottom-24 left-0 -z-10 h-72 w-72 rounded-full bg-amber-100/50 blur-3xl"></div>
        <div class="mx-auto max-w-7xl px-5 py-14 sm:px-8 sm:py-20 lg:px-10">
            <p class="text-center text-[11px] font-semibold uppercase tracking-[0.22em] text-rose-500">A little creation, made yours</p>
            <h1 class="mt-3 text-center font-display text-4xl font-medium text-slate-800 sm:text-5xl">{{ $editingItemKey ? 'Edit Your Bouquet' : 'Create Your Bouquet' }}</h1>
            <p class="mx-auto mt-4 max-w-2xl text-center text-sm leading-7 text-slate-600 sm:text-base">
                Choose the flowers you love, then build an arrangement that feels like you. Your selection and estimated total update as you go.
            </p>
            <div class="mx-auto mt-8 flex max-w-3xl flex-col gap-3 text-sm text-slate-600 sm:flex-row sm:justify-center sm:gap-8">
                <p><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-rose-100 text-xs font-semibold text-rose-600">1</span>Choose your stems</p>
                <p><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-rose-100 text-xs font-semibold text-rose-600">2</span>Adjust your quantities</p>
                <p><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-rose-100 text-xs font-semibold text-rose-600">3</span>Add a personal note</p>
            </div>
        </div>
    </section>

    <form method="POST" action="{{ route('customer.cart.diy.store') }}" class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-10"
        x-data="bouquetBuilder(@js($builderFlowers), @js(old('flowers', $initialSelections)), @js(old('note', $initialNote)), @js($pricingTiers))">
        @csrf
        @if ($editingItemKey)
            <input type="hidden" name="edit_item_key" value="{{ $editingItemKey }}">
        @endif
        <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_360px]">
            <div>
                <div class="mb-6">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-500">The flower bar</p>
                    <h2 class="mt-2 font-display text-3xl font-medium text-slate-800">Choose your stems</h2>
                    <p class="mt-2 text-sm text-slate-500">Choose the flowers and quantities for your custom arrangement.</p>
                </div>

                @if ($flowers->isEmpty())
                    <div class="rounded-2xl border border-dashed border-rose-200 bg-[#fffaf8] px-6 py-14 text-center">
                        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-white text-rose-400 shadow-sm">
                            <svg aria-hidden="true" class="h-7 w-7" viewBox="0 0 32 32" fill="none">
                                <path d="M16 17.5c-3.8-3.7-2.3-8.3 0-11 2.3 2.7 3.8 7.3 0 11Zm0 0c-5.3.2-7.5-3.6-8.1-7.2 4.1.3 7.9 2.6 8.1 7.2Zm0 0c5.3.2 7.5-3.6 8.1-7.2-4.1.3-7.9 2.6-8.1 7.2Z" fill="currentColor"/>
                                <path d="M16 19v7m0-4c-2-2-3.7-2.2-5.5-1.8M16 24c2-2 3.7-2.2 5.5-1.8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <h3 class="mt-4 font-display text-2xl font-medium text-slate-800">A fresh delivery is on its way</h3>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">There are no flowers available for the bouquet builder right now. Please check back soon.</p>
                    </div>
                @else
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($flowers as $flower)
                            <article class="group overflow-hidden rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/40 transition hover:-translate-y-0.5 hover:shadow-md hover:shadow-rose-100/60">
                                <div class="flex h-32 items-center justify-center rounded-xl bg-gradient-to-br from-rose-50 via-[#fffaf8] to-amber-50">
                                    <svg aria-hidden="true" class="h-16 w-16 text-rose-300 transition group-hover:scale-105" viewBox="0 0 64 64" fill="none">
                                        <path d="M32 31c-9-8.5-5.5-19 0-25 5.5 6 9 16.5 0 25Z" fill="currentColor"/>
                                        <path d="M32 31C19.5 31.5 13.5 22.5 12 14c11.5 1 22 7.5 20 17Zm0 0c12.5.5 18.5-8.5 20-17-11.5 1-22 7.5-20 17Z" fill="currentColor" opacity=".72"/>
                                        <path d="M32 31C24.5 41.5 14 40.5 7 36.5 12 28.5 21 24 32 31Zm0 0c7.5 10.5 18 9.5 25 5.5C52 28.5 43 24 32 31Z" fill="currentColor" opacity=".5"/>
                                        <circle cx="32" cy="30" r="4" fill="white"/>
                                        <path d="M32 35v21m0-12c-6-6-11-6.5-16-5m16 13c6-6 11-6.5 16-5" stroke="#719875" stroke-width="2" stroke-linecap="round"/>
                                    </svg>
                                </div>
                                <div class="mt-4">
                                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-rose-400">{{ $flower->category?->name ?? 'Flowers' }}</p>
                                    <h3 class="mt-1 text-base font-semibold text-slate-800">{{ $flower->name }}</h3>
                                    @if ($flower->description)
                                        <p class="mt-1 line-clamp-2 text-xs leading-5 text-slate-500">{{ $flower->description }}</p>
                                    @endif
                                    <div class="mt-3 flex items-center justify-between gap-2">
                                        <div>
                                            <p class="text-sm font-semibold text-slate-800">Rp {{ number_format((float) $flower->price_per_stem, 0, ',', '.') }} <span class="font-normal text-slate-400">/ stem</span></p>
                                        </div>
                                        <div class="flex items-center gap-2" x-cloak>
                                            <template x-if="quantityFor({ id: {{ $flower->id }} }) === 0">
                                                <button type="button" x-on:click="changeQuantity({ id: {{ $flower->id }} }, 1)"
                                                    class="rounded-full border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50"
                                                    aria-label="Add {{ $flower->name }}">Add</button>
                                            </template>
                                            <template x-if="quantityFor({ id: {{ $flower->id }} }) > 0">
                                                <div class="flex items-center gap-2">
                                                    <button type="button" x-on:click="changeQuantity({ id: {{ $flower->id }} }, -1)"
                                                        class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-rose-200 text-rose-600 transition hover:bg-rose-50"
                                                        aria-label="Remove one {{ $flower->name }}">−</button>
                                                    <span class="min-w-5 text-center text-sm font-semibold text-slate-700" x-text="quantityFor({ id: {{ $flower->id }} })"></span>
                                                    <button type="button" x-on:click="changeQuantity({ id: {{ $flower->id }} }, 1)"
                                                        class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-rose-200 text-rose-600 transition hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40"
                                                        aria-label="Add one {{ $flower->name }}">+</button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                    <button type="submit" name="quantity" value="1" formmethod="POST"
                                        formaction="{{ route('customer.cart.flowers.store', $flower) }}"
                                        class="mt-4 w-full rounded-full border border-rose-200 bg-white px-3 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                                        Add 1 stem to cart
                                    </button>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>

            <aside class="rounded-2xl border border-rose-100 bg-[#fffaf8] p-5 shadow-sm shadow-rose-100/40 lg:sticky lg:top-6 sm:p-6">
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-rose-500">Your arrangement</p>
                <h2 class="mt-2 font-display text-2xl font-medium text-slate-800">Bouquet summary</h2>

                <div class="mt-5 border-y border-rose-100 py-4">
                    <template x-if="selectedFlowers.length === 0">
                        <p class="py-2 text-sm leading-6 text-slate-500">Your bouquet is waiting to bloom. Add flowers to get started.</p>
                    </template>
                    <template x-for="(flower, index) in selectedFlowers" x-bind:key="flower.id">
                        <div class="flex items-start justify-between gap-3 py-2">
                            <input type="hidden" x-bind:name="`flowers[${index}][flower_id]`" x-bind:value="flower.id">
                            <input type="hidden" x-bind:name="`flowers[${index}][quantity]`" x-bind:value="flower.quantity">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-700" x-text="flower.name"></p>
                                <p class="mt-0.5 text-xs text-slate-400"><span x-text="flower.quantity"></span> stems · <span x-text="formatPrice(flower.pricePerStemCents)"></span> each</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-sm font-medium text-slate-700" x-text="formatPrice(flower.subtotalCents)"></p>
                                <button type="button" x-on:click="removeFlower(flower)" class="mt-1 text-xs text-rose-500 underline decoration-rose-200 underline-offset-2 hover:text-rose-700">Remove</button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex justify-between py-4 text-sm">
                    <span class="text-slate-500">Total stems</span>
                    <span class="font-semibold text-slate-700" x-text="totalStems"></span>
                </div>
                <div class="space-y-2 border-t border-rose-100 py-4 text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Flower subtotal</span>
                        <span class="font-medium text-slate-700" x-text="formatPrice(totalCents)"></span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">DIY additional service fee</span>
                        <span class="font-medium text-slate-700" x-text="additionalFeeCents === null ? (totalStems === 0 ? '—' : 'Not configured') : formatPrice(additionalFeeCents)"></span>
                    </div>
                </div>
                <div class="flex items-baseline justify-between border-t border-rose-100 pt-4">
                    <span class="text-sm font-medium text-slate-600">Estimated total</span>
                    <span class="text-lg font-semibold text-rose-600" x-text="formatPrice(estimatedTotalCents)"></span>
                </div>
                <p x-cloak x-show="pricingMessage" role="alert" class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs leading-5 text-amber-800" x-text="pricingMessage"></p>

                <div class="mt-5">
                    <label for="bouquet-note" class="block text-sm font-medium text-slate-700">A note for your bouquet <span class="font-normal text-slate-400">(optional)</span></label>
                    <textarea id="bouquet-note" name="note" x-model="note" maxlength="300" rows="3"
                        class="mt-2 block w-full resize-y rounded-xl border border-rose-100 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                        placeholder="Share a color preference or a little detail..."></textarea>
                    <p class="mt-1.5 text-right text-xs text-slate-400"><span x-text="note.length"></span>/300 characters</p>
                </div>

                @if (isset($errors) && $errors->any())
                    <p role="alert" class="mt-4 rounded-xl border border-rose-200 bg-white px-3 py-2 text-sm text-rose-700">{{ $errors->first() }}</p>
                @endif
                <button type="submit" x-bind:disabled="selectedFlowers.length === 0 || additionalFeeCents === null" aria-describedby="cart-placeholder-note"
                    class="mt-5 w-full rounded-full bg-rose-400 px-5 py-3 text-sm font-semibold text-white transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200 disabled:cursor-not-allowed disabled:bg-rose-300 disabled:opacity-70">
                    {{ $editingItemKey ? 'Update Cart' : 'Add to Cart' }}
                </button>
                <p id="cart-placeholder-note" class="mt-2 text-center text-xs leading-5 text-slate-400">Flower availability is confirmed when order processing begins.</p>
            </aside>
        </div>
    </form>
@endsection
