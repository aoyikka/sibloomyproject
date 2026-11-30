@extends('layouts.admin')

@section('title', 'Products')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <p class="text-sm text-slate-500">Manage ready-made bouquets and their flower compositions.</p>
        <a href="{{ route('admin.products.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M12 5v14M5 12h14" />
            </svg>
            Add Product
        </a>
    </div>

    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
        <form method="GET" action="{{ route('admin.products.index') }}" class="grid gap-3 border-b border-rose-50 p-5 sm:grid-cols-[1fr_12rem_auto] sm:items-end sm:p-6">
            <div>
                <label for="product-search" class="mb-1.5 block text-xs font-medium text-slate-500">Search products</label>
                <input id="product-search" name="search" type="search" value="{{ $filters['search'] }}"
                    placeholder="Search product name..."
                    class="block w-full rounded-xl border border-rose-100 px-4 py-2.5 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
            </div>
            <div>
                <label for="product-status" class="mb-1.5 block text-xs font-medium text-slate-500">Availability</label>
                <select id="product-status" name="status"
                    class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-2.5 text-sm text-slate-600 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                    <option value="">All products</option>
                    <option value="active" @selected($filters['status'] === 'active')>Active</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">Apply</button>
                @if ($filters['search'] !== '' || $filters['status'] !== '')
                    <a href="{{ route('admin.products.index') }}" class="inline-flex items-center rounded-xl px-3 py-2.5 text-sm font-medium text-slate-500 hover:bg-rose-50 hover:text-rose-600">Clear</a>
                @endif
            </div>
        </form>

        @if ($products->isEmpty())
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-400">
                    <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5zM4 7.5l8 4.5 8-4.5M12 12v9" />
                    </svg>
                </span>
                <p class="mt-4 text-sm font-medium text-slate-700">{{ $filters['search'] !== '' || $filters['status'] !== '' ? 'No products match these filters' : 'No products yet' }}</p>
                <p class="mt-1 text-sm text-slate-400">{{ $filters['search'] !== '' || $filters['status'] !== '' ? 'Try adjusting your search or filters.' : 'Add a ready-made bouquet product to get started.' }}</p>
                @if ($filters['search'] === '' && $filters['status'] === '')
                    <a href="{{ route('admin.products.create') }}" class="mt-5 inline-flex rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-500">Add your first product</a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] text-left text-sm">
                    <thead class="bg-rose-50/50 text-xs uppercase tracking-wide text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Product</th>
                            <th scope="col" class="px-5 py-3 font-medium">Selling price</th>
                            <th scope="col" class="px-5 py-3 font-medium">Flower varieties</th>
                            <th scope="col" class="px-5 py-3 font-medium">Colors & occasions</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-50">
                        @foreach ($products as $product)
                            <tr class="align-middle transition hover:bg-rose-50/30">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        @if ($product->image)
                                            <x-image-lightbox-trigger :src="asset('storage/'.$product->image)" :alt="$product->name" class="shrink-0 rounded-xl focus:outline-none focus:ring-4 focus:ring-rose-200">
                                                <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" class="h-14 w-14 rounded-xl border border-rose-100 object-cover">
                                            </x-image-lightbox-trigger>
                                        @else
                                            <span class="flex h-14 w-14 items-center justify-center rounded-xl bg-rose-50 text-rose-300">
                                                <svg aria-hidden="true" class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M12 12c-4-1-5-4-4-8 3 1 5 4 4 8ZM12 12c1-4 4-5 8-4-1 3-4 5-8 4ZM12 12v9M7 21h10" />
                                                </svg>
                                            </span>
                                        @endif
                                        <div>
                                            <a href="{{ route('admin.products.show', $product) }}" class="font-semibold text-slate-700 hover:text-rose-600">{{ $product->name }}</a>
                                            @if ($product->description)
                                                <p class="mt-1 max-w-xs truncate text-xs text-slate-400">{{ $product->description }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-700">{{ number_format((float) $product->price, 2) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ number_format($product->ingredients_count) }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap gap-1">
                                        @if ($product->primary_color)
                                            <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-medium capitalize text-rose-600">{{ \App\Models\Product::COLORS[$product->primary_color] ?? $product->primary_color }} (primary)</span>
                                        @endif
                                        @foreach ($product->occasions as $occasion)
                                            <span class="rounded-full bg-violet-50 px-2 py-0.5 text-[11px] font-medium text-violet-700">{{ $occasion->name }}</span>
                                        @endforeach
                                        @if (! $product->primary_color && $product->occasions->isEmpty())
                                            <span class="text-xs text-slate-400">Not set</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    @if ($product->is_active)
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Active</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center justify-end gap-1">
                                        <a href="{{ route('admin.products.show', $product) }}" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100">View</a>
                                        <a href="{{ route('admin.products.edit', $product) }}" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50">Edit</a>
                                        <form method="POST" action="{{ route('admin.products.toggle-active', $product) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-medium {{ $product->is_active ? 'text-amber-700 hover:bg-amber-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                                {{ $product->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                        @if ($product->order_items_count > 0)
                                            <button type="button" disabled title="Referenced by an order" class="cursor-not-allowed rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-300">Delete</button>
                                        @else
                                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Delete this product and its composition?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-500 hover:bg-rose-50">Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="flex flex-col gap-3 border-t border-rose-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="text-sm text-slate-500">Showing {{ $products->firstItem() }}–{{ $products->lastItem() }} of {{ number_format($products->total()) }} products</p>
                    <div class="flex items-center gap-1">
                        @if ($products->onFirstPage())
                            <span aria-disabled="true" class="rounded-lg px-3 py-2 text-sm text-slate-300">Previous</span>
                        @else
                            <a href="{{ $products->previousPageUrl() }}" rel="prev" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">Previous</a>
                        @endif
                        @foreach ($products->getUrlRange(max(1, $products->currentPage() - 1), min($products->lastPage(), $products->currentPage() + 1)) as $page => $url)
                            @if ($page === $products->currentPage())
                                <span aria-current="page" class="rounded-lg bg-rose-400 px-3 py-2 text-sm font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">{{ $page }}</a>
                            @endif
                        @endforeach
                        @if ($products->hasMorePages())
                            <a href="{{ $products->nextPageUrl() }}" rel="next" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">Next</a>
                        @else
                            <span aria-disabled="true" class="rounded-lg px-3 py-2 text-sm text-slate-300">Next</span>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    </section>
@endsection
