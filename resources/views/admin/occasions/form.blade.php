@extends('layouts.admin')

@section('title', $isEditing ? 'Edit Occasion' : 'Add Occasion')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.occasions.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-rose-500 hover:text-rose-700">← Back to occasions</a>
        <p class="mt-3 text-sm text-slate-500">Create a grouping for ready-made bouquets, such as birthdays or anniversaries.</p>
    </div>

    <section class="max-w-3xl rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/50 sm:p-7">
        <form method="POST" enctype="multipart/form-data" action="{{ $isEditing ? route('admin.occasions.update', $occasion) : route('admin.occasions.store') }}" class="space-y-6">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <div>
                <label for="name" class="mb-2 block text-sm font-medium text-slate-700">Occasion name <span class="text-rose-500">*</span></label>
                <input id="name" name="name" type="text" value="{{ old('name', $occasion?->name) }}" required maxlength="255" autofocus
                    class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                    placeholder="e.g. Birthday">
                @error('name')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="slug" class="mb-2 block text-sm font-medium text-slate-700">Slug <span class="text-rose-500">*</span></label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $occasion?->slug) }}" maxlength="255"
                    class="block w-full rounded-xl border border-rose-100 px-4 py-3 font-mono text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                    placeholder="Generated from the occasion name">
                <p class="mt-1.5 text-xs text-slate-400">Generated from the name when left blank; you can edit it.</p>
                @error('slug')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="description" class="mb-2 block text-sm font-medium text-slate-700">Description <span class="font-normal text-slate-400">(optional)</span></label>
                <textarea id="description" name="description" rows="4" class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100" placeholder="Describe this occasion...">{{ old('description', $occasion?->description) }}</textarea>
                @error('description')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="image" class="mb-2 block text-sm font-medium text-slate-700">Image <span class="font-normal text-slate-400">(optional, JPG/JPEG/PNG/WebP up to 5 MB)</span></label>
                <div x-data="{
                    preview: @js($occasion?->image ? asset('storage/'.$occasion->image) : null),
                    removeImage: @js((bool) old('remove_image')),
                    selectImage(event) {
                        const file = event.target.files[0];
                        if (!file) return;
                        this.removeImage = false;
                        const reader = new FileReader();
                        reader.onload = () => {
                            if (typeof reader.result === 'string') this.preview = reader.result;
                        };
                        reader.readAsDataURL(file);
                    }
                }" class="mt-2">
                    <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" x-on:change="selectImage($event)"
                        class="block w-full rounded-xl border border-rose-100 bg-white px-3 py-2.5 text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-rose-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-rose-600 hover:file:bg-rose-100">
                    @error('image')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                    <div x-cloak x-show="preview && !removeImage" class="mt-4">
                        <p class="mb-2 text-xs font-medium text-slate-500">Image preview</p>
                        <img x-bind:src="preview" alt="{{ $occasion?->name ? 'Preview for '.$occasion->name : 'Selected occasion image preview' }}" class="h-32 w-32 rounded-2xl border border-rose-100 object-cover">
                    </div>
                    @if ($isEditing && $occasion->image)
                        <label class="mt-4 inline-flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="remove_image" value="1" x-model="removeImage" @checked(old('remove_image')) class="rounded border-rose-200 text-rose-500 focus:ring-rose-300">
                            Remove current image
                        </label>
                    @endif
                </div>
            </div>

            <div>
                <label for="is_active" class="mb-2 block text-sm font-medium text-slate-700">Status <span class="text-rose-500">*</span></label>
                <select id="is_active" name="is_active" required class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100 sm:max-w-xs">
                    <option value="1" @selected((string) old('is_active', $occasion?->is_active ?? true) === '1')>Active</option>
                    <option value="0" @selected((string) old('is_active', $occasion?->is_active ?? true) === '0')>Inactive</option>
                </select>
                @error('is_active')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-rose-50 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.occasions.index') }}" class="inline-flex justify-center rounded-xl border border-rose-100 px-5 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-rose-50">Cancel</a>
                <button type="submit" class="inline-flex justify-center rounded-xl bg-rose-400 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                    {{ $isEditing ? 'Save changes' : 'Create occasion' }}
                </button>
            </div>
        </form>
    </section>
@endsection
