@extends('layouts.admin')

@section('title', $product->name)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.products.index') }}" class="text-sm font-medium text-rose-500 hover:text-rose-700">← Products</a>
            <p class="mt-2 text-sm text-slate-500">Ready-made bouquet product details and recipe.</p>
        </div>
        <a href="{{ route('admin.products.edit', $product) }}" class="inline-flex justify-center rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-500">Edit product</a>
    </div>

    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif

    <div class="grid gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(18rem,1fr)]">
        <article class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
            @if ($product->image)
                <x-image-lightbox-trigger :src="asset('storage/'.$product->image)" :alt="$product->name" class="block w-full focus:outline-none focus:ring-4 focus:ring-inset focus:ring-rose-200">
                    <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" class="h-64 w-full object-cover sm:h-80">
                </x-image-lightbox-trigger>
            @else
                <div class="flex h-56 items-center justify-center bg-gradient-to-br from-rose-50 to-white text-rose-300">
                    <svg aria-hidden="true" class="h-20 w-20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 12c-4-1-5-4-4-8 3 1 5 4 4 8ZM12 12c1-4 4-5 8-4-1 3-4 5-8 4ZM12 12v9M7 21h10" />
                    </svg>
                </div>
            @endif
            <div class="p-6 sm:p-7">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h2 class="text-2xl font-semibold text-slate-800">{{ $product->name }}</h2>
                    @if ($product->is_active)
                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Active</span>
                    @else
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Inactive</span>
                    @endif
                </div>
                <p class="mt-4 text-3xl font-semibold text-rose-500">{{ number_format((float) $product->price, 2) }}</p>
                <div class="mt-5 flex flex-wrap gap-2">
                    @if ($product->primary_color)
                        <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-medium text-rose-700">Primary: {{ \App\Models\Product::COLORS[$product->primary_color] ?? $product->primary_color }}</span>
                    @endif
                    @foreach ($product->secondary_colors ?? [] as $color)
                        <span class="rounded-full bg-pink-50 px-3 py-1 text-xs font-medium text-pink-700">Secondary: {{ \App\Models\Product::COLORS[$color] ?? $color }}</span>
                    @endforeach
                </div>
                @if ($product->occasions->isNotEmpty())
                    <div class="mt-5 border-t border-rose-50 pt-5">
                        <h3 class="text-sm font-medium text-slate-700">Occasions</h3>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($product->occasions as $occasion)
                                <span class="rounded-full bg-violet-50 px-3 py-1 text-xs font-medium text-violet-700">{{ $occasion->name }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
                @if ($product->description)
                    <div class="mt-6 border-t border-rose-50 pt-5">
                        <h3 class="text-sm font-medium text-slate-700">Description</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-500">{{ $product->description }}</p>
                    </div>
                @endif
            </div>
        </article>

        <section class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
            <div class="border-b border-rose-50 px-5 py-5">
                <h2 class="font-semibold text-slate-800">Bouquet composition</h2>
                <p class="mt-1 text-sm text-slate-500">Materials required for one bouquet.</p>
            </div>
            @if ($product->ingredients->isEmpty())
                <div class="px-5 py-10 text-center text-sm text-slate-400">No flower ingredients are configured.</div>
            @else
                <ul class="divide-y divide-rose-50">
                    @foreach ($product->ingredients as $ingredient)
                        <li class="flex items-center justify-between gap-3 px-5 py-4">
                            <span class="font-medium text-slate-700">{{ $ingredient->flower->name }}</span>
                            <span class="whitespace-nowrap rounded-full bg-rose-50 px-3 py-1 text-sm font-semibold text-rose-600">{{ number_format($ingredient->stems_required) }} stems</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="border-t border-rose-50 px-5 py-4 text-xs text-slate-400">Editing this recipe does not adjust flower stock.</div>
        </section>
    </div>
@endsection
