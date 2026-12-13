<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in([
                Payment::STATUS_PENDING,
                Payment::STATUS_VERIFIED,
                Payment::STATUS_REJECTED,
            ])],
            'payment_method_id' => ['nullable', 'integer', 'exists:payment_methods,id'],
        ]);
        $search = trim($filters['search'] ?? '');

        $payments = Payment::query()
            ->with([
                'order:id,order_code,customer_name',
                'paymentMethod:id,display_name,type',
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->whereHas('order', function ($query) use ($search): void {
                    $query->where('order_code', 'like', '%'.$search.'%')
                        ->orWhere('customer_name', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['payment_method_id'] ?? null, fn ($query, $id) => $query->where('payment_method_id', $id))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.payments.index', [
            'payments' => $payments,
            'paymentMethods' => PaymentMethod::query()->orderBy('display_name')->get(['id', 'display_name']),
            'filters' => [
                'search' => $search,
                'status' => $filters['status'] ?? '',
                'payment_method_id' => $filters['payment_method_id'] ?? '',
            ],
        ]);
    }

    public function show(Payment $payment): View
    {
        $payment->load([
            'order:id,order_code,customer_name,whatsapp_number,customer_email,status',
            'paymentMethod',
        ]);

        return view('admin.payments.show', compact('payment'));
    }

    public function proof(Payment $payment): StreamedResponse
    {
        $path = $payment->proof_image;
        abort_unless(
            is_string($path)
                && preg_match('#\Apayment-proofs/[A-Za-z0-9][A-Za-z0-9._-]*\.(?:jpe?g|png|webp)\z#i', $path) === 1
                && Storage::disk('local')->exists($path),
            404,
        );

        return Storage::disk('local')->response($path, basename($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
