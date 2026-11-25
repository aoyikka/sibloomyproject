@extends('layouts.admin')

@section('title', 'Occasions')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <p class="text-sm text-slate-500">Group ready-made bouquets by the moments they celebrate.</p>
        <a href="{{ route('admin.occasions.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg>
            Add Occasion
        </a>
    </div>

    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
        <div class="flex flex-col gap-4 border-b border-rose-50 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 class="font-semibold text-slate-800">All occasions</h2>
                <p class="mt-1 text-sm text-slate-500">{{ number_format($occasions->total()) }} {{ \Illuminate\Support\Str::plural('occasion', $occasions->total()) }}</p>
            </div>
            <form method="GET" action="{{ route('admin.occasions.index') }}" class="flex w-full gap-2 sm:max-w-sm">
                <label for="occasion-search" class="sr-only">Search occasions</label>
                <input id="occasion-search" name="search" type="search" value="{{ $search }}" placeholder="Search occasion name..."
                    class="min-w-0 flex-1 rounded-xl border border-rose-100 px-4 py-2.5 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                <button type="submit" class="rounded-xl border border-rose-100 px-4 py-2.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300">Search</button>
                @if ($search !== '')
                    <a href="{{ route('admin.occasions.index') }}" class="inline-flex items-center rounded-xl px-2 text-sm text-slate-500 hover:text-rose-600">Clear</a>
                @endif
            </form>
        </div>

        @if ($occasions->isEmpty())
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-400">
                    <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 12c-5-1-6-5-5-9 4 1 6 4 5 9ZM12 12c1-5 5-6 9-5-1 4-4 6-9 5ZM12 12v9" /></svg>
                </span>
                <p class="mt-4 text-sm font-medium text-slate-700">{{ $search !== '' ? 'No occasions match your search' : 'No occasions yet' }}</p>
                <p class="mt-1 text-sm text-slate-400">{{ $search !== '' ? 'Try another occasion name.' : 'Add occasions manually to group your ready-made bouquets.' }}</p>
                @if ($search === '')
                    <a href="{{ route('admin.occasions.create') }}" class="mt-5 inline-flex rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-500">Add your first occasion</a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[780px] text-left text-sm">
                    <thead class="bg-rose-50/50 text-xs uppercase tracking-wide text-slate-400">
                        <tr>
                            <th scope="col" class="px-6 py-3 font-medium">Occasion</th>
                            <th scope="col" class="px-6 py-3 font-medium">Slug</th>
                            <th scope="col" class="px-6 py-3 font-medium">Description</th>
                            <th scope="col" class="px-6 py-3 text-center font-medium">Products</th>
                            <th scope="col" class="px-6 py-3 font-medium">Status</th>
                            <th scope="col" class="px-6 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-50">
                        @foreach ($occasions as $occasion)
                            <tr class="transition hover:bg-rose-50/30">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        @if ($occasion->image)
                                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($occasion->image) }}" alt="" class="h-11 w-11 rounded-xl border border-rose-100 object-cover">
                                        @else
                                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-rose-50 text-rose-400">
                                                <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 12c-5-1-6-5-5-9 4 1 6 4 5 9ZM12 12c1-5 5-6 9-5-1 4-4 6-9 5ZM12 12c5 1 6 5 5 9-4-1-6-4-5-9ZM12 12c-1 5-5 6-9 5 1-4 4-6 9-5ZM12 12v9" /></svg>
                                            </span>
                                        @endif
                                        <span class="font-semibold text-slate-700">{{ $occasion->name }}</span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4"><span class="rounded-lg bg-rose-50 px-2.5 py-1 font-mono text-xs text-rose-600">{{ $occasion->slug }}</span></td>
                                <td class="max-w-xs px-6 py-4 text-slate-500">{{ $occasion->description ? \Illuminate\Support\Str::limit($occasion->description, 70) : '—' }}</td>
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex min-w-8 items-center justify-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ number_format($occasion->products_count) }}</span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    @if ($occasion->is_active)
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Active</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Inactive</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.occasions.edit', $occasion) }}" class="rounded-lg border border-rose-100 px-3 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50">Edit</a>
                                        <form method="POST" action="{{ route('admin.occasions.destroy', $occasion) }}" onsubmit="return confirm('Delete this occasion? Product associations will be removed, but products and compositions will remain.')">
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
            @if ($occasions->hasPages())
                <div class="flex flex-col gap-3 border-t border-rose-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="text-sm text-slate-500">Showing {{ $occasions->firstItem() }}–{{ $occasions->lastItem() }} of {{ number_format($occasions->total()) }}</p>
                    <div class="flex items-center gap-1">
                        @if ($occasions->onFirstPage())
                            <span aria-disabled="true" class="rounded-lg px-3 py-2 text-sm text-slate-300">Previous</span>
                        @else
                            <a href="{{ $occasions->previousPageUrl() }}" rel="prev" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">Previous</a>
                        @endif
                        @foreach ($occasions->getUrlRange(max(1, $occasions->currentPage() - 1), min($occasions->lastPage(), $occasions->currentPage() + 1)) as $page => $url)
                            @if ($page === $occasions->currentPage())
                                <span aria-current="page" class="rounded-lg bg-rose-400 px-3 py-2 text-sm font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">{{ $page }}</a>
                            @endif
                        @endforeach
                        @if ($occasions->hasMorePages())
                            <a href="{{ $occasions->nextPageUrl() }}" rel="next" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">Next</a>
                        @else
                            <span aria-disabled="true" class="rounded-lg px-3 py-2 text-sm text-slate-300">Next</span>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    </section>
@endsection
