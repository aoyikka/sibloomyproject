<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'SIBLOOMY') }} | Admin Sign In</title>
        <style>[x-cloak] { display: none !important; }</style>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-rose-50 font-sans text-slate-700 antialiased">
        <main class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-12">
            <div aria-hidden="true" class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-pink-100/80 blur-3xl"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -bottom-28 -right-20 h-80 w-80 rounded-full bg-rose-100/80 blur-3xl"></div>

            <section class="relative w-full max-w-md rounded-3xl border border-rose-100 bg-white/95 p-8 shadow-xl shadow-rose-200/40 sm:p-10">
                <header class="mb-8 text-center">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-rose-50 text-rose-400">
                        <svg aria-hidden="true" class="h-10 w-10" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M24 25C19 20 21 13 24 9C27 13 29 20 24 25Z" fill="currentColor" />
                            <path d="M24 25C17 25 13 19 12 14C18 14 24 18 24 25Z" fill="currentColor" opacity=".72" />
                            <path d="M24 25C31 25 35 19 36 14C30 14 24 18 24 25Z" fill="currentColor" opacity=".72" />
                            <path d="M24 25C20 31 13 31 8 29C11 24 17 21 24 25Z" fill="currentColor" opacity=".55" />
                            <path d="M24 25C28 31 35 31 40 29C37 24 31 21 24 25Z" fill="currentColor" opacity=".55" />
                            <circle cx="24" cy="24" r="3" fill="white" />
                            <path d="M24 28V40M24 34C20 30 16 31 14 32C17 36 20 37 24 36M24 37C28 33 32 34 34 35C31 39 28 40 24 39" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                        </svg>
                    </div>
                    <p class="text-sm font-semibold uppercase tracking-[0.28em] text-rose-400">SIBLOOMY</p>
                    <h1 class="mt-3 text-2xl font-semibold text-slate-800">Welcome back</h1>
                    <p class="mt-2 text-sm text-slate-500">Sign in to your admin account</p>
                </header>

                <x-auth-session-status class="mb-5 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700" :status="session('status')" />

                <form method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium text-slate-700">{{ __('Email address') }}</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                            class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-3 text-slate-800 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                        <x-input-error :messages="$errors->get('email')" class="mt-2 text-sm" />
                    </div>

                    <div>
                        <label for="password" class="mb-2 block text-sm font-medium text-slate-700">{{ __('Password') }}</label>
                        <div x-data="{ visible: false }" class="relative">
                            <input id="password" name="password" type="password" required autocomplete="current-password"
                                x-bind:type="visible ? 'text' : 'password'"
                                class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-3 pr-12 text-slate-800 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                            <button type="button" x-on:click="visible = !visible"
                                x-bind:aria-label="visible ? '{{ __('Hide password') }}' : '{{ __('Show password') }}'"
                                x-bind:aria-pressed="visible.toString()"
                                aria-controls="password"
                                class="absolute inset-y-0 right-0 inline-flex items-center rounded-r-xl px-4 text-rose-400 hover:text-rose-600 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-rose-300"
                                title="{{ __('Toggle password visibility') }}">
                                <svg x-show="!visible" aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg x-show="visible" x-cloak aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8" />
                                    <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.5 10.5 0 0 0 4-.8" />
                                </svg>
                            </button>
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-2 text-sm" />
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <label for="remember" class="inline-flex items-center gap-2 text-sm text-slate-500">
                            <input id="remember" name="remember" type="checkbox" class="rounded border-rose-200 text-rose-500 focus:ring-rose-300">
                            {{ __('Remember me') }}
                        </label>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="rounded text-sm font-medium text-rose-500 hover:text-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-300 focus:ring-offset-2">
                                {{ __('Forgot password?') }}
                            </a>
                        @endif
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-rose-400 px-4 py-3 font-semibold text-white shadow-md shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                        {{ __('Sign in') }}
                    </button>
                </form>

                <p class="mt-7 text-center text-xs text-slate-400">A little more bloom, every day.</p>
            </section>
        </main>
    </body>
</html>
