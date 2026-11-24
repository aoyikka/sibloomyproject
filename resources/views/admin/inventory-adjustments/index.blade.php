@extends('layouts.admin')

@section('title', 'Inventory Adjustments')

@section('content')
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <p class="text-sm text-slate-500">A read-only record of manual flower stock changes.</p>
        <a href="{{ route('admin.flowers.index') }}" class="text-sm font-medium text-rose-600 hover:text-rose-700">Back to flower inventory</a>
    </div>

    <section class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
        <form method="GET" action="{{ route('admin.inventory-adjustments.index') }}"
            class="grid gap-3 border-b border-rose-50 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-4">
            <div class="xl:col-span-2">
                <label for="adjustment-search" class="sr-only">Search flower, reason, or notes</label>
                <input id="adjustment-search" name="search" type="search" value="{{ $filters['search'] }}"
                    placeholder="Search flower, reason, or notes..."
                    class="block w-full rounded-xl border border-rose-100 px-4 py-2.5 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
            </div>
            <div>
                <label for="flower-filter" class="sr-only">Filter by flower</label>
                <select id="flower-filter" name="flower_id"
                    class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-2.5 text-sm text-slate-600 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                    <option value="">All flowers</option>
                    @foreach ($flowers as $flower)
                        <option value="{{ $flower->id }}" @selected((string) $filters['flower_id'] === (string) $flower->id)>{{ $flower->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="type-filter" class="sr-only">Filter by adjustment type</label>
                <select id="type-filter" name="adjustment_type"
                    class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-2.5 text-sm text-slate-600 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                    <option value="">All adjustment types</option>
                    <option value="addition" @selected($filters['adjustment_type'] === 'addition')>Additions</option>
                    <option value="reduction" @selected($filters['adjustment_type'] === 'reduction')>Reductions</option>
                </select>
            </div>
            <div class="flex gap-2 sm:col-span-2 xl:col-span-4">
                <button type="submit" class="rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                    Apply filters
                </button>
                @if ($filters['search'] !== '' || $filters['flower_id'] !== '' || $filters['adjustment_type'] !== '')
                    <a href="{{ route('admin.inventory-adjustments.index') }}" class="inline-flex items-center rounded-xl px-3 py-2.5 text-sm font-medium text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                        Clear filters
                    </a>
                @endif
            </div>
        </form>

        @if ($adjustments->isEmpty())
            <div class="px-6 py-14 text-center">
                <p class="text-sm font-medium text-slate-700">No stock adjustments found</p>
                <p class="mt-1 text-sm text-slate-400">Adjustments you record will appear here and cannot be edited or deleted.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-rose-50/50 text-xs uppercase tracking-wide text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Date and time</th>
                            <th scope="col" class="px-5 py-3 font-medium">Flower</th>
                            <th scope="col" class="px-5 py-3 font-medium">Adjustment</th>
                            <th scope="col" class="px-5 py-3 font-medium">Reason</th>
                            <th scope="col" class="px-5 py-3 font-medium">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-50">
                        @foreach ($adjustments as $adjustment)
                            <tr class="align-top hover:bg-rose-50/30">
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ $adjustment->created_at->format('M j, Y · g:i A') }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <a href="{{ route('admin.flowers.show', $adjustment->flower_id) }}" class="font-medium text-slate-700 hover:text-rose-600">{{ $adjustment->flower->name }}</a>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    @if ($adjustment->adjustment_type === \App\Models\InventoryAdjustment::TYPE_ADDITION)
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Addition · +{{ number_format($adjustment->quantity) }}</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700">Reduction · −{{ number_format($adjustment->quantity) }}</span>
                                    @endif
                                    <span class="ml-1 text-xs text-slate-400">stems</span>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $adjustment->reason ?: '—' }}</td>
                                <td class="max-w-sm whitespace-pre-line px-5 py-4 text-slate-500">{{ $adjustment->notes ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($adjustments->hasPages())
                <div class="flex items-center justify-between border-t border-rose-50 px-5 py-4 sm:px-6">
                    <p class="text-sm text-slate-500">Showing {{ $adjustments->firstItem() }}–{{ $adjustments->lastItem() }} of {{ number_format($adjustments->total()) }}</p>
                    <div class="flex items-center gap-1">
                        @if ($adjustments->onFirstPage())
                            <span aria-disabled="true" class="rounded-lg px-3 py-2 text-sm text-slate-300">Previous</span>
                        @else
                            <a href="{{ $adjustments->previousPageUrl() }}" rel="prev" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">Previous</a>
                        @endif
                        @foreach ($adjustments->getUrlRange(max(1, $adjustments->currentPage() - 1), min($adjustments->lastPage(), $adjustments->currentPage() + 1)) as $page => $url)
                            @if ($page === $adjustments->currentPage())
                                <span aria-current="page" class="rounded-lg bg-rose-400 px-3 py-2 text-sm font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">{{ $page }}</a>
                            @endif
                        @endforeach
                        @if ($adjustments->hasMorePages())
                            <a href="{{ $adjustments->nextPageUrl() }}" rel="next" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">Next</a>
                        @else
                            <span aria-disabled="true" class="rounded-lg px-3 py-2 text-sm text-slate-300">Next</span>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    </section>
@endsection
