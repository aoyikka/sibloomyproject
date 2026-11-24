@extends('layouts.admin')

@section('title', 'Categories')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm text-slate-500">Organize the flowers available in your shop.</p>
        </div>
        <a href="{{ route('admin.categories.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M12 5v14M5 12h14" />
            </svg>
            Add Category
        </a>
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
        <div class="flex flex-col gap-4 border-b border-rose-50 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 class="font-semibold text-slate-800">All categories</h2>
                <p class="mt-1 text-sm text-slate-500">{{ number_format($categories->total()) }} {{ \Illuminate\Support\Str::plural('category', $categories->total()) }}</p>
            </div>

            <form method="GET" action="{{ route('admin.categories.index') }}" class="flex w-full gap-2 sm:max-w-sm">
                <label for="category-search" class="sr-only">Search categories by name</label>
                <input id="category-search" name="search" type="search" value="{{ $search }}"
                    placeholder="Search category name..."
                    class="min-w-0 flex-1 rounded-xl border border-rose-100 px-4 py-2.5 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                <button type="submit"
                    class="rounded-xl border border-rose-100 px-4 py-2.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300">
                    Search
                </button>
                @if ($search !== '')
                    <a href="{{ route('admin.categories.index') }}"
                        class="inline-flex items-center rounded-xl px-2 text-sm text-slate-500 hover:text-rose-600 focus:outline-none focus:ring-2 focus:ring-rose-300">
                        Clear
                    </a>
                @endif
            </form>
        </div>

        @if ($categories->isEmpty())
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-400">
                    <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z" />
                    </svg>
                </span>
                <p class="mt-4 text-sm font-medium text-slate-700">
                    {{ $search !== '' ? 'No categories match your search' : 'No categories yet' }}
                </p>
                <p class="mt-1 text-sm text-slate-400">
                    {{ $search !== '' ? 'Try another category name.' : 'Add a category to start organizing your flowers.' }}
                </p>
                @if ($search === '')
                    <a href="{{ route('admin.categories.create') }}"
                        class="mt-5 inline-flex rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                        Add your first category
                    </a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-rose-50/50 text-xs uppercase tracking-wide text-slate-400">
                        <tr>
                            <th scope="col" class="px-6 py-3 font-medium">Name</th>
                            <th scope="col" class="px-6 py-3 font-medium">Slug</th>
                            <th scope="col" class="px-6 py-3 font-medium">Description</th>
                            <th scope="col" class="px-6 py-3 text-center font-medium">Flowers</th>
                            <th scope="col" class="px-6 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-50">
                        @foreach ($categories as $category)
                            <tr class="transition hover:bg-rose-50/30">
                                <td class="whitespace-nowrap px-6 py-4 font-semibold text-slate-700">{{ $category->name }}</td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="rounded-lg bg-rose-50 px-2.5 py-1 font-mono text-xs text-rose-600">{{ $category->slug }}</span>
                                </td>
                                <td class="max-w-xs px-6 py-4 text-slate-500">
                                    {{ $category->description ? \Illuminate\Support\Str::limit($category->description, 80) : '—' }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex min-w-8 items-center justify-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                        {{ number_format($category->flowers_count) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.categories.edit', $category) }}"
                                            class="rounded-lg border border-rose-100 px-3 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                                            onsubmit="return confirm('Delete this category?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="rounded-lg border border-rose-100 px-3 py-1.5 text-xs font-medium text-rose-500 transition hover:border-rose-200 hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($categories->hasPages())
                @php
                    $paginationStart = max(1, $categories->currentPage() - 1);
                    $paginationEnd = min($categories->lastPage(), $categories->currentPage() + 1);
                @endphp
                <div class="flex flex-col gap-3 border-t border-rose-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="text-sm text-slate-500">
                        Showing {{ $categories->firstItem() }}–{{ $categories->lastItem() }} of {{ number_format($categories->total()) }}
                    </p>
                    <nav aria-label="Category pages" class="flex items-center gap-1">
                        @if ($categories->onFirstPage())
                            <span aria-disabled="true" class="rounded-lg px-3 py-2 text-sm text-slate-300">Previous</span>
                        @else
                            <a href="{{ $categories->previousPageUrl() }}" rel="prev"
                                class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">Previous</a>
                        @endif

                        @foreach ($categories->getUrlRange($paginationStart, $paginationEnd) as $page => $url)
                            @if ($page === $categories->currentPage())
                                <span aria-current="page" class="rounded-lg bg-rose-400 px-3 py-2 text-sm font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">{{ $page }}</a>
                            @endif
                        @endforeach

                        @if ($categories->hasMorePages())
                            <a href="{{ $categories->nextPageUrl() }}" rel="next"
                                class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-rose-50 hover:text-rose-600">Next</a>
                        @else
                            <span aria-disabled="true" class="rounded-lg px-3 py-2 text-sm text-slate-300">Next</span>
                        @endif
                    </nav>
                </div>
            @endif
        @endif
    </section>
@endsection
