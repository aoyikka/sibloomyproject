@extends('layouts.admin')

@section('title', $isEditing ? 'Edit Payment Method' : 'Add Payment Method')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.payment-methods.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-rose-500 hover:text-rose-700">← Back to payment methods</a>
        <p class="mt-3 text-sm text-slate-500">Configure payment options for future checkouts. Existing payment records are not changed.</p>
    </div>

    <section class="max-w-3xl rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/50 sm:p-7">
        <form method="POST" enctype="multipart/form-data" action="{{ $isEditing ? route('admin.payment-methods.update', $paymentMethod) : route('admin.payment-methods.store') }}"
            class="space-y-6" x-data="{ methodType: @js(old('type', $paymentMethod?->type ?? '')), isEditing: @js($isEditing) }">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <div>
                <label for="type" class="mb-2 block text-sm font-medium text-slate-700">Payment type <span class="text-rose-500">*</span></label>
                @if ($isEditing)
                    <div class="rounded-xl border border-rose-100 bg-rose-50/50 px-4 py-3 text-sm font-medium text-slate-700">
                        {{ $paymentMethod->type === \App\Models\PaymentMethod::TYPE_QRIS ? 'QRIS' : 'Bank Transfer' }}
                        <p class="mt-1 text-xs font-normal text-slate-400">Type is fixed to preserve the meaning of existing payment records.</p>
                    </div>
                @else
                    <select id="type" name="type" x-model="methodType" required class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100 sm:max-w-sm">
                        <option value="">Choose payment type</option>
                        <option value="qris" @selected(old('type') === 'qris')>QRIS</option>
                        <option value="bank_transfer" @selected(old('type') === 'bank_transfer')>Bank Transfer</option>
                    </select>
                @endif
                @error('type')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="display_name" class="mb-2 block text-sm font-medium text-slate-700">
                    <span x-text="methodType === 'bank_transfer' ? 'Bank name / display name' : 'Display name'">Display name</span>
                    <span class="text-rose-500">*</span>
                </label>
                <input id="display_name" name="display_name" type="text" value="{{ old('display_name', $paymentMethod?->display_name) }}" required maxlength="255"
                    class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                    placeholder="e.g. QRIS SIBLOOMY or Bank BCA">
                @error('display_name')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            @if (! $isEditing || $paymentMethod->type === \App\Models\PaymentMethod::TYPE_BANK_TRANSFER)
                <div class="grid gap-5 sm:grid-cols-2" x-show="methodType === 'bank_transfer'" x-cloak>
                    @if (! $isEditing)
                        <p class="text-xs text-slate-400 sm:col-span-2">These details are required for bank transfers.</p>
                    @endif
                    <div>
                        <label for="account_name" class="mb-2 block text-sm font-medium text-slate-700">Account holder name <span class="text-rose-500">*</span></label>
                        <input id="account_name" name="account_name" type="text" value="{{ old('account_name', $paymentMethod?->account_name) }}" maxlength="255" x-bind:required="methodType === 'bank_transfer'"
                            class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                            placeholder="Name on the bank account">
                        @error('account_name')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="account_number" class="mb-2 block text-sm font-medium text-slate-700">Account number <span class="text-rose-500">*</span></label>
                        <input id="account_number" name="account_number" type="text" value="{{ old('account_number', $paymentMethod?->account_number) }}" maxlength="255" inputmode="numeric" x-bind:required="methodType === 'bank_transfer'"
                            class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:border-rose-300 focus:ring-4 focus:ring-rose-100"
                            placeholder="Bank account number">
                        @error('account_number')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            @endif

            @if (! $isEditing || $paymentMethod->type === \App\Models\PaymentMethod::TYPE_QRIS)
                <div x-show="methodType === 'qris'" x-cloak>
                    <label for="qris_image" class="mb-2 block text-sm font-medium text-slate-700">QRIS image
                        @if (! $isEditing || ! $paymentMethod->qris_image)<span class="text-rose-500">*</span>@else<span class="font-normal text-slate-400">(optional replacement)</span>@endif
                    </label>
                    <input id="qris_image" name="qris_image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        x-bind:required="methodType === 'qris' && ! isEditing"
                        class="block w-full rounded-xl border border-rose-100 bg-white px-3 py-2.5 text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-rose-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-rose-600 hover:file:bg-rose-100">
                    <p class="mt-1.5 text-xs text-slate-400">JPG, PNG, or WebP; maximum 5 MB.</p>
                    @error('qris_image')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                    @if ($isEditing && $paymentMethod->qris_image)
                        <div class="mt-4 flex flex-wrap items-center gap-4">
                            <x-image-lightbox-trigger :src="asset('storage/'.$paymentMethod->qris_image)" alt="Current QRIS code" class="rounded-2xl focus:outline-none focus:ring-4 focus:ring-rose-200">
                                <img src="{{ asset('storage/'.$paymentMethod->qris_image) }}" alt="Current QRIS code" class="h-36 w-36 rounded-2xl border border-rose-100 bg-white object-contain p-2">
                            </x-image-lightbox-trigger>
                            <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox" name="remove_qris_image" value="1" @checked(old('remove_qris_image')) class="rounded border-rose-200 text-rose-500 focus:ring-rose-300">
                                Remove current QRIS image
                            </label>
                        </div>
                    @endif
                    <p class="mt-2 text-xs text-slate-400">Existing payment records keep their method association. Replacing this image only updates the method's current QRIS image.</p>
                </div>
            @endif

            <div>
                <label for="is_active" class="mb-2 block text-sm font-medium text-slate-700">Availability <span class="text-rose-500">*</span></label>
                <select id="is_active" name="is_active" required class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100 sm:max-w-xs">
                    <option value="1" @selected((string) old('is_active', $paymentMethod?->is_active ?? true) === '1')>Active</option>
                    <option value="0" @selected((string) old('is_active', $paymentMethod?->is_active ?? true) === '0')>Inactive</option>
                </select>
                <p class="mt-1.5 text-xs text-slate-400">Inactive methods are not available for future checkout. Existing payments remain linked.</p>
                @error('is_active')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-rose-50 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.payment-methods.index') }}" class="inline-flex justify-center rounded-xl border border-rose-100 px-5 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-rose-50">Cancel</a>
                <button type="submit" class="inline-flex justify-center rounded-xl bg-rose-400 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                    {{ $isEditing ? 'Save changes' : 'Create payment method' }}
                </button>
            </div>
        </form>
    </section>
@endsection
