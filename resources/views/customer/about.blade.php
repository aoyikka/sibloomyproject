@extends('layouts.customer')

@section('title', 'About Us')
@section('meta_description', 'Discover SIBLOOMY, our love of meaningful flowers, and ways to create your own bouquet.')

@section('content')
    <section class="relative isolate overflow-hidden bg-[#fbf8f6]">
        <div aria-hidden="true" class="absolute -left-24 top-10 -z-10 h-72 w-72 rounded-full bg-rose-100/60 blur-3xl"></div>
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-5 py-12 sm:px-8 sm:py-16 lg:grid-cols-[1fr_0.9fr] lg:gap-16 lg:px-10 lg:py-20">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-rose-500">A flower shop with feeling</p>
                <h1 class="mt-3 font-display text-5xl font-medium leading-tight text-slate-800 sm:text-6xl">Flowers to say what matters.</h1>
                <p class="mt-5 max-w-xl text-base leading-7 text-slate-600">
                    SIBLOOMY is a flower shop for expressing feelings and making meaningful moments through flowers. Explore thoughtful floral designs or create a bouquet that feels personal to you.
                </p>
                <a href="{{ route('customer.shop') }}" class="mt-7 inline-flex items-center gap-2 rounded-full bg-rose-400 px-6 py-3 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500">
                    Explore our flowers <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
            <div class="relative mx-auto w-full max-w-lg">
                <div class="overflow-hidden rounded-[2rem] border border-white bg-rose-50 shadow-xl shadow-rose-200/30">
                    <img src="{{ asset('images/customer/hero-bouquet.svg') }}" alt="An illustrated bouquet of soft pink and white flowers" class="aspect-square w-full object-cover">
                </div>
                <p class="absolute -bottom-4 left-4 rounded-full border border-rose-100 bg-white px-4 py-2 text-xs font-medium text-rose-600 shadow-sm sm:left-8">Bloom Your Moments.</p>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
        <div class="mx-auto max-w-3xl text-center">
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-400">Our philosophy</p>
            <h2 class="mt-3 font-display text-4xl font-medium text-slate-800 sm:text-5xl">Why Do We Bloom?</h2>
            <p class="mt-5 text-base leading-7 text-slate-600">
                “Bloom Your Moments” is our reminder that even a small gesture can make a moment feel special. Flowers help express love, appreciation, happiness, and the meaningful feelings that are sometimes hard to put into words.
            </p>
        </div>
        <div class="mx-auto mt-8 grid max-w-4xl gap-3 sm:grid-cols-3">
            <div class="rounded-2xl border border-rose-100 bg-[#fffaf8] px-4 py-5 text-center">
                <span class="text-sm font-medium text-slate-700">A little love</span>
            </div>
            <div class="rounded-2xl border border-rose-100 bg-[#fffaf8] px-4 py-5 text-center">
                <span class="text-sm font-medium text-slate-700">A heartfelt thank you</span>
            </div>
            <div class="rounded-2xl border border-rose-100 bg-[#fffaf8] px-4 py-5 text-center">
                <span class="text-sm font-medium text-slate-700">A moment worth celebrating</span>
            </div>
        </div>
    </section>

    <section class="bg-[#fffaf8]">
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
            <div class="mb-9 text-center">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-400">Find your kind of bloom</p>
                <h2 class="mt-3 font-display text-4xl font-medium text-slate-800 sm:text-5xl">What Can You Find Here?</h2>
                <p class="mx-auto mt-4 max-w-2xl text-sm leading-6 text-slate-600">Choose a ready-to-gift arrangement, pick flowers by the stem, or make something uniquely yours.</p>
            </div>

            <div class="grid gap-5 md:grid-cols-3">
                <article class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/30">
                    <img src="{{ asset('images/customer/hero-bouquet.svg') }}" alt="A ready-made bouquet arranged in soft floral colors" loading="lazy" class="aspect-[4/3] w-full object-cover">
                    <div class="p-5">
                        <h3 class="font-display text-2xl font-medium text-slate-800">Ready-made bouquets</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Thoughtfully arranged bouquets, ready to bring a little joy to someone’s day.</p>
                        <a href="{{ route('customer.shop') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-rose-600 hover:text-rose-700">Browse bouquets <span aria-hidden="true">&rarr;</span></a>
                    </div>
                </article>

                <article class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/30">
                    <img src="{{ asset('images/customer/flower-placeholder.svg') }}" alt="A soft pink flower illustration" loading="lazy" class="aspect-[4/3] w-full bg-rose-50 object-cover">
                    <div class="p-5">
                        <h3 class="font-display text-2xl font-medium text-slate-800">Individual flower stems</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Choose individual flowers by the stem and bring home the varieties you love.</p>
                        <a href="{{ route('customer.shop') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-rose-600 hover:text-rose-700">Shop individual stems <span aria-hidden="true">&rarr;</span></a>
                    </div>
                </article>

                <article class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/30">
                    <img src="{{ asset('images/customer/diy-bouquet.svg') }}" alt="An illustrated hand-wrapped DIY bouquet" loading="lazy" class="aspect-[4/3] w-full object-cover">
                    <div class="p-5">
                        <h3 class="font-display text-2xl font-medium text-slate-800">DIY bouquets</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Create your own flower arrangement by choosing the stems and quantities that feel right.</p>
                        <a href="{{ route('customer.diy') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-rose-600 hover:text-rose-700">Create your bouquet <span aria-hidden="true">&rarr;</span></a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section id="contact" class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
        <div class="grid gap-8 rounded-3xl border border-rose-100 bg-white p-6 shadow-sm shadow-rose-100/30 sm:p-9 md:grid-cols-[1fr_0.8fr] md:items-center">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-400">We’re happy to help</p>
                <h2 class="mt-3 font-display text-4xl font-medium text-slate-800 sm:text-5xl">Have Something to Ask?</h2>
                <p class="mt-4 max-w-xl text-sm leading-6 text-slate-600">For questions about SIBLOOMY or our flowers, send us an email. We’re here every day during our operating hours.</p>
            </div>
            <div class="space-y-4 rounded-2xl bg-[#fffaf8] p-5 sm:p-6">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-rose-400">Email</p>
                    <a href="mailto:sibloomybouquet@gmail.com" class="mt-1 inline-block break-all text-sm font-semibold text-slate-800 underline decoration-rose-200 underline-offset-4 hover:text-rose-600">sibloomybouquet@gmail.com</a>
                </div>
                <div class="border-t border-rose-100 pt-4">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-rose-400">Operating hours</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">9:00 AM – 10:00 PM</p>
                </div>
                <div class="border-t border-rose-100 pt-4">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-rose-400">Location</p>
                    <p class="mt-1 text-sm font-semibold leading-6 text-slate-800">Jl. Melati Raya, Karawaci, Tangerang, Banten, Indonesia</p>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-[#fbf8f6]">
        <div class="mx-auto max-w-4xl px-5 py-16 text-center sm:px-8 sm:py-20">
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-rose-500">Your moment is waiting</p>
            <h2 class="mt-3 font-display text-4xl font-medium text-slate-800 sm:text-5xl">Ready to Bloom Your Moments?</h2>
            <p class="mx-auto mt-4 max-w-xl text-sm leading-6 text-slate-600">Find a bouquet that says it for you, or create an arrangement from the stems you love.</p>
            <div class="mt-7 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('customer.shop') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-rose-400 px-7 py-3 text-sm font-semibold text-white transition hover:bg-rose-500">Shop Now <span aria-hidden="true">&rarr;</span></a>
                <a href="{{ route('customer.diy') }}" class="inline-flex items-center justify-center rounded-full border border-rose-200 bg-white px-7 py-3 text-sm font-semibold text-slate-700 transition hover:border-rose-300 hover:text-rose-600">Create Your Bouquet</a>
            </div>
        </div>
    </section>
@endsection
