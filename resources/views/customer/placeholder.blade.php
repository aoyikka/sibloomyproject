@extends('layouts.customer')

@section('title', $title)

@section('content')
    <section class="relative isolate flex min-h-[58vh] items-center overflow-hidden bg-[#fbf8f6]">
        <div aria-hidden="true" class="absolute -left-20 top-0 -z-10 h-72 w-72 rounded-full bg-rose-100/70 blur-3xl"></div>
        <div aria-hidden="true" class="absolute -bottom-20 right-0 -z-10 h-80 w-80 rounded-full bg-amber-100/50 blur-3xl"></div>
        <div class="mx-auto w-full max-w-4xl px-5 py-20 text-center sm:px-8">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full border border-rose-200 bg-white text-rose-400 shadow-sm">
                <svg aria-hidden="true" class="h-8 w-8" viewBox="0 0 40 40" fill="none"><path d="M20 22c-4.5-4.4-2.8-9.8 0-13 2.8 3.2 4.5 8.6 0 13Zm0 0c-6.2.2-8.8-4.2-9.5-8.5 4.8.4 9.2 3.1 9.5 8.5Zm0 0c6.2.2 8.8-4.2 9.5-8.5-4.8.4-9.2 3.1-9.5 8.5Z" fill="currentColor"/><circle cx="20" cy="21.5" r="2.4" fill="white"/></svg>
            </span>
            <p class="mt-6 text-[11px] font-semibold uppercase tracking-[0.2em] text-rose-500">{{ $eyebrow }}</p>
            <h1 class="mt-3 font-display text-5xl font-medium leading-tight text-slate-800 sm:text-6xl">{{ $title }}</h1>
            <p class="mx-auto mt-5 max-w-xl text-base leading-7 text-slate-600">{{ $message }}</p>
            <a href="{{ route($actionRoute) }}" class="mt-8 inline-flex items-center gap-2 rounded-full bg-rose-400 px-7 py-3.5 text-sm font-semibold text-white shadow-lg shadow-rose-200/50 transition hover:-translate-y-0.5 hover:bg-rose-500">
                {{ $actionLabel }} <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </section>
@endsection
