@extends('layouts.admin')

@section('title', 'Adjust Stock')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.flowers.show', $flower) }}" class="inline-flex items-center gap-2 text-sm font-medium text-rose-500 hover:text-rose-700">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m15 18-6-6 6-6M9 12h12" />
            </svg>
            Back to flower
        </a>
        <p class="mt-3 text-sm text-slate-500">Record a stock addition or reduction. Every adjustment is saved in the permanent inventory history.</p>
    </div>

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            Review the fields below before recording this adjustment.
        </div>
    @endif

    <section class="max-w-3xl overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-rose-50 bg-rose-50/40 px-5 py-5 sm:px-7">
            <div>
                <p class="text-sm text-slate-500">{{ $flower->category->name }}</p>
                <h2 class="mt-1 text-lg font-semibold text-slate-800">{{ $flower->name }}</h2>
            </div>
            <div class="rounded-xl bg-white px-4 py-3 text-right shadow-sm">
                <p class="text-xs text-slate-400">Current stock</p>
                <p class="mt-0.5 text-lg font-semibold text-slate-800">{{ number_format($flower->stock) }} <span class="text-sm font-normal text-slate-400">stems</span></p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.flowers.adjust-stock.store', $flower) }}"
            onsubmit="return confirm('Record this stock adjustment? The flower stock and adjustment history will be updated together.')"
            class="space-y-6 p-5 sm:p-7">
            @csrf

            <fieldset>
                <legend class="mb-2 block text-sm font-medium text-slate-700">Adjustment type <span class="text-rose-500">*</span></legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/40 p-4 has-[:checked]:border-emerald-300 has-[:checked]:ring-2 has-[:checked]:ring-emerald-100">
                        <input type="radio" name="adjustment_type" value="addition" required @checked(old('adjustment_type', 'addition') === 'addition')
                            class="mt-0.5 border-emerald-300 text-emerald-600 focus:ring-emerald-300">
                        <span>
                            <span class="block text-sm font-semibold text-emerald-700">Add stock</span>
                            <span class="mt-1 block text-xs text-slate-500">For new stock received or corrections that add stems.</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-rose-100 bg-rose-50/40 p-4 has-[:checked]:border-rose-300 has-[:checked]:ring-2 has-[:checked]:ring-rose-100">
                        <input type="radio" name="adjustment_type" value="reduction" required @checked(old('adjustment_type') === 'reduction')
                            class="mt-0.5 border-rose-300 text-rose-600 focus:ring-rose-300">
                        <span>
                            <span class="block text-sm font-semibold text-rose-700">Reduce stock</span>
                            <span class="mt-1 block text-xs text-slate-500">For wilted, damaged, discarded, or otherwise used flowers.</span>
                        </span>
                    </label>
                </div>
                @error('adjustment_type')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </fieldset>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="quantity" class="mb-2 block text-sm font-medium text-slate-700">Quantity (stems) <span class="text-rose-500">*</span></label>
                    <input id="quantity" name="quantity" type="number" min="1" max="4294967295" step="1" value="{{ old('quantity') }}" required
                        class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                    @error('quantity')
                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="reason" class="mb-2 block text-sm font-medium text-slate-700">Reason <span class="text-rose-500">*</span></label>
                    <select id="reason" name="reason" required
                        class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                        <option value="">Choose a reason</option>
                        @foreach ($reasons as $reason)
                            <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ $reason }}</option>
                        @endforeach
                    </select>
                    @error('reason')
                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="notes" class="mb-2 block text-sm font-medium text-slate-700">Notes <span class="font-normal text-slate-400">(optional)</span></label>
                <textarea id="notes" name="notes" rows="3" maxlength="5000"
                    class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                    placeholder="Add details about this adjustment...">{{ old('notes') }}</textarea>
                @error('notes')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-rose-50 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.flowers.show', $flower) }}"
                    class="inline-flex justify-center rounded-xl border border-rose-100 px-5 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-rose-50">Cancel</a>
                <button type="submit"
                    class="inline-flex justify-center rounded-xl bg-rose-400 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                    Record adjustment
                </button>
            </div>
        </form>
    </section>
@endsection
