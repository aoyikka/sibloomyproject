@extends('layouts.customer')

@section('title', 'Checkout')
@section('meta_description', 'Choose your pickup details and submit your SIBLOOMY order.')

@section('content')
    <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-10">
        <div class="mx-auto max-w-6xl">
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-500">The final little details</p>
            <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="font-display text-4xl font-medium text-slate-800 sm:text-5xl">Checkout</h1>
                    <p class="mt-2 text-sm text-slate-500">Tell us when and how you would like to collect your bouquet.</p>
                </div>
                <a href="{{ route('customer.cart') }}" class="text-sm font-semibold text-rose-500 transition hover:text-rose-700">Back to cart</a>
            </div>

            @if ($errors->has('cart'))
                <div role="alert" class="mt-7 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm leading-6 text-rose-700">{{ $errors->first('cart') }}</div>
            @endif

            @if ($availabilityMessage)
                <div role="alert" class="mt-7 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm leading-6 text-amber-800">
                    {{ $availabilityMessage }}
                    <a href="{{ route('customer.cart') }}" class="ml-1 font-semibold underline underline-offset-2">Review your cart</a>
                </div>
            @elseif ($paymentMethods->isEmpty())
                <div role="alert" class="mt-7 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm leading-6 text-amber-800">
                    Checkout is temporarily unavailable because no active payment method is configured. Please try again later.
                </div>
            @endif

            @if (! $availabilityMessage && $paymentMethods->isNotEmpty())
                <form method="POST" action="{{ route('customer.checkout.store') }}" enctype="multipart/form-data"
                    class="mt-8 grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_340px]">
                    @csrf
                    <div class="space-y-6">
                        <section class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/30 sm:p-7">
                            <h2 class="font-display text-2xl font-medium text-slate-800">Your details</h2>
                            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label for="customer_name" class="mb-1.5 block text-sm font-medium text-slate-700">Name <span class="text-rose-500">*</span></label>
                                    <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name') }}" required maxlength="255" autocomplete="name"
                                        class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                                    @error('customer_name')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="whatsapp_number" class="mb-1.5 block text-sm font-medium text-slate-700">WhatsApp number <span class="text-rose-500">*</span></label>
                                    <input id="whatsapp_number" name="whatsapp_number" type="tel" value="{{ old('whatsapp_number') }}" required maxlength="32" autocomplete="tel" inputmode="tel"
                                        class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                                    @error('whatsapp_number')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="customer_email" class="mb-1.5 block text-sm font-medium text-slate-700">Email <span class="font-normal text-slate-400">(optional)</span></label>
                                    <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email') }}" maxlength="255" autocomplete="email"
                                        class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                                    @error('customer_email')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </section>

                        <section class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/30 sm:p-7">
                            <h2 class="font-display text-2xl font-medium text-slate-800">Pickup details</h2>
                            <p class="mt-1 text-sm leading-6 text-slate-500">Capacity is checked again when your order is submitted. If a date is full or not configured, you can choose another date.</p>
                            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="pickup_date" class="mb-1.5 block text-sm font-medium text-slate-700">Pickup date <span class="text-rose-500">*</span></label>
                                    <input id="pickup_date" name="pickup_date" type="date" value="{{ old('pickup_date') }}" min="{{ $minimumPickupDate }}" required
                                        class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                                    @error('pickup_date')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="pickup_time" class="mb-1.5 block text-sm font-medium text-slate-700">Pickup time <span class="text-rose-500">*</span></label>
                                    <input id="pickup_time" name="pickup_time" type="time" value="{{ old('pickup_time') }}" required
                                        class="block w-full rounded-xl border border-rose-100 px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                                    @error('pickup_time')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </section>

                        <section class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/30 sm:p-7"
                            x-data="{ methods: @js($paymentMethodOptions), selectedId: @js((string) old('payment_method_id', $paymentMethods->first()?->id ?? '')), get selectedMethod() { return this.methods.find((method) => String(method.id) === String(this.selectedId)) || null } }">
                            <h2 class="font-display text-2xl font-medium text-slate-800">Payment</h2>
                            <div class="mt-5">
                                <label for="payment_method_id" class="mb-1.5 block text-sm font-medium text-slate-700">Payment method <span class="text-rose-500">*</span></label>
                                <select id="payment_method_id" name="payment_method_id" x-model="selectedId" required
                                    class="block w-full rounded-xl border border-rose-100 bg-white px-4 py-3 text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-4 focus:ring-rose-100">
                                    @foreach ($paymentMethods as $method)
                                        <option value="{{ $method->id }}" @selected((string) old('payment_method_id', $paymentMethods->first()?->id) === (string) $method->id)>
                                            {{ $method->display_name }} · {{ $method->type === \App\Models\PaymentMethod::TYPE_QRIS ? 'QRIS' : 'Bank transfer' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('payment_method_id')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                            </div>

                            <div class="mt-4 rounded-xl border border-rose-100 bg-[#fffaf8] p-4">
                                <template x-if="selectedMethod && selectedMethod.type === 'bank_transfer'">
                                    <div class="text-sm text-slate-600">
                                        <p class="font-semibold text-slate-800" x-text="selectedMethod.display_name"></p>
                                        <p class="mt-2 text-xs uppercase tracking-wide text-slate-400">Account name</p>
                                        <p class="font-medium" x-text="selectedMethod.account_name"></p>
                                        <p class="mt-2 text-xs uppercase tracking-wide text-slate-400">Account number</p>
                                        <p class="font-medium" x-text="selectedMethod.account_number"></p>
                                    </div>
                                </template>
                                <template x-if="selectedMethod && selectedMethod.type === 'qris'">
                                    <div class="text-sm text-slate-600">
                                        <p class="font-semibold text-slate-800" x-text="selectedMethod.display_name"></p>
                                        <template x-if="selectedMethod.qris_url">
                                            <div>
                                                <button type="button" x-on:click="$dispatch('open-image-lightbox', { src: selectedMethod.qris_url, alt: selectedMethod.display_name + ' QRIS code' })" class="mt-3 block rounded-xl focus:outline-none focus:ring-4 focus:ring-rose-200">
                                                    <img :src="selectedMethod.qris_url" :alt="selectedMethod.display_name + ' QRIS code'" class="h-48 w-48 rounded-xl border border-rose-100 bg-white object-contain p-2">
                                                </button>
                                                <a :href="selectedMethod.qris_download_url" class="mt-3 inline-flex rounded-full border border-rose-200 bg-white px-4 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50" download>Download QRIS</a>
                                            </div>
                                        </template>
                                        <template x-if="!selectedMethod.qris_url">
                                            <p class="mt-2 text-sm text-slate-500">The QRIS image is not currently available. Please choose another method or contact us.</p>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            <div class="mt-5">
                                <label for="payment_proof" class="mb-1.5 block text-sm font-medium text-slate-700">Payment proof image <span class="text-rose-500">*</span></label>
                                <input id="payment_proof" name="payment_proof" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required
                                    class="block w-full rounded-xl border border-rose-100 bg-white px-3 py-2.5 text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-rose-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-rose-600 hover:file:bg-rose-100">
                                <p class="mt-1.5 text-xs leading-5 text-slate-400">JPG, PNG, or WebP, up to 5 MB. Your order will await admin confirmation.</p>
                                @error('payment_proof')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        </section>

                        <button type="submit" class="inline-flex w-full items-center justify-center rounded-full bg-rose-400 px-6 py-3.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                            Submit order and payment proof
                        </button>
                    </div>

                    <aside class="rounded-2xl border border-rose-100 bg-[#fffaf8] p-5 sm:p-6 lg:sticky lg:top-6">
                        <h2 class="font-display text-2xl font-medium text-slate-800">Order summary</h2>
                        <div class="mt-5 space-y-4">
                            @foreach ($cartItems as $item)
                                <div class="border-b border-rose-100 pb-4 last:border-0 last:pb-0">
                                    <div class="flex justify-between gap-3 text-sm">
                                        <span class="font-medium text-slate-700">{{ $item['name'] }}@if (in_array($item['type'], ['ready_made', 'flower_stem'], true)) × {{ $item['quantity'] }}@endif</span>
                                        <span class="shrink-0 text-slate-600">
                                            @if ($item['subtotal'] !== null)
                                                Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                                            @else
                                                Price unavailable
                                            @endif
                                        </span>
                                    </div>
                                    @if ($item['type'] === 'diy')
                                        <ul class="mt-2 space-y-1 text-xs text-slate-500">
                                            @foreach ($item['flowers'] as $flower)
                                                <li>{{ $flower['name'] }} × {{ $flower['quantity'] }}</li>
                                            @endforeach
                                        </ul>
                                        <div class="mt-2 space-y-1 text-xs text-slate-500">
                                            <p class="flex justify-between gap-3">
                                                <span>Flower subtotal</span>
                                                <span>{{ $item['flower_subtotal'] === null ? 'Price unavailable' : 'Rp '.number_format($item['flower_subtotal'], 0, ',', '.') }}</span>
                                            </p>
                                            <p class="flex justify-between gap-3">
                                                <span>DIY additional service fee</span>
                                                <span>{{ $item['additional_fee'] === null ? 'Not configured' : 'Rp '.number_format($item['additional_fee'], 0, ',', '.') }}</span>
                                            </p>
                                        </div>
                                        @if (filled($item['note'] ?? null))
                                            <p class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-xs leading-5 text-rose-700">
                                                <span class="font-semibold">Your note:</span> {{ $item['note'] }}
                                            </p>
                                        @endif
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-5 flex items-center justify-between border-t border-rose-100 pt-4">
                            <span class="text-sm text-slate-500">Order total</span>
                            <span class="text-lg font-semibold text-rose-600">Rp {{ number_format($cartTotal, 0, ',', '.') }}</span>
                        </div>
                        <p class="mt-3 text-xs leading-5 text-slate-400">The final amount is recalculated from current product and flower prices when you submit your order.</p>
                    </aside>
                </form>
            @endif
        </div>
    </section>
@endsection
