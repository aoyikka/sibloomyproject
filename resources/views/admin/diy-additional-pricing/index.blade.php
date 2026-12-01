@extends('layouts.admin')

@section('title', 'DIY Additional Pricing')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm text-slate-500">Set the additional service fee for DIY bouquets by total stem count.</p>
        </div>
        <a href="{{ route('admin.diy-additional-pricing.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
            Add pricing tier
        </a>
    </div>

    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
        <div class="border-b border-rose-50 px-5 py-5 sm:px-6">
            <h2 class="font-semibold text-slate-800">Pricing tiers</h2>
            <p class="mt-1 text-sm text-slate-500">Each range starts one stem above the previous maximum. Keep a tier configured high enough for the largest bouquet customers may select.</p>
        </div>

        @if ($tiers->isEmpty())
            <div class="px-6 py-14 text-center">
                <p class="text-sm font-medium text-slate-700">No DIY pricing tiers configured</p>
                <p class="mt-1 text-sm text-slate-400">Customers cannot add DIY bouquets until at least one tier is configured.</p>
                <a href="{{ route('admin.diy-additional-pricing.create') }}" class="mt-5 inline-flex rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-500">Add your first tier</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="bg-rose-50/50 text-xs uppercase tracking-wide text-slate-400">
                        <tr>
                            <th scope="col" class="px-6 py-3 font-medium">Stem range</th>
                            <th scope="col" class="px-6 py-3 font-medium">Maximum stems</th>
                            <th scope="col" class="px-6 py-3 font-medium">Additional service fee</th>
                            <th scope="col" class="px-6 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-50">
                        @foreach ($tiers as $tier)
                            <tr class="transition hover:bg-rose-50/30">
                                <td class="whitespace-nowrap px-6 py-4 font-semibold text-slate-700">{{ number_format($loop->first ? 1 : $tiers->get($loop->index - 1)->maximum_stem_count + 1) }}–{{ number_format($tier->maximum_stem_count) }} stems</td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">{{ number_format($tier->maximum_stem_count) }}</td>
                                <td class="whitespace-nowrap px-6 py-4 font-medium text-slate-700">Rp {{ number_format((float) $tier->additional_fee, 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.diy-additional-pricing.edit', $tier) }}" class="rounded-lg border border-rose-100 px-3 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50">Edit</a>
                                        <form method="POST" action="{{ route('admin.diy-additional-pricing.destroy', $tier) }}" onsubmit="return confirm('Delete this pricing tier?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-100 px-3 py-1.5 text-xs font-medium text-rose-500 transition hover:border-rose-200 hover:bg-rose-50">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
