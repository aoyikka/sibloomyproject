@extends('layouts.admin')

@section('title', 'Payment Methods')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <p class="text-sm text-slate-500">Manage the payment options that may be used for future checkout.</p>
        <a href="{{ route('admin.payment-methods.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-200 transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg>
            Add Payment Method
        </a>
    </div>

    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
        @if ($paymentMethods->isEmpty())
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-400">
                    <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18v13H3zM3 10h18M7 15h4" /></svg>
                </span>
                <p class="mt-4 text-sm font-medium text-slate-700">No payment methods configured</p>
                <p class="mt-1 text-sm text-slate-400">Add QRIS or bank transfer details when you are ready.</p>
                <a href="{{ route('admin.payment-methods.create') }}" class="mt-5 inline-flex rounded-xl bg-rose-400 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-500">Add your first method</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-rose-50/50 text-xs uppercase tracking-wide text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Payment method</th>
                            <th scope="col" class="px-5 py-3 font-medium">Type</th>
                            <th scope="col" class="px-5 py-3 font-medium">Payment records</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-50">
                        @foreach ($paymentMethods as $method)
                            <tr class="align-middle transition hover:bg-rose-50/30">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        @if ($method->type === \App\Models\PaymentMethod::TYPE_QRIS && $method->qris_image)
                                            <x-image-lightbox-trigger :src="asset('storage/'.$method->qris_image)" :alt="$method->display_name.' QRIS code'" class="shrink-0 rounded-xl focus:outline-none focus:ring-4 focus:ring-rose-200">
                                                <img src="{{ asset('storage/'.$method->qris_image) }}" alt="" class="h-14 w-14 rounded-xl border border-rose-100 object-cover">
                                            </x-image-lightbox-trigger>
                                        @else
                                            <span class="flex h-14 w-14 items-center justify-center rounded-xl bg-rose-50 text-rose-500">
                                                @if ($method->type === \App\Models\PaymentMethod::TYPE_QRIS)
                                                    <svg aria-hidden="true" class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h3v3h-3zM19 14h2v7h-7v-2" /></svg>
                                                @else
                                                    <svg aria-hidden="true" class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10h18M5 10v9M9 10v9M15 10v9M19 10v9M3 21h18M12 3 3 8h18z" /></svg>
                                                @endif
                                            </span>
                                        @endif
                                        <div>
                                            <p class="font-semibold text-slate-700">{{ $method->display_name }}</p>
                                            @if ($method->type === \App\Models\PaymentMethod::TYPE_BANK_TRANSFER)
                                                <p class="mt-1 text-xs text-slate-500">{{ $method->account_name }} · {{ $method->account_number }}</p>
                                            @elseif (! $method->qris_image)
                                                <p class="mt-1 text-xs text-amber-600">No QRIS image</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $method->type === \App\Models\PaymentMethod::TYPE_QRIS ? 'QRIS' : 'Bank Transfer' }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ number_format($method->payments_count) }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    @if ($method->is_active)
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Active</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center justify-end gap-1">
                                        <a href="{{ route('admin.payment-methods.edit', $method) }}" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50">Edit</a>
                                        <form method="POST" action="{{ route('admin.payment-methods.toggle-active', $method) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-medium {{ $method->is_active ? 'text-amber-700 hover:bg-amber-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                                {{ $method->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                        @if ($method->payments_count > 0)
                                            <button type="button" disabled title="Referenced by existing payments; deactivate instead" class="cursor-not-allowed rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-300">Delete</button>
                                        @else
                                            <form method="POST" action="{{ route('admin.payment-methods.destroy', $method) }}" onsubmit="return confirm('Delete this payment method?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-500 hover:bg-rose-50">Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($paymentMethods->hasPages())
                <div class="flex items-center justify-between border-t border-rose-50 px-5 py-4 sm:px-6">
                    <p class="text-sm text-slate-500">Showing {{ $paymentMethods->firstItem() }}–{{ $paymentMethods->lastItem() }} of {{ number_format($paymentMethods->total()) }}</p>
                    {{ $paymentMethods->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection
