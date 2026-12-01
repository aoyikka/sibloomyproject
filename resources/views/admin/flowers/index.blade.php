@extends('layouts.admin')

@section('title', 'Flower Inventory')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm text-slate-500">Track flower varieties and manage stem quantities.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.inventory-adjustments.index') }}"
                class="inline-flex items-center justify-center rounded-xl border border-rose-100 bg-white px-4 py-2.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300">
                Adjustment history
            </a>
            <a href="{{ route('admin.flowers.create') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Add Flower
            </a>
        </div>
    </div>

    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            {{ session('error') }}
        </div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
        <form method="GET" action="{{ route('admin.flowers.index') }}" class="grid gap-3 border-b border-rose-50 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-4">
            <div class="xl:col-span-2">
                <label for="flower-search" class="sr-only">Search flower name</label>
                <input id="flower-search" name="search" type="search" value="{{ $filters['search'] }}"
                    placeholder="Search flower name..."
                    class="block w-full rounded-xl border border-rose-100 px-4 py-2.5 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
            </div>
            <div>
                <label for="category-filter" class="sr-only">Filter by category</label>
                <select id="category-filter" name="category_id"
                    class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-2.5 text-sm text-slate-600 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $filters['category_id'] === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="stock-filter" class="sr-only">Filter by stock status</label>
                <select id="stock-filter" name="stock_status"
                    class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-2.5 text-sm text-slate-600 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                    <option value="">All stock levels</option>
                    <option value="low_stock" @selected($filters['stock_status'] === 'low_stock')>Low stock (1–{{ $lowStockThreshold }})</option>
                    <option value="available" @selected($filters['stock_status'] === 'available')>Available (above {{ $lowStockThreshold }})</option>
                    <option value="out_of_stock" @selected($filters['stock_status'] === 'out_of_stock')>Out of stock</option>
                </select>
            </div>
            <div class="flex gap-2 sm:col-span-2 xl:col-span-4">
                <button type="submit"
                    class="rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                    Apply filters
                </button>
                @if ($filters['search'] !== '' || $filters['category_id'] !== '' || $filters['stock_status'] !== '')
                    <a href="{{ route('admin.flowers.index') }}"
                        class="inline-flex items-center rounded-xl px-3 py-2.5 text-sm font-medium text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                        Clear filters
                    </a>
                @endif
            </div>
        </form>

        @if ($flowers->isEmpty())
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-400">
                    <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 12c-5-1-6-5-5-9 4 1 6 4 5 9ZM12 12c1-5 5-6 9-5-1 4-4 6-9 5ZM12 12v9" />
                    </svg>
                </span>
                <p class="mt-4 text-sm font-medium text-slate-700">
                    {{ $filters['search'] !== '' || $filters['category_id'] !== '' || $filters['stock_status'] !== '' ? 'No flowers match these filters' : 'No flowers yet' }}
                </p>
                <p class="mt-1 text-sm text-slate-400">
                    {{ $filters['search'] !== '' || $filters['category_id'] !== '' || $filters['stock_status'] !== '' ? 'Try adjusting your search or filters.' : 'Add a flower to begin tracking inventory.' }}
                </p>
                @if ($filters['search'] === '' && $filters['category_id'] === '' && $filters['stock_status'] === '')
                    <a href="{{ route('admin.flowers.create') }}"
                        class="mt-5 inline-flex rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                        Add your first flower
                    </a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1050px] text-left text-sm">
                    <thead class="bg-rose-50/50 text-xs uppercase tracking-wide text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Flower</th>
                            <th scope="col" class="px-5 py-3 font-medium">Category</th>
                            <th scope="col" class="px-5 py-3 font-medium">Price / stem</th>
                            <th scope="col" class="px-5 py-3 font-medium">Current stock</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-50">
                        @foreach ($flowers as $flower)
                            @php
                                $stockClasses = match (true) {
                                    $flower->stock === 0 => 'bg-rose-50 text-rose-700',
                                    $flower->stock <= $lowStockThreshold => 'bg-amber-50 text-amber-700',
                                    default => 'bg-emerald-50 text-emerald-700',
                                };
                                $stockLabel = match (true) {
                                    $flower->stock === 0 => 'Out of stock',
                                    $flower->stock <= $lowStockThreshold => 'Low stock',
                                    default => 'Available',
                                };
                                $hasDependents = $flower->product_ingredients_count > 0
                                    || $flower->order_item_components_count > 0
                                    || $flower->inventory_adjustments_count > 0;
                            @endphp
                            <tr class="align-top transition hover:bg-rose-50/30">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $flower->image ? asset('storage/'.$flower->image) : asset('images/customer/flower-placeholder.svg') }}" alt="" class="h-12 w-12 shrink-0 rounded-xl border border-rose-100 object-cover">
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.flowers.show', $flower) }}" class="font-semibold text-slate-700 hover:text-rose-600">
                                                {{ $flower->name }}
                                            </a>
                                            @if ($flower->description)
                                                <p class="mt-1 max-w-xs truncate text-xs text-slate-400">{{ $flower->description }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $flower->category->name }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ number_format((float) $flower->price_per_stem, 2) }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="font-semibold text-slate-700">{{ number_format($flower->stock) }}</span>
                                    <span class="text-xs text-slate-400">stems</span>
                                    <span class="ml-1 inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium {{ $stockClasses }}">{{ $stockLabel }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    @if ($flower->is_active)
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Active</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.flowers.show', $flower) }}"
                                            class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100">View</a>
                                        <a href="{{ route('admin.flowers.edit', $flower) }}"
                                            class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50">Edit</a>
                                        <a href="{{ route('admin.flowers.adjust-stock', $flower) }}"
                                            class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-violet-600 hover:bg-violet-50">Adjust Stock</a>
                                        <form method="POST" action="{{ route('admin.flowers.toggle-active', $flower) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="rounded-lg px-2.5 py-1.5 text-xs font-medium {{ $flower->is_active ? 'text-amber-700 hover:bg-amber-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                                {{ $flower->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                        @if ($hasDependents)
                                            <button type="button" disabled title="Referenced by products, orders, or adjustment history"
                                                class="cursor-not-allowed rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-300">
                                                Delete
                                            </button>
                                        @else
                                            <form method="POST" action="{{ route('admin.flowers.destroy', $flower) }}"
                                                onsubmit="return confirm('Delete this flower? This action cannot be undone.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-500 hover:bg-rose-50">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($flowers->hasPages())
                <div class="flex flex-col gap-3 border-t border-rose-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="text-sm text-slate-500">Showing {{ $flowers->firstItem() }}–{{ $flowers->lastItem() }} of {{ number_format($flowers->total()) }} flowers</p>
                    <div class="flex items-center gap-1">
                        @if ($flowers->onFirstPage())
                            <span aria-disabled="true" class="rounded-lg px-3 py-2 text-sm text-slate-300">Previous</span>
                        @else
                            <a href="{{ $flowers->previousPageUrl() }}" rel="prev" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">Previous</a>
                        @endif
                        @foreach ($flowers->getUrlRange(max(1, $flowers->currentPage() - 1), min($flowers->lastPage(), $flowers->currentPage() + 1)) as $page => $url)
                            @if ($page === $flowers->currentPage())
                                <span aria-current="page" class="rounded-lg bg-rose-400 px-3 py-2 text-sm font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">{{ $page }}</a>
                            @endif
                        @endforeach
                        @if ($flowers->hasMorePages())
                            <a href="{{ $flowers->nextPageUrl() }}" rel="next" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">Next</a>
                        @else
                            <span aria-disabled="true" class="rounded-lg px-3 py-2 text-sm text-slate-300">Next</span>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    </section>
@endsection
