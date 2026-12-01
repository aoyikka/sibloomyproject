@extends('layouts.admin')

@section('title', $isEditing ? 'Edit Flower' : 'Add Flower')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.flowers.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-rose-500 hover:text-rose-700">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m15 18-6-6 6-6M9 12h12" />
            </svg>
            Back to flower inventory
        </a>
        <p class="mt-3 text-sm text-slate-500">
            {{ $isEditing ? 'Update flower details. Stock can only be changed using a stock adjustment.' : 'Add a flower variety and its initial stem quantity.' }}
        </p>
    </div>

    <section class="max-w-3xl rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/50 sm:p-7">
        @if ($categories->isEmpty())
            <div role="alert" class="mb-6 rounded-xl border border-amber-100 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Create a category before adding flowers.
                <a href="{{ route('admin.categories.create') }}" class="ml-1 font-semibold underline underline-offset-2">Add category</a>
            </div>
        @endif

        <form method="POST" enctype="multipart/form-data" action="{{ $isEditing ? route('admin.flowers.update', $flower) : route('admin.flowers.store') }}" class="space-y-6">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <div>
                <label for="name" class="mb-2 block text-sm font-medium text-slate-700">Flower name <span class="text-rose-500">*</span></label>
                <input id="name" name="name" type="text" value="{{ old('name', $flower?->name) }}" required maxlength="255" autofocus
                    class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                    placeholder="e.g. Garden Rose">
                @error('name')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="category_id" class="mb-2 block text-sm font-medium text-slate-700">Category <span class="text-rose-500">*</span></label>
                <select id="category_id" name="category_id" required
                    class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                    <option value="">Choose a category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $flower?->category_id) === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="mb-2 block text-sm font-medium text-slate-700">Description <span class="font-normal text-slate-400">(optional)</span></label>
                <textarea id="description" name="description" rows="4"
                    class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                    placeholder="Add details about this flower...">{{ old('description', $flower?->description) }}</textarea>
                @error('description')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="image" class="mb-2 block text-sm font-medium text-slate-700">Flower image <span class="font-normal text-slate-400">(optional, JPG/PNG/WebP up to 5 MB)</span></label>
                <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    class="block w-full rounded-xl border border-rose-100 bg-white px-3 py-2.5 text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-rose-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-rose-600 hover:file:bg-rose-100">
                @error('image')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                <div class="mt-4 flex flex-wrap items-center gap-4">
                    @if ($isEditing && $flower->image)
                        <img src="{{ asset('storage/'.$flower->image) }}" alt="Current image for {{ $flower->name }}" class="h-24 w-24 rounded-2xl border border-rose-100 object-cover">
                    @else
                        <img src="{{ asset('images/customer/flower-placeholder.svg') }}" alt="Default flower image" class="h-24 w-24 rounded-2xl border border-rose-100 object-cover">
                        <span class="text-sm text-slate-500">Default image shown when no flower image is uploaded.</span>
                    @endif
                    @if ($isEditing && $flower->image)
                        <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image')) class="rounded border-rose-200 text-rose-500 focus:ring-rose-300">
                            Remove current image
                        </label>
                    @endif
                </div>
                <p class="mt-2 text-xs text-slate-400">Uploading a new image replaces the current one. Invalid submissions leave the existing image unchanged.</p>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="price_per_stem" class="mb-2 block text-sm font-medium text-slate-700">Price per stem <span class="text-rose-500">*</span></label>
                    <input id="price_per_stem" name="price_per_stem" type="number" min="0" max="99999999.99" step="0.01"
                        value="{{ old('price_per_stem', $flower?->price_per_stem) }}" required
                        class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                    @error('price_per_stem')
                        <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                @if ($isEditing)
                    <div>
                        <span class="mb-2 block text-sm font-medium text-slate-700">Current stock</span>
                        <div class="rounded-xl border border-rose-100 bg-rose-50/50 px-4 py-3 text-sm text-slate-700">
                            <strong>{{ number_format($flower->stock) }}</strong> stems
                            <a href="{{ route('admin.flowers.adjust-stock', $flower) }}" class="ml-2 font-medium text-rose-600 hover:text-rose-700">Adjust stock</a>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-400">Stock cannot be changed from this form.</p>
                    </div>
                @else
                    <div>
                        <label for="initial_stock" class="mb-2 block text-sm font-medium text-slate-700">Initial stock (stems) <span class="text-rose-500">*</span></label>
                        <input id="initial_stock" name="initial_stock" type="number" min="0" max="4294967295" step="1"
                            value="{{ old('initial_stock', 0) }}" required
                            class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                        @error('initial_stock')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </div>

            <div>
                <label for="is_active" class="mb-2 block text-sm font-medium text-slate-700">Availability <span class="text-rose-500">*</span></label>
                <select id="is_active" name="is_active" required
                    class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100 sm:max-w-xs">
                    <option value="1" @selected((string) old('is_active', $flower?->is_active ?? true) === '1')>Active</option>
                    <option value="0" @selected((string) old('is_active', $flower?->is_active ?? true) === '0')>Inactive</option>
                </select>
                <p class="mt-1.5 text-xs text-slate-400">Inactive flowers are excluded from new bouquet compositions and orders.</p>
                @error('is_active')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-rose-50 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.flowers.index') }}"
                    class="inline-flex justify-center rounded-xl border border-rose-100 px-5 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300">
                    Cancel
                </a>
                <button type="submit" @disabled($categories->isEmpty())
                    class="inline-flex justify-center rounded-xl bg-rose-400 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200 disabled:cursor-not-allowed disabled:opacity-50">
                    {{ $isEditing ? 'Save changes' : 'Create flower' }}
                </button>
            </div>
        </form>
    </section>
@endsection
