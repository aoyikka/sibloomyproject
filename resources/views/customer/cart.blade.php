@extends('layouts.customer')

@section('title', 'Your Cart')
@section('meta_description', 'Review your SIBLOOMY bouquet selections.')

@section('content')
    <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-10">
        <div class="mx-auto max-w-5xl">
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-rose-500">A little something lovely</p>
            <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="font-display text-4xl font-medium text-slate-800 sm:text-5xl">Your Cart</h1>
                    <p class="mt-2 text-sm text-slate-500">Review your bouquets and custom creations.</p>
                </div>
                <a href="{{ route('customer.shop') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-rose-500 transition hover:text-rose-700">
                    Continue shopping <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

            @if (session('status'))
                <p role="status" class="mt-6 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <p role="alert" class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</p>
            @endif
            @if ($availabilityMessage)
                <p role="alert" class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-800">{{ $availabilityMessage }}</p>
            @endif

            @if ($cartItems === [])
                <div class="mt-9 rounded-3xl border border-dashed border-rose-200 bg-[#fffaf8] px-6 py-16 text-center">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-white text-rose-400 shadow-sm">
                        <svg aria-hidden="true" class="h-7 w-7" viewBox="0 0 32 32" fill="none">
                            <path d="M5 7h3l3 14h13l3-10H9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="13" cy="26" r="1.5" fill="currentColor"/><circle cx="23" cy="26" r="1.5" fill="currentColor"/>
                        </svg>
                    </span>
                    <h2 class="mt-5 font-display text-3xl font-medium text-slate-800">Your cart is waiting to bloom.</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">Find a ready-made bouquet or create a one-of-a-kind arrangement with your favorite stems.</p>
                    <div class="mt-6 flex flex-col justify-center gap-3 sm:flex-row">
                        <a href="{{ route('customer.shop') }}" class="inline-flex justify-center rounded-full bg-rose-400 px-6 py-3 text-sm font-semibold text-white transition hover:bg-rose-500">Explore the shop</a>
                        <a href="{{ route('customer.diy') }}" class="inline-flex justify-center rounded-full border border-rose-200 bg-white px-6 py-3 text-sm font-semibold text-rose-600 transition hover:bg-rose-50">Create your bouquet</a>
                    </div>
                </div>
            @else
                <div class="mt-8 grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_300px]">
                    <div class="space-y-4">
                        @foreach ($cartItems as $item)
                            <article class="rounded-2xl border border-rose-100 bg-white p-4 shadow-sm shadow-rose-100/30 sm:p-5">
                                <div class="flex flex-col gap-4 sm:flex-row">
                                    <div class="h-28 w-full shrink-0 overflow-hidden rounded-xl bg-[#fffaf8] sm:w-28">
                                        @if ($item['type'] === 'ready_made' && $item['image'])
                                            <img src="{{ asset('storage/'.$item['image']) }}" alt="{{ $item['name'] }}" class="h-full w-full object-cover">
                                        @elseif ($item['type'] === 'flower_stem' && $item['image'])
                                            <img src="{{ asset('storage/'.$item['image']) }}" alt="{{ $item['name'] }}" class="h-full w-full object-cover">
                                        @elseif ($item['type'] === 'flower_stem')
                                            <img src="{{ asset('images/customer/flower-placeholder.svg') }}" alt="" class="h-full w-full object-cover">
                                        @else
                                            <div class="flex h-full min-h-28 items-center justify-center text-rose-300">
                                                <svg aria-hidden="true" class="h-12 w-12" viewBox="0 0 40 40" fill="none">
                                                    <path d="M20 22c-4.5-4.4-2.8-9.8 0-13 2.8 3.2 4.5 8.6 0 13Zm0 0c-6.2.2-8.8-4.2-9.5-8.5 4.8.4 9.2 3.1 9.5 8.5Zm0 0c6.2.2 8.8-4.2 9.5-8.5-4.8-.4-9.2-3.1-9.5-8.5Z" fill="currentColor"/>
                                                    <circle cx="20" cy="21.5" r="2.4" fill="white"/>
                                                </svg>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div>
                                                <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-rose-400">{{ match ($item['type']) { 'ready_made' => 'Ready-made bouquet', 'flower_stem' => 'Individual flower stems', default => 'Custom bouquet' } }}</p>
                                                <h2 class="mt-1 font-display text-2xl font-medium text-slate-800">{{ $item['name'] }}</h2>
                                                @if ($item['type'] === 'diy' && $item['unit_price'] !== null)
                                                    <p class="mt-1 text-sm text-slate-500">One bouquet · Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</p>
                                                @endif
                                            </div>
                                            <p class="text-right text-sm font-semibold text-slate-700">
                                                @if ($item['subtotal'] !== null)
                                                    Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                                                @else
                                                    <span class="text-xs font-medium text-slate-400">Price unavailable</span>
                                                @endif
                                            </p>
                                        </div>

                                        @if ($item['type'] === 'ready_made')
                                            <p class="mt-1 text-sm text-slate-500">
                                                @if ($item['unit_price'] !== null)
                                                    Rp {{ number_format($item['unit_price'], 0, ',', '.') }} each
                                                @endif
                                            </p>
                                            @if ($item['message'])
                                                <p role="alert" class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs leading-5 text-amber-800">{{ $item['message'] }}</p>
                                            @endif
                                            <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
                                                @if ($item['max_quantity'] > 0)
                                                    <form method="POST" action="{{ route('customer.cart.products.update', $item['product_id']) }}" class="flex items-end gap-2">
                                                        @csrf
                                                        @method('PATCH')
                                                        <div>
                                                            <label for="quantity-{{ $item['product_id'] }}" class="mb-1 block text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400">Quantity</label>
                                                            <input id="quantity-{{ $item['product_id'] }}" name="quantity" type="number" min="1" max="99" value="{{ $item['quantity'] }}"
                                                                class="w-20 rounded-lg border border-rose-100 px-2 py-2 text-center text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-2 focus:ring-rose-100">
                                                        </div>
                                                        <button type="submit" class="rounded-full border border-rose-200 px-4 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">Update</button>
                                                    </form>
                                                @else
                                                    <p class="text-xs text-slate-400">{{ $item['quantity'] }} in cart</p>
                                                @endif
                                                <form method="POST" action="{{ route('customer.cart.items.destroy', $item['key']) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-medium text-slate-400 underline decoration-slate-200 underline-offset-2 transition hover:text-rose-600">Remove</button>
                                                </form>
                                            </div>
                                        @elseif ($item['type'] === 'flower_stem')
                                            <p class="mt-1 text-sm text-slate-500">Rp {{ number_format($item['unit_price'] ?? 0, 0, ',', '.') }} each</p>
                                            @if ($item['message'])
                                                <p role="alert" class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs leading-5 text-amber-800">{{ $item['message'] }}</p>
                                            @endif
                                            <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
                                                <form method="POST" action="{{ route('customer.cart.flowers.update', $item['flower_id']) }}" class="flex items-end gap-2">
                                                    @csrf
                                                    @method('PATCH')
                                                    <div>
                                                        <label for="flower-quantity-{{ $item['flower_id'] }}" class="mb-1 block text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400">Stems</label>
                                                        <input id="flower-quantity-{{ $item['flower_id'] }}" name="quantity" type="number" min="1" max="4294967295" value="{{ $item['quantity'] }}"
                                                            class="w-24 rounded-lg border border-rose-100 px-2 py-2 text-center text-sm text-slate-700 outline-none focus:border-rose-300 focus:ring-2 focus:ring-rose-100">
                                                    </div>
                                                    <button type="submit" class="rounded-full border border-rose-200 px-4 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">Update</button>
                                                </form>
                                                <form method="POST" action="{{ route('customer.cart.items.destroy', $item['key']) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-medium text-slate-400 underline decoration-slate-200 underline-offset-2 transition hover:text-rose-600">Remove</button>
                                                </form>
                                            </div>
                                        @else
                                            <ul class="mt-3 space-y-1.5 text-sm text-slate-600">
                                                @foreach ($item['flowers'] as $flower)
                                                    <li class="flex flex-wrap justify-between gap-x-4">
                                                        <span>
                                                            {{ $flower['name'] }} <span class="text-slate-400">× {{ $flower['quantity'] }}</span>
                                                            @if ($flower['unit_price'] !== null)
                                                                <span class="text-xs text-slate-400">· Rp {{ number_format($flower['unit_price'], 0, ',', '.') }} each</span>
                                                            @endif
                                                        </span>
                                                        @if ($flower['subtotal'] !== null)
                                                            <span class="text-slate-500">Rp {{ number_format($flower['subtotal'], 0, ',', '.') }}</span>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                            <div class="mt-3 space-y-1 border-t border-rose-50 pt-3 text-sm">
                                                <p class="flex justify-between gap-3 text-slate-500">
                                                    <span>Flower subtotal</span>
                                                    <span>{{ $item['flower_subtotal'] === null ? 'Price unavailable' : 'Rp '.number_format($item['flower_subtotal'], 0, ',', '.') }}</span>
                                                </p>
                                                <p class="flex justify-between gap-3 text-slate-500">
                                                    <span>DIY additional service fee</span>
                                                    <span>{{ $item['additional_fee'] === null ? 'Not configured' : 'Rp '.number_format($item['additional_fee'], 0, ',', '.') }}</span>
                                                </p>
                                            </div>
                                            @if ($item['note'])
                                                <p class="mt-3 rounded-lg bg-[#fffaf8] px-3 py-2 text-xs leading-5 text-slate-500"><span class="font-semibold text-slate-600">Your note:</span> {{ $item['note'] }}</p>
                                            @endif
                                            @if ($item['message'])
                                                <p role="alert" class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs leading-5 text-amber-800">{{ $item['message'] }}</p>
                                            @endif
                                            <div class="mt-4 flex flex-wrap items-center justify-end gap-4">
                                                <a href="{{ route('customer.diy', ['edit' => $item['key']]) }}" class="text-xs font-medium text-rose-500 underline decoration-rose-200 underline-offset-2 transition hover:text-rose-700">Edit bouquet</a>
                                                <form method="POST" action="{{ route('customer.cart.items.destroy', $item['key']) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-medium text-slate-400 underline decoration-slate-200 underline-offset-2 transition hover:text-rose-600">Remove DIY bouquet</button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <aside class="rounded-2xl border border-rose-100 bg-[#fffaf8] p-5 sm:p-6 lg:sticky lg:top-6">
                        <h2 class="font-display text-2xl font-medium text-slate-800">Cart summary</h2>
                        <div class="mt-5 flex items-center justify-between border-t border-rose-100 pt-4">
                            <span class="text-sm text-slate-500">Estimated total</span>
                            <span class="text-lg font-semibold text-rose-600">Rp {{ number_format($cartTotal, 0, ',', '.') }}</span>
                        </div>
                        <p class="mt-3 text-xs leading-5 text-slate-400">Flower inventory is checked when order processing begins.</p>
                        @if ($availabilityMessage)
                            <button type="button" disabled class="mt-5 w-full cursor-not-allowed rounded-full bg-rose-200 px-5 py-3 text-sm font-semibold text-white" aria-disabled="true">Review cart items to continue</button>
                        @else
                            <a href="{{ route('customer.checkout') }}" class="mt-5 inline-flex w-full justify-center rounded-full bg-rose-400 px-5 py-3 text-sm font-semibold text-white transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">Proceed to checkout</a>
                        @endif
                    </aside>
                </div>
            @endif
        </div>
    </section>
@endsection
