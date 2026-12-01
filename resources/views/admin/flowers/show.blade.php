@extends('layouts.admin')

@section('title', $flower->name)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.flowers.index') }}" class="text-sm font-medium text-rose-500 hover:text-rose-700">← Flower inventory</a>
            <p class="mt-2 text-sm text-slate-500">Flower details and recent stock activity.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.flowers.adjust-stock', $flower) }}"
                class="rounded-xl border border-rose-100 bg-white px-4 py-2.5 text-sm font-medium text-rose-600 hover:bg-rose-50">Adjust stock</a>
            <a href="{{ route('admin.flowers.edit', $flower) }}"
                class="rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-500">Edit flower</a>
        </div>
    </div>

    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    <section class="grid gap-5 lg:grid-cols-3">
        <article class="rounded-2xl border border-rose-100 bg-white p-6 shadow-sm shadow-rose-100/50 lg:col-span-1">
            <img src="{{ $flower->image ? asset('storage/'.$flower->image) : asset('images/customer/flower-placeholder.svg') }}"
                alt="{{ $flower->name }}" class="mb-5 aspect-square w-full rounded-2xl border border-rose-100 bg-rose-50 object-contain">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-slate-500">{{ $flower->category->name }}</p>
                    <h2 class="mt-1 text-xl font-semibold text-slate-800">{{ $flower->name }}</h2>
                </div>
                @if ($flower->is_active)
                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Active</span>
                @else
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Inactive</span>
                @endif
            </div>
            <p class="mt-5 text-3xl font-semibold text-slate-800">{{ number_format($flower->stock) }} <span class="text-base font-normal text-slate-400">stems</span></p>
            @if ($flower->stock === 0)
                <p class="mt-2 text-sm font-medium text-rose-600">Out of stock</p>
            @elseif ($flower->stock <= $lowStockThreshold)
                <p class="mt-2 text-sm font-medium text-amber-600">Low stock ({{ $lowStockThreshold }} stems or fewer)</p>
            @else
                <p class="mt-2 text-sm font-medium text-emerald-600">Available</p>
            @endif
            <dl class="mt-6 space-y-3 border-t border-rose-50 pt-5 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Price per stem</dt>
                    <dd class="font-medium text-slate-700">{{ number_format((float) $flower->price_per_stem, 2) }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Created</dt>
                    <dd class="font-medium text-slate-700">{{ $flower->created_at->format('M j, Y') }}</dd>
                </div>
            </dl>
            @if ($flower->description)
                <div class="mt-5 border-t border-rose-50 pt-5">
                    <h3 class="text-sm font-medium text-slate-700">Description</h3>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-500">{{ $flower->description }}</p>
                </div>
            @endif
        </article>

        <section aria-labelledby="flower-adjustments-heading" class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50 lg:col-span-2">
            <div class="border-b border-rose-50 px-5 py-5 sm:px-6">
                <h2 id="flower-adjustments-heading" class="font-semibold text-slate-800">Recent stock adjustments</h2>
                <p class="mt-1 text-sm text-slate-500">The latest inventory changes for this flower.</p>
            </div>
            @if ($flower->inventoryAdjustments->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-medium text-slate-700">No adjustments recorded</p>
                    <p class="mt-1 text-sm text-slate-400">New stock changes will appear here.</p>
                </div>
            @else
                <div class="divide-y divide-rose-50">
                    @foreach ($flower->inventoryAdjustments as $adjustment)
                        <div class="flex flex-wrap items-start justify-between gap-3 px-5 py-4 sm:px-6">
                            <div>
                                @if ($adjustment->adjustment_type === \App\Models\InventoryAdjustment::TYPE_ADDITION)
                                    <span class="font-semibold text-emerald-600">+{{ number_format($adjustment->quantity) }} stems</span>
                                @else
                                    <span class="font-semibold text-rose-600">−{{ number_format($adjustment->quantity) }} stems</span>
                                @endif
                                <p class="mt-1 text-sm text-slate-600">{{ $adjustment->reason }}</p>
                                @if ($adjustment->notes)
                                    <p class="mt-1 text-sm text-slate-400">{{ $adjustment->notes }}</p>
                                @endif
                            </div>
                            <time class="text-xs text-slate-400" datetime="{{ $adjustment->created_at->toIso8601String() }}">
                                {{ $adjustment->created_at->format('M j, Y · g:i A') }}
                            </time>
                        </div>
                    @endforeach
                </div>
                <div class="border-t border-rose-50 px-5 py-4 sm:px-6">
                    <a href="{{ route('admin.inventory-adjustments.index', ['flower_id' => $flower->id]) }}"
                        class="text-sm font-medium text-rose-600 hover:text-rose-700">View all adjustment history</a>
                </div>
            @endif
        </section>
    </section>
@endsection
