@extends('layouts.admin')

@section('title', $isEditing ? 'Edit DIY Pricing Tier' : 'Add DIY Pricing Tier')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.diy-additional-pricing.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-rose-500 hover:text-rose-700">← Back to DIY additional pricing</a>
        <p class="mt-3 text-sm text-slate-500">The tier range is derived automatically from the preceding maximum stem count.</p>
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
        <form method="POST" action="{{ $isEditing ? route('admin.diy-additional-pricing.update', $tier) : route('admin.diy-additional-pricing.store') }}" class="space-y-6">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <div>
                <label for="maximum_stem_count" class="mb-2 block text-sm font-medium text-slate-700">Maximum stem count <span class="text-rose-500">*</span></label>
                <input id="maximum_stem_count" name="maximum_stem_count" type="number" min="1" max="4294967295" step="1" value="{{ old('maximum_stem_count', $tier?->maximum_stem_count) }}" required
                    class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100 sm:max-w-sm">
                <p class="mt-1.5 text-xs text-slate-400">Maximum stem counts must be unique. Tiers are ordered automatically by this value.</p>
                @error('maximum_stem_count')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="additional_fee" class="mb-2 block text-sm font-medium text-slate-700">Additional service fee (IDR) <span class="text-rose-500">*</span></label>
                <input id="additional_fee" name="additional_fee" type="number" min="0" max="9999999999.99" step="0.01" value="{{ old('additional_fee', $tier?->additional_fee) }}" required
                    class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100 sm:max-w-sm">
                <p class="mt-1.5 text-xs text-slate-400">Enter a non-negative amount. The fee applies to one DIY bouquet in this stem-count range.</p>
                @error('additional_fee')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-rose-50 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.diy-additional-pricing.index') }}" class="inline-flex justify-center rounded-xl border border-rose-100 px-5 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-rose-50">Cancel</a>
                <button type="submit" class="inline-flex justify-center rounded-xl bg-rose-400 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                    {{ $isEditing ? 'Save changes' : 'Create tier' }}
                </button>
            </div>
        </form>
    </section>
@endsection
