<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class PaymentMethodController extends Controller
{
    public function index(): View
    {
        return view('admin.payment-methods.index', [
            'paymentMethods' => PaymentMethod::query()
                ->withCount('payments')
                ->orderBy('type')
                ->orderBy('display_name')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.payment-methods.form', [
            'paymentMethod' => null,
            'isEditing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $imagePath = $request->file('qris_image')?->store('payment-methods', 'public');

        try {
            PaymentMethod::create([
                'type' => $validated['type'],
                'display_name' => $validated['display_name'],
                'account_name' => $validated['type'] === PaymentMethod::TYPE_BANK_TRANSFER
                    ? $validated['account_name']
                    : null,
                'account_number' => $validated['type'] === PaymentMethod::TYPE_BANK_TRANSFER
                    ? $validated['account_number']
                    : null,
                'qris_image' => $validated['type'] === PaymentMethod::TYPE_QRIS ? $imagePath : null,
                'is_active' => $validated['is_active'],
            ]);
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.payment-methods.index')
            ->with('success', 'Payment method created successfully.');
    }

    public function edit(PaymentMethod $paymentMethod): View
    {
        return view('admin.payment-methods.form', [
            'paymentMethod' => $paymentMethod,
            'isEditing' => true,
        ]);
    }

    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $validated = $this->validatedData($request, $paymentMethod);
        $newImagePath = $request->file('qris_image')?->store('payment-methods', 'public');
        $previousImagePath = $paymentMethod->qris_image;
        $removeImage = $newImagePath === null && $request->boolean('remove_qris_image');
        $imagePath = $newImagePath ?? ($removeImage ? null : $previousImagePath);

        try {
            DB::transaction(function () use ($validated, $paymentMethod, $imagePath): void {
                $lockedMethod = PaymentMethod::query()
                    ->whereKey($paymentMethod->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedMethod->update([
                    'display_name' => $validated['display_name'],
                    'account_name' => $lockedMethod->type === PaymentMethod::TYPE_BANK_TRANSFER
                        ? $validated['account_name']
                        : null,
                    'account_number' => $lockedMethod->type === PaymentMethod::TYPE_BANK_TRANSFER
                        ? $validated['account_number']
                        : null,
                    'qris_image' => $lockedMethod->type === PaymentMethod::TYPE_QRIS ? $imagePath : null,
                    'is_active' => $validated['is_active'],
                ]);
            });
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        if ($previousImagePath !== null && $imagePath !== $previousImagePath) {
            Storage::disk('public')->delete($previousImagePath);
        }

        return redirect()
            ->route('admin.payment-methods.index')
            ->with('success', 'Payment method updated successfully.');
    }

    public function toggleActive(PaymentMethod $paymentMethod): RedirectResponse
    {
        $paymentMethod->is_active = ! $paymentMethod->is_active;
        $paymentMethod->save();

        return redirect()
            ->route('admin.payment-methods.index')
            ->with('success', $paymentMethod->is_active
                ? 'Payment method activated for future checkout.'
                : 'Payment method deactivated. Existing payments are unchanged.');
    }

    public function destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($paymentMethod): bool {
            $lockedMethod = PaymentMethod::query()
                ->whereKey($paymentMethod->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedMethod->payments()->exists()) {
                return false;
            }

            $lockedMethod->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()
                ->route('admin.payment-methods.index')
                ->with('error', 'This payment method is referenced by existing payments and cannot be deleted. Deactivate it instead.');
        }

        if ($paymentMethod->qris_image !== null) {
            Storage::disk('public')->delete($paymentMethod->qris_image);
        }

        return redirect()
            ->route('admin.payment-methods.index')
            ->with('success', 'Payment method deleted successfully.');
    }

    private function validatedData(Request $request, ?PaymentMethod $paymentMethod = null): array
    {
        $type = $paymentMethod?->type ?? $request->input('type');

        return $request->validate([
            'type' => [$paymentMethod === null ? 'required' : 'prohibited', Rule::in([
                PaymentMethod::TYPE_QRIS,
                PaymentMethod::TYPE_BANK_TRANSFER,
            ])],
            'display_name' => ['required', 'string', 'max:255'],
            'account_name' => [
                Rule::requiredIf($type === PaymentMethod::TYPE_BANK_TRANSFER),
                'nullable',
                'string',
                'max:255',
            ],
            'account_number' => [
                Rule::requiredIf($type === PaymentMethod::TYPE_BANK_TRANSFER),
                'nullable',
                'string',
                'max:255',
            ],
            'qris_image' => [
                Rule::prohibitedIf($type !== PaymentMethod::TYPE_QRIS),
                Rule::requiredIf($paymentMethod === null && $type === PaymentMethod::TYPE_QRIS),
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'remove_qris_image' => [
                Rule::prohibitedIf(
                    $request->boolean('remove_qris_image')
                    && $request->boolean('is_active')
                    && ! $request->hasFile('qris_image')
                ),
                'nullable',
                'boolean',
            ],
            'is_active' => ['required', 'boolean'],
        ], [
            'account_name.required' => 'Enter the account holder name for bank transfers.',
            'account_number.required' => 'Enter the account number for bank transfers.',
            'qris_image.required' => 'Upload the QRIS payment image.',
        ]);
    }
}
