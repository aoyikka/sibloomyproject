<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="@yield('meta_description', 'Thoughtful bouquets and floral moments from SIBLOOMY.')">
        <title>@yield('title', 'SIBLOOMY') | SIBLOOMY</title>
        <style>[x-cloak] { display: none !important; }</style>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=cormorant-garamond:400,500,600,700|figtree:400,500,600,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-white font-sans text-slate-700 antialiased">
        <div class="flex min-h-screen flex-col">
            <header class="relative z-40 border-b border-rose-100/80 bg-white/95 backdrop-blur" x-data="{ mobileOpen: false, shopOpen: false, mobileShopOpen: false }">
                <nav aria-label="Main navigation" class="mx-auto flex min-h-[76px] max-w-7xl items-center justify-between gap-5 px-5 sm:px-8 lg:px-10">
                    <a href="{{ route('customer.home') }}" class="group inline-flex shrink-0 items-center gap-2.5" aria-label="SIBLOOMY home">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-rose-50 text-rose-400 transition group-hover:bg-rose-100">
                            <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 32 32" fill="none">
                                <path d="M16 17.5c-3.8-3.7-2.3-8.3 0-11 2.3 2.7 3.8 7.3 0 11Z" fill="currentColor"/>
                                <path d="M16 17.5c-5.3.2-7.5-3.6-8.1-7.2 4.1.3 7.9 2.6 8.1 7.2Zm0 0c5.3.2 7.5-3.6 8.1-7.2-4.1.3-7.9 2.6-8.1 7.2Z" fill="currentColor" opacity=".72"/>
                                <path d="M16 17.5c-3.2 4.4-7.7 3.9-10.7 2.2 2.2-3.5 6.1-5.4 10.7-2.2Zm0 0c3.2 4.4 7.7 3.9 10.7 2.2-2.2-3.5-6.1-5.4-10.7-2.2Z" fill="currentColor" opacity=".52"/>
                                <circle cx="16" cy="17" r="2" fill="white"/>
                                <path d="M16 20v7m0-4c-2.2-2.4-4.1-2.6-6.1-2.1M16 25c2.2-2.4 4.1-2.6 6.1-2.1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <span>
                            <span class="block text-[15px] font-semibold tracking-[0.23em] text-slate-800">SIBLOOMY</span>
                            <span class="mt-0.5 block text-[9px] uppercase tracking-[0.24em] text-rose-400">Bloom your moments</span>
                        </span>
                    </a>

                    <div class="hidden items-center gap-7 lg:flex">
                        <a href="{{ route('customer.home') }}" @class(['text-sm transition hover:text-rose-500', 'font-semibold text-rose-500' => request()->routeIs('customer.home'), 'text-slate-600' => ! request()->routeIs('customer.home')])>Home</a>
                        <div class="relative" x-on:click.outside="shopOpen = false" x-on:keydown.escape.window="shopOpen = false">
                            <button type="button" @class(['inline-flex items-center gap-1.5 text-sm transition hover:text-rose-500', 'font-semibold text-rose-500' => request()->routeIs('customer.shop', 'customer.products.show'), 'text-slate-600' => ! request()->routeIs('customer.shop', 'customer.products.show')]) aria-controls="desktop-shop-menu" x-bind:aria-expanded="shopOpen.toString()" x-on:click="shopOpen = !shopOpen">
                                Shop
                                <svg aria-hidden="true" class="h-4 w-4 transition" x-bind:class="shopOpen ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="none"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <div id="desktop-shop-menu" x-cloak x-show="shopOpen" x-transition.origin.top.left class="absolute left-1/2 top-full z-50 mt-5 w-[min(760px,90vw)] -translate-x-1/2 rounded-2xl border border-rose-100 bg-white p-6 shadow-xl shadow-rose-100/50">
                                <div class="grid gap-6 sm:grid-cols-3">
                                    <div>
                                        <p class="mb-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-400">By occasion</p>
                                        <div class="space-y-2">
                                            @forelse ($occasions as $occasion)
                                                <a href="{{ route('customer.shop', ['occasion' => $occasion->slug]) }}" class="block text-sm text-slate-600 transition hover:translate-x-0.5 hover:text-rose-500">{{ $occasion->name }}</a>
                                            @empty
                                                <p class="text-xs leading-5 text-slate-400">Occasions are coming soon.</p>
                                            @endforelse
                                        </div>
                                    </div>
                                    <div>
                                        <p class="mb-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-400">By flower category</p>
                                        <div class="space-y-2">
                                            @forelse ($categories as $category)
                                                <a href="{{ route('customer.shop', ['category' => $category->slug]) }}" class="block text-sm text-slate-600 transition hover:translate-x-0.5 hover:text-rose-500">{{ $category->name }}</a>
                                            @empty
                                                <p class="text-xs leading-5 text-slate-400">Categories are coming soon.</p>
                                            @endforelse
                                        </div>
                                    </div>
                                    <div>
                                        <p class="mb-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-400">By color</p>
                                        <div class="flex flex-wrap gap-2">
                                            @forelse ($colors as $color => $colorLabel)
                                                <a href="{{ route('customer.shop', ['color' => $color]) }}" class="rounded-full border border-rose-100 px-3 py-1.5 text-xs text-slate-600 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600">{{ $colorLabel }}</a>
                                            @empty
                                                <p class="text-xs leading-5 text-slate-400">Colorful bouquets are coming soon.</p>
                                            @endforelse
                                        </div>
                                        <a href="{{ route('customer.shop') }}" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-slate-800 transition hover:text-rose-500">
                                            All products
                                            <span aria-hidden="true">&rarr;</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <a href="{{ route('customer.recommendations.create') }}" @class(['text-sm transition hover:text-rose-500', 'font-semibold text-rose-500' => request()->routeIs('customer.recommendations.*'), 'text-slate-600' => ! request()->routeIs('customer.recommendations.*')])>Find Your Bouquet</a>
                        <a href="{{ route('customer.diy') }}" @class(['text-sm transition hover:text-rose-500', 'font-semibold text-rose-500' => request()->routeIs('customer.diy'), 'text-slate-600' => ! request()->routeIs('customer.diy')])>DIY Bouquet</a>
                        <a href="{{ route('customer.track') }}" @class(['text-sm transition hover:text-rose-500', 'font-semibold text-rose-500' => request()->routeIs('customer.track'), 'text-slate-600' => ! request()->routeIs('customer.track')])>Track Order</a>
                        <a href="{{ route('customer.about') }}" @class(['text-sm transition hover:text-rose-500', 'font-semibold text-rose-500' => request()->routeIs('customer.about'), 'text-slate-600' => ! request()->routeIs('customer.about')])>About Us</a>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('customer.cart') }}" @class(['relative inline-flex h-10 w-10 items-center justify-center rounded-full transition hover:bg-rose-50 hover:text-rose-500', 'bg-rose-50 text-rose-500' => request()->routeIs('customer.cart'), 'text-slate-600' => ! request()->routeIs('customer.cart')]) aria-label="View cart{{ $cartItemCount > 0 ? ' ('.$cartItemCount.' '.\Illuminate\Support\Str::plural('item', $cartItemCount).')' : '' }}">
                            <svg aria-hidden="true" class="h-[21px] w-[21px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3.5 4h2l2.2 10.1a2 2 0 0 0 2 1.6h7.6a2 2 0 0 0 1.9-1.4L21 8H6.1"/>
                                <circle cx="10" cy="19" r="1.2"/><circle cx="17.5" cy="19" r="1.2"/>
                            </svg>
                            @if ($cartItemCount > 0)
                                <span class="absolute -right-0.5 -top-0.5 inline-flex min-h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-bold leading-none text-white">{{ $cartItemCount > 99 ? '99+' : $cartItemCount }}</span>
                            @endif
                        </a>
                        <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-full text-slate-700 transition hover:bg-rose-50 lg:hidden" aria-controls="mobile-navigation" x-bind:aria-expanded="mobileOpen.toString()" x-bind:aria-label="mobileOpen ? 'Close menu' : 'Open menu'" x-on:click="mobileOpen = !mobileOpen">
                            <svg x-show="!mobileOpen" aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                            <svg x-cloak x-show="mobileOpen" aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="m6 6 12 12M18 6 6 18"/></svg>
                        </button>
                    </div>
                </nav>

                <div id="mobile-navigation" x-cloak x-show="mobileOpen" x-transition class="border-t border-rose-100 bg-white px-5 pb-5 pt-3 lg:hidden">
                    <div class="mx-auto max-w-7xl space-y-1">
                        <a href="{{ route('customer.home') }}" x-on:click="mobileOpen = false" @class(['block rounded-lg px-3 py-2.5 text-sm hover:bg-rose-50', 'font-semibold text-rose-500' => request()->routeIs('customer.home'), 'text-slate-700' => ! request()->routeIs('customer.home')])>Home</a>
                        <button type="button" @class(['flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-left text-sm hover:bg-rose-50', 'font-semibold text-rose-500' => request()->routeIs('customer.shop', 'customer.products.show'), 'text-slate-700' => ! request()->routeIs('customer.shop', 'customer.products.show')]) x-on:click="mobileShopOpen = !mobileShopOpen" x-bind:aria-expanded="mobileShopOpen.toString()">
                            Shop
                            <svg aria-hidden="true" class="h-4 w-4 transition" x-bind:class="mobileShopOpen ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="none"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                        <div x-cloak x-show="mobileShopOpen" x-transition class="space-y-4 rounded-xl bg-rose-50/60 px-4 py-4">
                            <div>
                                <p class="mb-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-rose-400">By occasion</p>
                                <div class="grid grid-cols-2 gap-2">
                                    @forelse ($occasions as $occasion)
                                        <a href="{{ route('customer.shop', ['occasion' => $occasion->slug]) }}" x-on:click="mobileOpen = false" class="text-sm text-slate-600 hover:text-rose-500">{{ $occasion->name }}</a>
                                    @empty
                                        <span class="text-xs text-slate-400">Coming soon</span>
                                    @endforelse
                                </div>
                            </div>
                            <div>
                                <p class="mb-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-rose-400">By flower category</p>
                                <div class="grid grid-cols-2 gap-2">
                                    @forelse ($categories as $category)
                                        <a href="{{ route('customer.shop', ['category' => $category->slug]) }}" x-on:click="mobileOpen = false" class="text-sm text-slate-600 hover:text-rose-500">{{ $category->name }}</a>
                                    @empty
                                        <span class="text-xs text-slate-400">Coming soon</span>
                                    @endforelse
                                </div>
                            </div>
                            <div>
                                <p class="mb-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-rose-400">By color</p>
                                <div class="flex flex-wrap gap-2">
                                    @forelse ($colors as $color => $colorLabel)
                                        <a href="{{ route('customer.shop', ['color' => $color]) }}" x-on:click="mobileOpen = false" class="rounded-full border border-rose-100 bg-white px-3 py-1 text-xs text-slate-600">{{ $colorLabel }}</a>
                                    @empty
                                        <span class="text-xs text-slate-400">Coming soon</span>
                                    @endforelse
                                </div>
                            </div>
                            <a href="{{ route('customer.shop') }}" x-on:click="mobileOpen = false" class="inline-flex text-sm font-semibold text-slate-800 hover:text-rose-500">All products &rarr;</a>
                        </div>
                        <a href="{{ route('customer.recommendations.create') }}" x-on:click="mobileOpen = false" @class(['block rounded-lg px-3 py-2.5 text-sm hover:bg-rose-50', 'font-semibold text-rose-500' => request()->routeIs('customer.recommendations.*'), 'text-slate-700' => ! request()->routeIs('customer.recommendations.*')])>Find Your Bouquet</a>
                        <a href="{{ route('customer.diy') }}" x-on:click="mobileOpen = false" @class(['block rounded-lg px-3 py-2.5 text-sm hover:bg-rose-50', 'font-semibold text-rose-500' => request()->routeIs('customer.diy'), 'text-slate-700' => ! request()->routeIs('customer.diy')])>DIY Bouquet</a>
                        <a href="{{ route('customer.track') }}" x-on:click="mobileOpen = false" @class(['block rounded-lg px-3 py-2.5 text-sm hover:bg-rose-50', 'font-semibold text-rose-500' => request()->routeIs('customer.track'), 'text-slate-700' => ! request()->routeIs('customer.track')])>Track Order</a>
                        <a href="{{ route('customer.about') }}" x-on:click="mobileOpen = false" @class(['block rounded-lg px-3 py-2.5 text-sm hover:bg-rose-50', 'font-semibold text-rose-500' => request()->routeIs('customer.about'), 'text-slate-700' => ! request()->routeIs('customer.about')])>About Us</a>
                    </div>
                </div>
            </header>

            <main class="flex-1">
                @yield('content')
            </main>

            <footer class="border-t border-rose-100 bg-[#fffdfc]">
                <div class="mx-auto grid max-w-7xl gap-10 px-5 py-12 sm:px-8 md:grid-cols-[1.4fr_1fr_1fr] lg:px-10 lg:py-14">
                    <div class="max-w-sm">
                        <a href="{{ route('customer.home') }}" class="inline-flex items-center gap-2.5">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-rose-50 text-rose-400">
                                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 32 32" fill="none"><path d="M16 17.5c-3.8-3.7-2.3-8.3 0-11 2.3 2.7 3.8 7.3 0 11Zm0 0c-5.3.2-7.5-3.6-8.1-7.2 4.1.3 7.9 2.6 8.1 7.2Zm0 0c5.3.2 7.5-3.6 8.1-7.2-4.1.3-7.9 2.6-8.1 7.2Z" fill="currentColor"/><circle cx="16" cy="17" r="2" fill="white"/></svg>
                            </span>
                            <span class="text-sm font-semibold tracking-[0.2em] text-slate-800">SIBLOOMY</span>
                        </a>
                        <p class="mt-4 text-sm leading-6 text-slate-500">Thoughtful flowers for the moments that matter.</p>
                    </div>
                    <div>
                        <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-800">Explore</h2>
                        <div class="mt-4 grid grid-cols-2 gap-x-5 gap-y-3 text-sm text-slate-500">
                            <a href="{{ route('customer.home') }}" class="transition hover:text-rose-500">Home</a>
                            <a href="{{ route('customer.shop') }}" class="transition hover:text-rose-500">Shop</a>
                            <a href="{{ route('customer.recommendations.create') }}" class="transition hover:text-rose-500">Find Your Bouquet</a>
                            <a href="{{ route('customer.diy') }}" class="transition hover:text-rose-500">DIY Bouquet</a>
                            <a href="{{ route('customer.about') }}" class="transition hover:text-rose-500">About Us</a>
                            <a href="{{ route('customer.track') }}" class="transition hover:text-rose-500">Track Order</a>
                            <a href="{{ route('customer.cart') }}" class="transition hover:text-rose-500">Cart</a>
                        </div>
                    </div>
                    <div>
                        <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-800">A note from SIBLOOMY</h2>
                        <p class="mt-4 max-w-xs text-sm leading-6 text-slate-500">A little more bloom, for every kind of moment.</p>
                    </div>
                </div>
                <div class="border-t border-rose-100/80">
                    <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-4 text-xs text-slate-400 sm:flex-row sm:items-center sm:justify-between sm:px-8 lg:px-10">
                        <p>&copy; {{ now()->year }} SIBLOOMY. All rights reserved.</p>
                        <p>Bloom Your Moments.</p>
                    </div>
                </div>
            </footer>
        </div>
        @include('components.image-lightbox-modal')
    </body>
</html>
