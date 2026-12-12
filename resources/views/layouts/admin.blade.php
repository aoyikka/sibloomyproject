<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Admin') | SIBLOOMY</title>
        <style>[x-cloak] { display: none !important; }</style>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-rose-50/40 font-sans text-slate-700 antialiased">
        <div x-data="{ sidebarOpen: false, desktopCollapsed: false }" class="min-h-screen">
            <div x-cloak x-show="sidebarOpen" x-transition.opacity
                x-on:click="sidebarOpen = false"
                class="fixed inset-0 z-40 bg-slate-900/30 lg:hidden"
                aria-hidden="true"></div>

            <aside id="admin-sidebar"
                x-bind:class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full', desktopCollapsed ? 'lg:w-20' : 'lg:w-72']"
                class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-rose-100 bg-white transition-[width,transform] duration-300 ease-in-out lg:translate-x-0">
                <div x-bind:class="desktopCollapsed ? 'lg:!justify-center lg:!px-0' : ''"
                    class="flex h-20 items-center justify-between border-b border-rose-50 px-6">
                    <a href="{{ route('dashboard') }}"
                        x-bind:class="desktopCollapsed ? 'lg:justify-center' : 'lg:justify-start'"
                        class="flex items-center gap-3"
                        x-on:click="sidebarOpen = false"
                        aria-label="SIBLOOMY Admin dashboard">
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-rose-50 text-rose-400">
                            <svg aria-hidden="true" class="h-7 w-7" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M24 25C19 20 21 13 24 9C27 13 29 20 24 25Z" fill="currentColor" />
                                <path d="M24 25C17 25 13 19 12 14C18 14 24 18 24 25ZM24 25C31 25 35 19 36 14C30 14 24 18 24 25Z" fill="currentColor" opacity=".72" />
                                <path d="M24 25C20 31 13 31 8 29C11 24 17 21 24 25ZM24 25C28 31 35 31 40 29C37 24 31 21 24 25Z" fill="currentColor" opacity=".55" />
                                <circle cx="24" cy="24" r="3" fill="white" />
                            </svg>
                        </span>
                        <span x-bind:class="desktopCollapsed ? 'lg:hidden' : ''">
                            <span class="block text-sm font-bold tracking-[0.2em] text-slate-800">SIBLOOMY</span>
                            <span class="mt-0.5 block text-xs text-rose-400">Admin panel</span>
                        </span>
                    </a>
                    <button type="button" x-on:click="sidebarOpen = false"
                        class="rounded-lg p-2 text-slate-400 hover:bg-rose-50 hover:text-rose-600 focus:outline-none focus:ring-2 focus:ring-rose-300 lg:hidden"
                        aria-label="Close navigation">
                        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>

                <nav aria-label="Admin navigation" class="flex-1 space-y-1 overflow-y-auto px-4 py-6">
                    <p x-bind:class="desktopCollapsed ? 'lg:hidden' : ''" class="mb-3 px-3 text-xs font-semibold uppercase tracking-[0.16em] text-slate-400">Workspace</p>
                    @php
                        $adminNavigation = [
                            ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'M3 3h8v8H3zM13 3h8v5h-8zM13 10h8v11h-8zM3 13h8v8H3z'],
                            ['label' => 'Products', 'route' => 'admin.products.index', 'active' => 'admin.products.*', 'icon' => 'M4 7.5 12 3l8 4.5v9L12 21l-8-4.5zM4 7.5l8 4.5 8-4.5M12 12v9'],
                            ['label' => 'Occasions', 'route' => 'admin.occasions.index', 'active' => 'admin.occasions.*', 'icon' => 'M12 3v18M5 8l7-5 7 5M5 16l7 5 7-5M4 12h16'],
                            ['label' => 'Flower Inventory', 'route' => 'admin.flowers.index', 'active' => 'admin.flowers.*', 'icon' => 'M12 12c-5-1-6-5-5-9 4 1 6 4 5 9ZM12 12c1-5 5-6 9-5-1 4-4 6-9 5ZM12 12c5 1 6 5 5 9-4-1-6-4-5-9ZM12 12c-1 5-5 6-9 5 1-4 4-6 9-5ZM12 12v9'],
                            ['label' => 'Categories', 'route' => 'admin.categories.index', 'active' => 'admin.categories.*', 'icon' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z'],
                            ['label' => 'Orders', 'route' => 'admin.orders.index', 'active' => 'admin.orders.*', 'icon' => 'M6 3h12l2 3v15H4V6zM8 10h8M8 14h8M8 18h5'],
                            ['label' => 'Sales Report', 'route' => 'admin.reports.sales', 'active' => 'admin.reports.*', 'icon' => 'M4 19V5m0 14h16M8 15v-4m4 4V7m4 8V9m4 6V4'],
                            ['label' => 'Payments', 'route' => 'admin.payments.index', 'active' => 'admin.payments.*', 'icon' => 'M3 6h18v13H3zM3 10h18M7 15h4'],
                            ['label' => 'Bouquet Capacity', 'route' => 'admin.bouquet-capacity.index', 'active' => 'admin.bouquet-capacity.*', 'icon' => 'M4 5h16v15H4zM8 3v4M16 3v4M4 9h16M8 13h3M8 16h6'],
                            ['label' => 'DIY Additional Pricing', 'route' => 'admin.diy-additional-pricing.index', 'active' => 'admin.diy-additional-pricing.*', 'icon' => 'M12 3v18M5 8h14M7 16h10'],
                            ['label' => 'Inventory Adjustments', 'route' => 'admin.inventory-adjustments.index', 'active' => 'admin.inventory-adjustments.*', 'icon' => 'M12 3v18M5 8l7-5 7 5M5 16l7 5 7-5'],
                        ];
                    @endphp

                    @foreach ($adminNavigation as $item)
                        @if ($item['route'])
                            <a href="{{ route($item['route']) }}"
                                x-on:click="sidebarOpen = false"
                                x-bind:class="desktopCollapsed ? 'lg:!justify-center lg:!gap-0 lg:!px-0' : ''"
                                aria-label="{{ $item['label'] }}"
                                title="{{ $item['label'] }}"
                                @class([
                                    'group flex items-center justify-start gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                                    'bg-rose-50 text-rose-600' => request()->routeIs($item['active'] ?? $item['route']),
                                    'text-slate-600 hover:bg-rose-50 hover:text-rose-600' => ! request()->routeIs($item['active'] ?? $item['route']),
                                ])>
                                <svg aria-hidden="true" class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="{{ $item['icon'] }}" />
                                </svg>
                                <span x-bind:class="desktopCollapsed ? 'lg:hidden' : ''">{{ $item['label'] }}</span>
                            </a>
                        @else
                            <span aria-disabled="true"
                                aria-label="{{ $item['label'] }} (coming soon)"
                                title="{{ $item['label'] }} — Coming soon"
                                x-bind:class="desktopCollapsed ? 'lg:!justify-center lg:!gap-0 lg:!px-0' : ''"
                                class="flex cursor-not-allowed items-center justify-start gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-400">
                                <svg aria-hidden="true" class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="{{ $item['icon'] }}" />
                                </svg>
                                <span x-bind:class="desktopCollapsed ? 'lg:hidden' : ''" class="flex-1">{{ $item['label'] }}</span>
                                <span x-bind:class="desktopCollapsed ? 'lg:hidden' : ''" class="text-[10px] font-medium uppercase tracking-wide text-rose-300">Soon</span>
                            </span>
                        @endif
                    @endforeach
                </nav>

                <div x-bind:class="desktopCollapsed ? 'lg:hidden' : ''" class="border-t border-rose-50 p-4">
                    <div class="rounded-2xl bg-rose-50/80 p-4">
                        <p class="text-xs font-medium text-rose-500">A little more bloom, every day.</p>
                        <p class="mt-1 text-xs text-slate-500">SIBLOOMY management</p>
                    </div>
                </div>
            </aside>

            <div x-bind:class="desktopCollapsed ? 'lg:!pl-20' : ''"
                class="min-h-screen transition-[padding] duration-300 ease-in-out lg:pl-72">
                <header class="sticky top-0 z-30 border-b border-rose-100 bg-white/95 backdrop-blur">
                    <div class="flex min-h-20 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                        <div class="flex min-w-0 items-center gap-3">
                            <button type="button" x-on:click="desktopCollapsed = !desktopCollapsed"
                                x-bind:aria-expanded="(!desktopCollapsed).toString()"
                                aria-controls="admin-sidebar"
                                x-bind:aria-label="desktopCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                                x-bind:title="desktopCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                                class="hidden rounded-xl border border-rose-100 p-2.5 text-rose-500 hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300 lg:inline-flex"
                                >
                                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                    <path d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                            </button>
                            <button type="button" x-on:click="sidebarOpen = true"
                                class="rounded-xl border border-rose-100 p-2.5 text-rose-500 hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300 lg:hidden"
                                aria-controls="admin-sidebar"
                                x-bind:aria-expanded="sidebarOpen.toString()"
                                x-bind:aria-label="sidebarOpen ? 'Close navigation' : 'Open navigation'">
                                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                    <path d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                            </button>
                            <div class="min-w-0">
                                <p class="text-xs font-medium uppercase tracking-[0.14em] text-rose-400">SIBLOOMY</p>
                                <h1 class="truncate text-lg font-semibold text-slate-800 sm:text-xl">@yield('title', 'Admin')</h1>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-3 sm:gap-5">
                            <div class="max-w-[88px] text-right sm:max-w-none">
                                <p class="truncate text-xs font-semibold text-slate-700 sm:text-sm">{{ auth()->user()->name }}</p>
                                <p class="hidden text-xs text-slate-400 sm:block">{{ auth()->user()->email }}</p>
                            </div>
                            <span aria-label="Signed in as {{ auth()->user()->name }}"
                                title="{{ auth()->user()->name }} ({{ auth()->user()->email }})"
                                class="hidden h-10 w-10 items-center justify-center rounded-full bg-rose-100 text-sm font-semibold text-rose-600 sm:flex">
                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}
                            </span>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                    class="rounded-xl border border-rose-100 px-3 py-2 text-sm font-medium text-rose-600 transition hover:border-rose-200 hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300 sm:px-4">
                                    <span class="hidden sm:inline">{{ __('Log out') }}</span>
                                    <span class="sm:hidden">{{ __('Exit') }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </header>

                <main class="px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
                    @yield('content')
                </main>
            </div>
        </div>
        @include('components.image-lightbox-modal')
    </body>
</html>
