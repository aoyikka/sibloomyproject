@extends('layouts.admin')

@section('title', 'Bouquet Capacity')

@section('content')
    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <p class="font-semibold">Unable to update bouquet capacity.</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="mb-6 rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/50 sm:p-6">
        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(18rem,0.8fr)] lg:items-center">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-rose-400">Default daily capacity</p>
                @if ($defaultSetting)
                    <p class="mt-2 text-3xl font-semibold text-slate-800">
                        {{ number_format($defaultSetting->default_capacity) }}
                        <span class="text-base font-normal text-slate-400">bouquet units per day</span>
                    </p>
                    <p class="mt-1 text-sm text-slate-500">Used when a pickup date has no date-specific override.</p>
                @else
                    <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
                        <p class="text-sm font-semibold text-amber-800">Default capacity has not been configured.</p>
                        <p class="mt-1 text-sm text-amber-700">Set a value before relying on a default capacity for pickup dates.</p>
                    </div>
                @endif
            </div>
            <form method="POST" action="{{ route('admin.bouquet-capacity.default.update') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end lg:justify-end">
                @csrf
                @method('PUT')
                <div class="w-full sm:max-w-xs">
                    <label for="default_capacity" class="mb-1.5 block text-xs font-medium text-slate-500">
                        {{ $defaultSetting ? 'Update default capacity' : 'Set default capacity' }}
                    </label>
                    <input id="default_capacity" name="default_capacity" type="number" min="0" max="4294967295" step="1"
                        value="{{ old('default_capacity', $defaultSetting?->default_capacity) }}" required
                        class="block w-full rounded-xl border border-rose-100 px-4 py-2.5 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                    @error('default_capacity')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                    Save default
                </button>
            </form>
        </div>
        <div class="mt-5 border-t border-rose-50 pt-4 text-xs leading-5 text-slate-500">
            Capacity counts ready-made and DIY bouquet quantities for orders that are not cancelled. Individual flower stem purchases do not use bouquet capacity.
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
        <div class="flex flex-col gap-4 border-b border-rose-50 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 class="font-semibold text-slate-800">Date-specific overrides</h2>
                <p class="mt-1 text-sm text-slate-500">An override applies only to its pickup date and takes precedence over the default.</p>
            </div>
            <a href="{{ route('admin.bouquet-capacity.overrides.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg>
                Add date override
            </a>
        </div>

        <form method="GET" action="{{ route('admin.bouquet-capacity.index') }}" class="flex flex-col gap-3 border-b border-rose-50 px-5 py-4 sm:flex-row sm:items-end sm:px-6">
            <div class="w-full sm:max-w-xs">
                <label for="capacity-date-filter" class="mb-1.5 block text-xs font-medium text-slate-500">Filter by pickup date</label>
                <input id="capacity-date-filter" name="date" type="date" value="{{ $date }}"
                    class="block w-full rounded-xl border border-rose-100 px-4 py-2.5 text-sm text-slate-600 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="rounded-xl border border-rose-200 px-4 py-2.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300">Filter</button>
                @if ($date !== '')
                    <a href="{{ route('admin.bouquet-capacity.index') }}" class="inline-flex items-center rounded-xl px-3 py-2.5 text-sm font-medium text-slate-500 hover:bg-rose-50 hover:text-rose-600">Clear</a>
                @endif
            </div>
        </form>

        @if ($overrides->isEmpty())
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-400">
                    <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v15H4zM8 3v4M16 3v4M4 9h16M8 13h3M8 16h6" /></svg>
                </span>
                <p class="mt-4 text-sm font-medium text-slate-700">{{ $date !== '' ? 'No override for this date' : 'No date overrides configured' }}</p>
                <p class="mt-1 text-sm text-slate-400">{{ $date !== '' ? 'This date uses the default capacity, if configured.' : 'Add an override when a particular date needs a different limit.' }}</p>
                @if ($date === '')
                    <a href="{{ route('admin.bouquet-capacity.overrides.create') }}" class="mt-5 inline-flex rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-500">Add your first override</a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-rose-50/50 text-xs uppercase tracking-wide text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Pickup date</th>
                            <th scope="col" class="px-5 py-3 font-medium">Effective capacity</th>
                            <th scope="col" class="px-5 py-3 font-medium">Used</th>
                            <th scope="col" class="px-5 py-3 font-medium">Remaining</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-50">
                        @foreach ($overrides as $override)
                            @php
                                $remaining = $override->remaining_capacity;
                                $remainingClass = $remaining < 0 ? 'text-rose-700' : ($remaining === 0 ? 'text-amber-700' : 'text-emerald-700');
                            @endphp
                            <tr class="transition hover:bg-rose-50/30">
                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-700">{{ $override->capacity_date->format('D, M j, Y') }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="font-semibold text-slate-700">{{ number_format($override->capacity) }}</span>
                                    <span class="text-xs text-slate-400">override</span>
                                    @if ($defaultSetting)
                                        <p class="mt-1 text-xs text-slate-400">Default: {{ number_format($defaultSetting->default_capacity) }}</p>
                                    @else
                                        <p class="mt-1 text-xs text-amber-600">Default not configured</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ number_format($override->used_capacity) }} {{ \Illuminate\Support\Str::plural('bouquet', $override->used_capacity) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 font-semibold {{ $remainingClass }}">{{ number_format($remaining) }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.bouquet-capacity.overrides.edit', $override) }}" class="rounded-lg border border-rose-100 px-3 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50">Edit</a>
                                        <form method="POST" action="{{ route('admin.bouquet-capacity.overrides.destroy', $override) }}"
                                            onsubmit="return confirm('Remove this override? The date will use the default capacity again.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-100 px-3 py-1.5 text-xs font-medium text-rose-500 transition hover:border-rose-200 hover:bg-rose-50">Remove</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($overrides->hasPages())
                <div class="flex items-center justify-between border-t border-rose-50 px-5 py-4 sm:px-6">
                    <p class="text-sm text-slate-500">Showing {{ $overrides->firstItem() }}–{{ $overrides->lastItem() }} of {{ number_format($overrides->total()) }} overrides</p>
                    {{ $overrides->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection
