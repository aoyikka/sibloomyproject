@extends('layouts.admin')

@section('title', 'Payment Details')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.payments.index') }}" class="text-sm font-medium text-rose-500 hover:text-rose-700">← Payments</a>
        <p class="mt-2 text-sm text-slate-500">Payment history is read-only here. Use the linked order for any confirmation or rejection decision.</p>
    </div>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(19rem,0.8fr)]">
        <section class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm shadow-rose-100/50 sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-rose-50 pb-5">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-rose-400">Payment record</p>
                    <h2 class="mt-1 text-xl font-semibold text-slate-800">#{{ $payment->id }}</h2>
                </div>
                @php
                    $statusClass = match ($payment->status) {
                        'verified' => 'bg-emerald-50 text-emerald-700',
                        'rejected' => 'bg-rose-50 text-rose-700',
                        default => 'bg-amber-50 text-amber-700',
                    };
                @endphp
                <span class="rounded-full px-3 py-1.5 text-sm font-medium {{ $statusClass }}">{{ ucfirst($payment->status) }}</span>
            </div>
            <dl class="mt-5 space-y-4">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Order</dt>
                    <dd class="mt-1">
                        @if ($payment->order)
                            <a href="{{ route('admin.orders.show', $payment->order) }}" class="font-semibold text-rose-600 hover:underline">{{ $payment->order->order_code }} · {{ ucfirst(str_replace('_', ' ', $payment->order->status)) }}</a>
                        @else
                            <span class="text-sm text-slate-400">Related order unavailable</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Customer</dt>
                    <dd class="mt-1 text-sm text-slate-700">{{ $payment->order?->customer_name ?? '—' }}</dd>
                    @if ($payment->order?->whatsapp_number)
                        <dd class="mt-1 text-sm text-slate-500">{{ $payment->order->whatsapp_number }}</dd>
                    @endif
                    @if ($payment->order?->customer_email)
                        <dd class="mt-1 text-sm text-slate-500">{{ $payment->order->customer_email }}</dd>
                    @endif
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Payment method</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-700">{{ $payment->paymentMethod?->display_name ?? 'Method unavailable' }}</dd>
                    @if ($payment->paymentMethod)
                        <dd class="mt-1 text-xs text-slate-500">{{ ucfirst(str_replace('_', ' ', $payment->paymentMethod->type)) }}</dd>
                    @endif
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Amount</dt>
                    <dd class="mt-1 text-xl font-semibold text-slate-800">{{ number_format((float) $payment->amount, 2) }}</dd>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Submitted</dt>
                        <dd class="mt-1 text-sm text-slate-600">{{ $payment->created_at->format('M j, Y · g:i A') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Verified</dt>
                        <dd class="mt-1 text-sm text-slate-600">{{ $payment->verified_at?->format('M j, Y · g:i A') ?? '—' }}</dd>
                    </div>
                </div>
            </dl>
            @if ($payment->order)
                <a href="{{ route('admin.orders.show', $payment->order) }}" class="mt-7 inline-flex w-full justify-center rounded-xl bg-rose-400 px-4 py-3 text-sm font-semibold text-white transition hover:bg-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-200">
                    Open order to review / manage status
                </a>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl border border-rose-100 bg-white shadow-sm shadow-rose-100/50">
            <div class="border-b border-rose-50 px-5 py-5">
                <h2 class="font-semibold text-slate-800">Payment proof</h2>
                <p class="mt-1 text-sm text-slate-500">Uploaded evidence associated with this payment.</p>
            </div>
            @if ($payment->proof_image)
                <div class="p-5">
                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($payment->proof_image) }}" target="_blank" rel="noopener noreferrer">
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($payment->proof_image) }}" alt="Payment proof for {{ $payment->order?->order_code ?? 'payment '.$payment->id }}" class="max-h-[34rem] w-full rounded-xl border border-rose-100 bg-rose-50 object-contain">
                    </a>
                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($payment->proof_image) }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-block text-sm font-medium text-rose-600 hover:underline">Open full-size proof</a>
                </div>
            @else
                <div class="px-6 py-14 text-center">
                    <p class="text-sm font-medium text-slate-700">No proof image</p>
                    <p class="mt-1 text-sm text-slate-400">No payment proof was recorded for this payment.</p>
                </div>
            @endif
        </section>
    </div>
@endsection
