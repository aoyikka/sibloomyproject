@extends('layouts.admin')

@section('title', $isEditing ? 'Edit Category' : 'Add Category')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.categories.index') }}"
            class="inline-flex items-center gap-2 text-sm font-medium text-rose-500 hover:text-rose-700">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m15 18-6-6 6-6M9 12h12" />
            </svg>
            Back to categories
        </a>
        <p class="mt-3 text-sm text-slate-500">
            {{ $isEditing ? 'Update the category details below.' : 'Create a category to organize your flowers.' }}
        </p>
    </div>

    <section class="max-w-3xl rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/50 sm:p-7">
        <form method="POST"
            action="{{ $isEditing ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
            x-data="{
                slugEdited: @js(old('slug') !== null),
                slugify(value) {
                    return value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
                }
            }"
            class="space-y-6">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <div>
                <label for="name" class="mb-2 block text-sm font-medium text-slate-700">Category name <span class="text-rose-500">*</span></label>
                <input id="name" name="name" type="text" value="{{ old('name', $category?->name) }}" required maxlength="255" autofocus
                    x-on:input="if (!slugEdited) $refs.slug.value = slugify($event.target.value)"
                    class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                    placeholder="e.g. Fresh Flowers">
                @error('name')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="slug" class="mb-2 block text-sm font-medium text-slate-700">Slug <span class="text-rose-500">*</span></label>
                <input id="slug" name="slug" type="text" x-ref="slug" value="{{ old('slug', $category?->slug) }}" required maxlength="255"
                    x-on:input="slugEdited = true"
                    class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                    placeholder="generated-from-category-name">
                <p class="mt-1.5 text-xs text-slate-400">Generated from the category name; you can edit it. Use letters, numbers, dashes, or underscores.</p>
                @error('slug')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="mb-2 block text-sm font-medium text-slate-700">Description <span class="font-normal text-slate-400">(optional)</span></label>
                <textarea id="description" name="description" rows="4"
                    class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                    placeholder="Add a short description for this category...">{{ old('description', $category?->description) }}</textarea>
                @error('description')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-rose-50 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.categories.index') }}"
                    class="inline-flex justify-center rounded-xl border border-rose-100 px-5 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300">
                    Cancel
                </a>
                <button type="submit"
                    class="inline-flex justify-center rounded-xl bg-rose-400 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                    {{ $isEditing ? 'Save changes' : 'Create category' }}
                </button>
            </div>
        </form>
    </section>
@endsection
