@extends('layouts.admin')

@section('title', $isEditing ? 'Edit Capacity Override' : 'Add Capacity Override')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.bouquet-capacity.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-rose-500 hover:text-rose-700">← Back to bouquet capacity</a>
        <p class="mt-3 text-sm text-slate-500">Set the bouquet-unit limit for one pickup date. This only changes capacity settings, not orders.</p>
    </div>

    @if ($errors->any())
        <div role="alert" class="mb-5 max-w-2xl rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="max-w-2xl rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/50 sm:p-7">
        <form method="POST" action="{{ $isEditing ? route('admin.bouquet-capacity.overrides.update', $override) : route('admin.bouquet-capacity.overrides.store') }}" class="space-y-6">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <div>
                <label for="capacity_date" class="mb-2 block text-sm font-medium text-slate-700">Pickup date <span class="text-rose-500">*</span></label>
                <input id="capacity_date" name="capacity_date" type="date" value="{{ old('capacity_date', $override?->capacity_date->toDateString()) }}" required
                    class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100 sm:max-w-sm">
                @error('capacity_date')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="capacity" class="mb-2 block text-sm font-medium text-slate-700">Bouquet capacity <span class="text-rose-500">*</span></label>
                <input id="capacity" name="capacity" type="number" min="0" max="4294967295" step="1" value="{{ old('capacity', $override?->capacity) }}" required
                    class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100 sm:max-w-sm">
                <p class="mt-1.5 text-xs text-slate-400">Zero is allowed to close bouquet capacity for this date. Already booked bouquet quantities cannot be exceeded by reducing this value.</p>
                @error('capacity')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-rose-50 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.bouquet-capacity.index') }}" class="inline-flex justify-center rounded-xl border border-rose-100 px-5 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-rose-50">Cancel</a>
                <button type="submit" class="inline-flex justify-center rounded-xl bg-rose-400 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                    {{ $isEditing ? 'Save override' : 'Create override' }}
                </button>
            </div>
        </form>
    </section>
@endsection
