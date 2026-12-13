@extends('layouts.customer')

@section('title', 'Bloom Your Moments')
@section('meta_description', 'Find a thoughtful bouquet for your next meaningful moment with SIBLOOMY.')

@section('content')
    <section class="relative isolate overflow-hidden bg-[#fbf8f6]">
        <div aria-hidden="true" class="absolute -left-28 top-16 h-72 w-72 rounded-full bg-rose-100/50 blur-3xl"></div>
        <div aria-hidden="true" class="absolute -right-20 bottom-0 h-80 w-80 rounded-full bg-amber-100/40 blur-3xl"></div>
        <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-5 py-14 sm:px-8 sm:py-20 lg:grid-cols-[0.92fr_1.08fr] lg:gap-16 lg:px-10 lg:py-24">
            <div class="max-w-xl">
                <p class="mb-5 inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.2em] text-rose-500">
                    <span class="h-px w-8 bg-rose-300"></span>
                    Flowers for every feeling
                </p>
                <h1 class="font-display text-6xl font-medium leading-[0.96] tracking-tight text-slate-800 sm:text-7xl lg:text-[5.5rem]">
                    Bloom Your<br><span class="italic text-rose-400">Moments.</span>
                </h1>
                <p class="mt-6 max-w-md text-base leading-7 text-slate-600 sm:text-lg sm:leading-8">
                    Welcome to SIBLOOMY. Find a thoughtful bouquet for the people, milestones, and little moments you want to make unforgettable.
                </p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('customer.shop') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-rose-400 px-7 py-3.5 text-sm font-semibold text-white shadow-lg shadow-rose-200/50 transition hover:-translate-y-0.5 hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                        Shop Now <span aria-hidden="true">&rarr;</span>
                    </a>
                    <a href="{{ route('customer.diy') }}" class="inline-flex items-center justify-center rounded-full border border-rose-200 bg-white/80 px-7 py-3.5 text-sm font-semibold text-slate-700 transition hover:border-rose-300 hover:bg-white hover:text-rose-500">
                        Create Your Bouquet
                    </a>
                </div>
                <div class="mt-10 flex items-center gap-3 text-xs text-slate-500">
                    <span class="flex -space-x-2">
                        <span class="h-7 w-7 rounded-full border-2 border-[#fbf8f6] bg-rose-200"></span>
                        <span class="h-7 w-7 rounded-full border-2 border-[#fbf8f6] bg-amber-200"></span>
                        <span class="h-7 w-7 rounded-full border-2 border-[#fbf8f6] bg-emerald-100"></span>
                    </span>
                    <span>Thoughtful blooms, chosen by you.</span>
                </div>
            </div>
            <div class="relative mx-auto w-full max-w-[620px]">
                <div aria-hidden="true" class="absolute -right-5 -top-5 h-28 w-28 rounded-full border border-rose-200/70 sm:-right-8 sm:-top-8 sm:h-40 sm:w-40"></div>
                <div aria-hidden="true" class="absolute -bottom-5 -left-5 h-24 w-24 rounded-full border border-amber-200/70 sm:-bottom-8 sm:-left-8 sm:h-36 sm:w-36"></div>
                <div class="relative overflow-hidden rounded-[44%_44%_8%_8%] bg-rose-100 shadow-2xl shadow-rose-200/40">
                    <img src="{{ asset('images/customer/hero-bouquet.svg') }}" alt="An illustrated bouquet of soft pink and white flowers in a ceramic vase" fetchpriority="high" class="aspect-[1/1.05] w-full object-cover object-center">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-900/20 via-transparent to-white/10"></div>
                    <div class="absolute bottom-5 left-5 right-5 flex items-end justify-between sm:bottom-7 sm:left-7 sm:right-7">
                        <div class="rounded-2xl bg-white/90 px-4 py-3 shadow-lg backdrop-blur sm:px-5 sm:py-4">
                            <p class="font-display text-2xl italic leading-none text-slate-800 sm:text-3xl">Made with feeling</p>
                            <p class="mt-1.5 text-[10px] uppercase tracking-[0.14em] text-slate-500">A bloom for your moment</p>
                        </div>
                        <span class="mb-1 hidden rounded-full border border-white/60 bg-white/75 px-3 py-2 text-[10px] font-medium uppercase tracking-[0.14em] text-slate-600 backdrop-blur sm:inline-flex">SIBLOOMY floral studio</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
        <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-400">Explore the collection</p>
                <h2 class="mt-2 font-display text-4xl font-medium text-slate-800 sm:text-5xl">Find your kind of bloom</h2>
            </div>
            <p class="max-w-sm text-sm leading-6 text-slate-500">Browse bouquets by the flowers and styles that speak to you.</p>
        </div>
        @if ($categories->isEmpty())
            <div class="rounded-2xl border border-dashed border-rose-200 bg-rose-50/30 px-6 py-10 text-center">
                <p class="font-display text-2xl text-slate-700">Our flower categories are taking shape.</p>
                <p class="mt-2 text-sm text-slate-500">Check back soon for more ways to explore.</p>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($categories->take(2) as $index => $category)
                    @php
                        $categoryTone = ['bg-rose-50 text-rose-400', 'bg-amber-50 text-amber-500', 'bg-emerald-50 text-emerald-500'][$index % 3];
                    @endphp
                    <a href="{{ route('customer.shop', ['category' => $category->slug]) }}" class="group flex min-h-40 items-center justify-between overflow-hidden rounded-2xl border border-rose-100/70 bg-white p-6 shadow-sm shadow-rose-100/30 transition hover:-translate-y-1 hover:border-rose-200 hover:shadow-lg hover:shadow-rose-100/50">
                        <div class="max-w-[70%]">
                            <span class="text-[10px] font-semibold uppercase tracking-[0.17em] text-rose-400">Explore flowers</span>
                            <h3 class="mt-2 font-display text-3xl font-medium text-slate-800 transition group-hover:text-rose-500">{{ $category->name }}</h3>
                            @if ($category->description)
                                <p class="mt-2 line-clamp-2 text-sm leading-5 text-slate-500">{{ $category->description }}</p>
                            @endif
                        </div>
                        <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full {{ $categoryTone }} transition duration-300 group-hover:rotate-6 group-hover:scale-105">
                            <svg aria-hidden="true" class="h-9 w-9" viewBox="0 0 40 40" fill="none">
                                <path d="M20 22c-4.5-4.4-2.8-9.8 0-13 2.8 3.2 4.5 8.6 0 13Z" fill="currentColor"/>
                                <path d="M20 22c-6.2.2-8.8-4.2-9.5-8.5 4.8.4 9.2 3.1 9.5 8.5Zm0 0c6.2.2 8.8-4.2 9.5-8.5-4.8.4-9.2 3.1-9.5 8.5Z" fill="currentColor" opacity=".7"/>
                                <path d="M20 22c-3.8 5.2-9.1 4.6-12.6 2.6 2.6-4.1 7.2-6.4 12.6-2.6Zm0 0c3.8 5.2 9.1 4.6 12.6 2.6-2.6-4.1-7.2-6.4-12.6-2.6Z" fill="currentColor" opacity=".5"/>
                                <circle cx="20" cy="21.5" r="2.4" fill="white"/>
                            </svg>
                        </span>
                    </a>
                @endforeach
                <a href="{{ route('customer.shop', ['browse' => 'categories']) }}" class="group flex min-h-40 items-center justify-center gap-3 overflow-hidden rounded-2xl border border-rose-200 bg-white p-6 text-center shadow-sm shadow-rose-100/30 transition hover:-translate-y-1 hover:border-rose-300 hover:bg-rose-50/60 hover:shadow-lg hover:shadow-rose-100/50">
                    <span class="font-display text-3xl font-medium text-slate-800 transition group-hover:text-rose-500">More categories</span>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-500 transition group-hover:bg-rose-400 group-hover:text-white" aria-hidden="true">&rarr;</span>
                </a>
            </div>
        @endif
    </section>

    <section class="bg-[#fbf8f6]">
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
            <div class="mb-8 text-center">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-400">For every little and big thing</p>
                <h2 class="mt-2 font-display text-4xl font-medium text-slate-800 sm:text-5xl">Shop by occasion</h2>
                <p class="mx-auto mt-3 max-w-lg text-sm leading-6 text-slate-500">A thoughtful way to say congratulations, thank you, or simply, "I'm thinking of you."</p>
            </div>
            @if ($occasions->isEmpty())
                <p class="mb-4 text-center text-sm text-slate-500">Our occasion collection will appear here as it becomes available.</p>
            @endif
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($occasions as $occasion)
                    <a href="{{ route('customer.shop', ['occasion' => $occasion->slug]) }}" class="group relative isolate flex min-h-56 items-end overflow-hidden rounded-2xl bg-rose-100 p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
                        @if ($occasion->image)
                            <img src="{{ asset('storage/'.$occasion->image) }}" alt="" loading="lazy" class="absolute inset-0 -z-20 h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-slate-900/70 via-slate-900/10 to-transparent"></div>
                            <div class="relative text-white">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-white/75">A moment to celebrate</p>
                                <h3 class="mt-1 font-display text-3xl font-medium">{{ $occasion->name }}</h3>
                                @if ($occasion->description)
                                    <p class="mt-1 line-clamp-2 max-w-xs text-sm leading-5 text-white/80">{{ $occasion->description }}</p>
                                @endif
                            </div>
                        @else
                            <div class="absolute -right-5 -top-8 -z-10 h-40 w-40 rounded-full border border-rose-200/70 transition duration-500 group-hover:scale-110"></div>
                            <div class="absolute right-8 top-7 -z-10 h-24 w-24 rounded-full bg-white/60 blur-sm"></div>
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-rose-500">A moment to celebrate</p>
                                <h3 class="mt-2 font-display text-3xl font-medium text-slate-800">{{ $occasion->name }}</h3>
                                @if ($occasion->description)
                                    <p class="mt-2 line-clamp-2 max-w-xs text-sm leading-5 text-slate-600">{{ $occasion->description }}</p>
                                @endif
                            </div>
                        @endif
                        <span class="absolute bottom-6 right-6 flex h-10 w-10 items-center justify-center rounded-full bg-white/90 text-slate-600 transition group-hover:bg-rose-400 group-hover:text-white" aria-hidden="true">&rarr;</span>
                    </a>
                @endforeach
                <a href="{{ route('customer.shop', ['browse' => 'occasions']) }}" class="group flex min-h-56 items-center justify-center gap-3 rounded-2xl border border-rose-200 bg-white p-6 text-center shadow-sm shadow-rose-100/30 transition hover:-translate-y-1 hover:border-rose-300 hover:bg-rose-50/60 hover:shadow-lg hover:shadow-rose-100/50">
                    <span class="font-display text-3xl font-medium text-slate-800 transition group-hover:text-rose-500">More occasions</span>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-500 transition group-hover:bg-rose-400 group-hover:text-white" aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
        <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-400">Chosen for your moments</p>
                <h2 class="mt-2 font-display text-4xl font-medium text-slate-800 sm:text-5xl">Ready-made bouquets</h2>
            </div>
            <a href="{{ route('customer.shop') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-rose-500 transition hover:gap-3">View all products <span aria-hidden="true">&rarr;</span></a>
        </div>
        @if ($products->isEmpty())
            <div class="rounded-2xl border border-dashed border-rose-200 bg-rose-50/30 px-6 py-12 text-center">
                <p class="font-display text-2xl text-slate-700">Fresh bouquets are on their way.</p>
                <p class="mt-2 text-sm text-slate-500">Available arrangements will be shown here.</p>
            </div>
        @endif
        <div class="grid gap-x-5 gap-y-8 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($products as $product)
                <article class="group">
                    <a href="{{ route('customer.products.show', $product) }}" class="relative block overflow-hidden rounded-2xl bg-rose-50">
                        @if ($product->image)
                            <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" loading="lazy" class="block aspect-square w-full object-cover transition duration-500 group-hover:scale-[1.035]">
                        @else
                            <div class="flex aspect-square items-center justify-center bg-gradient-to-br from-rose-50 via-[#fffaf6] to-amber-50">
                                <svg aria-hidden="true" class="h-24 w-24 text-rose-300 transition duration-500 group-hover:scale-110" viewBox="0 0 40 40" fill="none">
                                    <path d="M20 22c-4.5-4.4-2.8-9.8 0-13 2.8 3.2 4.5 8.6 0 13Z" fill="currentColor"/>
                                    <path d="M20 22c-6.2.2-8.8-4.2-9.5-8.5 4.8.4 9.2 3.1 9.5 8.5Zm0 0c6.2.2 8.8-4.2 9.5-8.5-4.8.4-9.2 3.1-9.5 8.5Z" fill="currentColor" opacity=".7"/>
                                    <path d="M20 22c-3.8 5.2-9.1 4.6-12.6 2.6 2.6-4.1 7.2-6.4 12.6-2.6Zm0 0c3.8 5.2 9.1 4.6 12.6 2.6-2.6-4.1-7.2-6.4-12.6-2.6Z" fill="currentColor" opacity=".5"/>
                                    <circle cx="20" cy="21.5" r="2.4" fill="white"/>
                                </svg>
                            </div>
                        @endif
                        <span class="absolute bottom-4 right-4 inline-flex h-10 w-10 translate-y-2 items-center justify-center rounded-full bg-white text-slate-700 opacity-0 shadow-md transition group-hover:translate-y-0 group-hover:opacity-100" aria-hidden="true">&rarr;</span>
                    </a>
                    <div class="flex items-start justify-between gap-3 pt-4">
                        <div>
                            <h3 class="font-display text-2xl font-medium text-slate-800 transition group-hover:text-rose-500">
                                <a href="{{ route('customer.products.show', $product) }}">{{ $product->name }}</a>
                            </h3>
                            @if ($product->occasions->isNotEmpty())
                                <p class="mt-1 text-xs text-slate-400">{{ $product->occasions->take(2)->pluck('name')->join(' · ') }}</p>
                            @endif
                        </div>
                        <p class="shrink-0 pt-1 text-sm font-semibold text-slate-700">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</p>
                    </div>
                </article>
            @endforeach
            <article class="group">
                <a href="{{ route('customer.shop') }}" class="relative flex aspect-square items-center justify-center overflow-hidden rounded-2xl border border-rose-100 bg-gradient-to-br from-rose-50 via-[#fffaf6] to-amber-50 p-6 text-center shadow-sm shadow-rose-100/30 transition hover:-translate-y-1 hover:border-rose-200 hover:shadow-lg hover:shadow-rose-100/50">
                    <span aria-hidden="true" class="absolute -right-8 -top-8 h-40 w-40 rounded-full border border-rose-200/70 transition duration-500 group-hover:scale-110"></span>
                    <span aria-hidden="true" class="absolute bottom-5 left-5 h-24 w-24 rounded-full bg-white/70 blur-sm"></span>
                    <span class="relative">
                        <span class="block text-[10px] font-semibold uppercase tracking-[0.18em] text-rose-500">SIBLOOMY collection</span>
                        <span class="mt-2 block font-display text-4xl font-medium text-slate-800 transition group-hover:text-rose-500">More</span>
                        <span class="mx-auto mt-4 flex h-10 w-10 items-center justify-center rounded-full bg-white text-rose-500 shadow-sm transition group-hover:bg-rose-400 group-hover:text-white" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                                <path d="M3.5 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                    </span>
                </a>
                <div class="pt-4">
                    <h3 class="font-display text-2xl font-medium text-slate-800 transition group-hover:text-rose-500">All bouquets</h3>
                    <p class="mt-1 text-xs text-slate-400">Explore the complete collection</p>
                </div>
            </article>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 pb-16 sm:px-8 sm:pb-20 lg:px-10">
        <div class="grid overflow-hidden rounded-[2rem] bg-[#f7efed] md:grid-cols-2">
            <div class="flex flex-col justify-center px-7 py-10 sm:px-12 sm:py-14">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-500">A little creativity goes a long way</p>
                <h2 class="mt-3 max-w-md font-display text-4xl font-medium leading-tight text-slate-800 sm:text-5xl">Make it yours, petal by petal.</h2>
                <p class="mt-4 max-w-md text-sm leading-6 text-slate-600">Have a color in mind or a flower you love? Our DIY bouquet experience is on its way, giving you room to create something personal.</p>
                <a href="{{ route('customer.diy') }}" class="mt-7 inline-flex w-fit items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-rose-400 hover:text-white">Create Your Bouquet <span aria-hidden="true">&rarr;</span></a>
            </div>
            <div class="relative min-h-64 overflow-hidden bg-[#f2dedc] md:min-h-[380px]">
                <img src="{{ asset('images/customer/diy-bouquet.svg') }}" alt="A hand-wrapped bouquet with soft pink flowers and greenery" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-r from-[#f7efed]/25 to-transparent"></div>
                <span class="absolute bottom-5 right-5 rounded-full bg-white/85 px-4 py-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-600 backdrop-blur">Your own kind of bloom</span>
            </div>
        </div>
    </section>

    <section class="border-t border-rose-50">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 px-5 py-14 sm:px-8 md:flex-row md:items-center md:justify-between lg:px-10 lg:py-16">
            <div class="max-w-2xl">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-400">A little about us</p>
                <h2 class="mt-2 font-display text-4xl font-medium text-slate-800 sm:text-5xl">Flowers make room for feeling.</h2>
                <p class="mt-3 max-w-xl text-sm leading-6 text-slate-500">SIBLOOMY is here to make it a little easier to turn a kind thought into a beautiful gesture.</p>
            </div>
            <a href="{{ route('customer.about') }}" class="inline-flex w-fit shrink-0 items-center gap-2 rounded-full border border-rose-200 px-6 py-3 text-sm font-semibold text-slate-700 transition hover:border-rose-400 hover:bg-rose-50 hover:text-rose-600">More about SIBLOOMY <span aria-hidden="true">&rarr;</span></a>
        </div>
    </section>
@endsection
