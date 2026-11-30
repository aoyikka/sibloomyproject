@extends('layouts.admin')

@section('title', $isEditing ? 'Edit Product' : 'Add Product')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.products.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-rose-500 hover:text-rose-700">← Back to products</a>
        <p class="mt-3 text-sm text-slate-500">Manage a ready-made bouquet, its selling price, image, and recipe.</p>
    </div>

    <form method="POST" enctype="multipart/form-data" action="{{ $isEditing ? route('admin.products.update', $product) : route('admin.products.store') }}"
        class="space-y-6" x-data="{ ingredients: @js(old('ingredients', $ingredientRows)), flowers: @js($flowers->map(fn ($flower) => ['id' => $flower->id, 'name' => $flower->name])), addIngredient() { this.ingredients.push({ flower_id: '', stems_required: 1, key: Date.now() + Math.random() }); }, removeIngredient(index) { if (this.ingredients.length > 1) this.ingredients.splice(index, 1); } }">
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        <section class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/50 sm:p-7">
            <h2 class="text-base font-semibold text-slate-800">Product information</h2>
            <p class="mt-1 text-sm text-slate-500">This is the customer-facing ready-made bouquet price. It is not calculated from flower costs.</p>

            <div class="mt-6 grid gap-5 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label for="name" class="mb-2 block text-sm font-medium text-slate-700">Product name <span class="text-rose-500">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $product?->name) }}" required maxlength="255" autofocus
                        class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                        placeholder="e.g. Blush Garden Bouquet">
                    @error('name')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="price" class="mb-2 block text-sm font-medium text-slate-700">Selling price <span class="text-rose-500">*</span></label>
                    <input id="price" name="price" type="number" min="0" max="99999999.99" step="0.01" value="{{ old('price', $product?->price) }}" required
                        class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                    @error('price')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="is_active" class="mb-2 block text-sm font-medium text-slate-700">Availability <span class="text-rose-500">*</span></label>
                    <select id="is_active" name="is_active" required class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                        <option value="1" @selected((string) old('is_active', $product?->is_active ?? true) === '1')>Active</option>
                        <option value="0" @selected((string) old('is_active', $product?->is_active ?? true) === '0')>Inactive</option>
                    </select>
                    @error('is_active')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="primary_color" class="mb-2 block text-sm font-medium text-slate-700">Primary color <span class="text-rose-500">*</span></label>
                    <select id="primary_color" name="primary_color" required class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                        <option value="">Choose primary color</option>
                        @foreach ($colors as $value => $label)
                            <option value="{{ $value }}" @selected(old('primary_color', $product?->primary_color) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('primary_color')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="secondary_colors" class="mb-2 block text-sm font-medium text-slate-700">Secondary colors <span class="font-normal text-slate-400">(optional)</span></label>
                    <input type="hidden" name="secondary_colors_present" value="1">
                    <select id="secondary_colors" name="secondary_colors[]" multiple size="4" class="block w-full rounded-xl border border-rose-100 bg-white px-3 py-2 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                        @foreach ($colors as $value => $label)
                            <option value="{{ $value }}" @selected(in_array($value, old('secondary_colors', $product?->secondary_colors ?? []), true))>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-xs text-slate-400">Use Ctrl (Windows) or Command (Mac) to select multiple colors. The primary color cannot also be secondary.</p>
                    @error('secondary_colors')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                    @error('secondary_colors.*')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="md:col-span-2">
                    <label for="description" class="mb-2 block text-sm font-medium text-slate-700">Description <span class="font-normal text-slate-400">(optional)</span></label>
                    <textarea id="description" name="description" rows="4" class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100" placeholder="Describe this bouquet...">{{ old('description', $product?->description) }}</textarea>
                    @error('description')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="md:col-span-2">
                    <label for="image" class="mb-2 block text-sm font-medium text-slate-700">Product image <span class="font-normal text-slate-400">(optional, JPG/PNG/WebP up to 5 MB)</span></label>
                    <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        class="block w-full rounded-xl border border-rose-100 bg-white px-3 py-2.5 text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-rose-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-rose-600 hover:file:bg-rose-100">
                    @error('image')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror

                    @if ($isEditing && $product->image)
                        <div class="mt-4 flex flex-wrap items-center gap-4">
                            <x-image-lightbox-trigger :src="asset('storage/'.$product->image)" :alt="'Current image for '.$product->name" class="rounded-2xl focus:outline-none focus:ring-4 focus:ring-rose-200">
                                <img src="{{ asset('storage/'.$product->image) }}" alt="Current image for {{ $product->name }}" class="h-28 w-28 rounded-2xl border border-rose-100 object-cover">
                            </x-image-lightbox-trigger>
                            <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image')) class="rounded border-rose-200 text-rose-500 focus:ring-rose-300">
                                Remove current image
                            </label>
                        </div>
                    @endif
                    <p class="mt-2 text-xs text-slate-400">Uploading a new image replaces the current one. An invalid form submission will not remove or replace it.</p>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/50 sm:p-7">
            <h2 class="text-base font-semibold text-slate-800">Occasions</h2>
            <p class="mt-1 text-sm text-slate-500">Optionally associate this bouquet with one or more occasions.</p>
            <input type="hidden" name="occasion_ids_present" value="1">
            @php
                $oldOccasionIds = collect(old('occasion_ids', $selectedOccasionIds) ?? [])->map(fn ($id) => (string) $id)->all();
            @endphp
            @if ($occasions->isEmpty())
                <p class="mt-4 rounded-xl bg-rose-50/70 px-4 py-3 text-sm text-slate-500">No active occasions are available yet. You can create occasions from <a href="{{ route('admin.occasions.index') }}" class="font-medium text-rose-600 underline underline-offset-2">Occasions</a>.</p>
            @else
                <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($occasions as $occasion)
                        <label class="flex items-start gap-3 rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 transition hover:bg-rose-50/50">
                            <input type="checkbox" name="occasion_ids[]" value="{{ $occasion->id }}"
                                @checked(in_array((string) $occasion->id, $oldOccasionIds, true))
                                class="mt-0.5 rounded border-rose-200 text-rose-500 focus:ring-rose-300">
                            <span>
                                <span class="block font-medium">{{ $occasion->name }}</span>
                                @if (! $occasion->is_active)
                                    <span class="mt-0.5 block text-xs text-amber-600">Inactive — existing assignment only</span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif
            @error('occasion_ids')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            @error('occasion_ids.*')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
        </section>

        <section class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/50 sm:p-7">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Bouquet composition</h2>
                    <p class="mt-1 text-sm text-slate-500">Set the stems required to make one bouquet. This recipe does not deduct stock.</p>
                </div>
                <button type="button" @click="addIngredient()" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-rose-200 px-4 py-2.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300">
                    <span aria-hidden="true">+</span> Add flower
                </button>
            </div>

            @error('ingredients')<p class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</p>@enderror
            @error('ingredients.*.flower_id')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            @error('ingredients.*.stems_required')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror

            @if ($flowers->isEmpty())
                <div class="mt-5 rounded-xl border border-amber-100 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Add and activate flowers in <a href="{{ route('admin.flowers.index') }}" class="font-semibold underline underline-offset-2">Flower Inventory</a> before creating a bouquet composition.
                </div>
            @endif

            <div class="mt-5 space-y-3">
                <template x-for="(ingredient, index) in ingredients" :key="ingredient.key ?? index">
                    <div class="grid gap-3 rounded-xl border border-rose-100 bg-rose-50/30 p-4 sm:grid-cols-[minmax(0,1fr)_10rem_auto] sm:items-end">
                        <div>
                            <label :for="`ingredient-flower-${index}`" class="mb-1.5 block text-xs font-medium text-slate-600">Flower variety</label>
                            <select :id="`ingredient-flower-${index}`" :name="`ingredients[${index}][flower_id]`" x-model="ingredient.flower_id" required
                                class="block w-full rounded-xl border border-rose-100 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                                <option value="">Select a flower</option>
                                @foreach ($flowers as $flower)
                                    <option value="{{ $flower->id }}">{{ $flower->name }}{{ ! $flower->is_active ? ' (inactive — unchanged recipe only)' : '' }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-slate-400">Only active flowers can be added or changed.</p>
                        </div>
                        <div>
                            <label :for="`ingredient-stems-${index}`" class="mb-1.5 block text-xs font-medium text-slate-600">Stems per bouquet</label>
                            <input :id="`ingredient-stems-${index}`" :name="`ingredients[${index}][stems_required]`" x-model="ingredient.stems_required" type="number" min="1" max="4294967295" step="1" required
                                class="block w-full rounded-xl border border-rose-100 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                        </div>
                        <button type="button" @click="removeIngredient(index)" :disabled="ingredients.length <= 1" class="rounded-xl px-3 py-2.5 text-sm font-medium text-rose-600 hover:bg-rose-100 disabled:cursor-not-allowed disabled:opacity-40">Remove</button>
                    </div>
                </template>
            </div>
            <div class="mt-5 rounded-xl bg-rose-50/70 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-rose-500">Composition summary</p>
                <ul class="mt-2 space-y-1 text-sm text-slate-600">
                    <template x-for="(ingredient, index) in ingredients" :key="ingredient.key ?? index">
                        <li x-text="`${flowers.find(flower => String(flower.id) === String(ingredient.flower_id))?.name || 'Choose a flower'} — ${ingredient.stems_required || 0} stem(s)`"></li>
                    </template>
                </ul>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.products.index') }}" class="inline-flex justify-center rounded-xl border border-rose-100 bg-white px-5 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-rose-50">Cancel</a>
            <button type="submit" @disabled($flowers->isEmpty() && ! $isEditing) class="inline-flex justify-center rounded-xl bg-rose-400 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200 disabled:cursor-not-allowed disabled:opacity-50">
                {{ $isEditing ? 'Save product' : 'Create product' }}
            </button>
        </div>
    </form>
@endsection
