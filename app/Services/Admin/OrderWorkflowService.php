<?php

namespace App\Services\Admin;

use App\Models\Flower;
use App\Models\InventoryAdjustment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OrderWorkflowService
{
    public function confirm(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = $this->lockOrder($order);
            $this->ensureStatus($order, Order::STATUS_PENDING_CONFIRMATION);
            $this->ensureStockNotDeducted($order);

            $payments = $order->payments()->lockForUpdate()->get();
            if ($payments->count() !== 1) {
                $this->fail('payment', 'This order must have exactly one payment record before it can be confirmed.');
            }

            $payment = $payments->first();
            if (
                $payment->status !== Payment::STATUS_PENDING
                || $payment->verified_at !== null
                || $payment->proof_image === null
                || ! Storage::disk('public')->exists($payment->proof_image)
                || (float) $payment->amount <= 0
                || number_format((float) $payment->amount, 2, '.', '') !== number_format((float) $order->total, 2, '.', '')
            ) {
                $this->fail('payment', 'The payment is incomplete or inconsistent. Check its proof, amount, and status before confirming.');
            }

            $payment->status = Payment::STATUS_VERIFIED;
            $payment->verified_at = now();
            $payment->save();

            $this->saveStatusTransition($order, Order::STATUS_CONFIRMED);
        });
    }

    public function reject(Order $order, string $reason): void
    {
        DB::transaction(function () use ($order, $reason): void {
            $order = $this->lockOrder($order);
            $this->ensureStatus($order, Order::STATUS_PENDING_CONFIRMATION);
            $this->ensureStockNotDeducted($order);

            $payments = $order->payments()->lockForUpdate()->get();
            if ($payments->contains(fn (Payment $payment) => $payment->status === Payment::STATUS_VERIFIED)) {
                $this->fail('payment', 'This pending order has a verified payment and requires reconciliation before rejection.');
            }

            foreach ($payments as $payment) {
                if ($payment->status === Payment::STATUS_PENDING) {
                    $payment->status = Payment::STATUS_REJECTED;
                    $payment->verified_at = null;
                    $payment->save();
                }
            }

            $order->rejection_reason = $reason;
            $this->saveStatusTransition($order, Order::STATUS_CANCELLED);
        });
    }

    public function startProcessing(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = $this->lockOrder($order);
            $this->ensureStatus($order, Order::STATUS_CONFIRMED);
            $this->ensureStockNotDeducted($order);

            $payments = $order->payments()->lockForUpdate()->get();
            if (
                $payments->count() !== 1
                || $payments->first()->status !== Payment::STATUS_VERIFIED
                || $payments->first()->verified_at === null
            ) {
                $this->fail('payment', 'Only orders with one verified payment can start processing.');
            }

            $this->deductInventory($order);

            $order->stock_deducted_at = now();
            $this->saveStatusTransition($order, Order::STATUS_PROCESSING);
        });
    }

    public function markReadyForPickup(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = $this->lockOrder($order);
            $this->ensureStatus($order, Order::STATUS_PROCESSING);

            if ($order->stock_deducted_at === null) {
                $this->fail('status', 'Inventory must be deducted before an order can be marked ready for pickup.');
            }

            $this->saveStatusTransition($order, Order::STATUS_READY_FOR_PICKUP);
        });
    }

    public function complete(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = $this->lockOrder($order);
            $this->ensureStatus($order, Order::STATUS_READY_FOR_PICKUP);

            if ($order->stock_deducted_at === null) {
                $this->fail('status', 'An order without a recorded inventory deduction cannot be completed.');
            }

            $this->saveStatusTransition($order, Order::STATUS_COMPLETED);
        });
    }

    private function lockOrder(Order $order): Order
    {
        return Order::query()
            ->whereKey($order->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function ensureStatus(Order $order, string $expected): void
    {
        if ($order->status !== $expected) {
            $this->fail('status', 'This order cannot make that status transition.');
        }
    }

    private function ensureStockNotDeducted(Order $order): void
    {
        if ($order->stock_deducted_at !== null) {
            $this->fail('status', 'Inventory has already been deducted for this order.');
        }
    }

    private function saveStatusTransition(Order $order, string $status): void
    {
        $order->status = $status;
        $order->save();
        $order->statusHistory()->create([
            'status' => $status,
            'reached_at' => now(),
        ]);
    }

    private function deductInventory(Order $order): void
    {
        $items = $order->items()
            ->orderBy('id')
            ->lockForUpdate()
            ->with(['components' => fn ($query) => $query->orderBy('flower_id')->lockForUpdate()])
            ->get();

        if ($items->isEmpty()) {
            $this->fail('items', 'An order without items cannot be processed.');
        }

        $requiredByFlower = [];
        foreach ($items as $item) {
            if (! in_array($item->item_type, [
                OrderItem::TYPE_READY_MADE,
                OrderItem::TYPE_DIY,
                OrderItem::TYPE_FLOWER_STEM,
            ], true) || $item->quantity < 1 || $item->components->isEmpty()) {
                $this->fail('items', 'An order item has an unsupported type or incomplete flower composition.');
            }

            if ($item->item_type === OrderItem::TYPE_FLOWER_STEM && $item->components->count() !== 1) {
                $this->fail('items', 'Each individual flower order item must reference exactly one flower.');
            }

            foreach ($item->components as $component) {
                if ($component->stems_per_unit < 1) {
                    $this->fail('items', 'An order component has an invalid stem quantity.');
                }
                if ($item->quantity > intdiv(PHP_INT_MAX, $component->stems_per_unit)) {
                    $this->fail('items', 'A required flower quantity exceeds the supported range.');
                }

                $required = $item->quantity * $component->stems_per_unit;
                $currentRequired = $requiredByFlower[$component->flower_id] ?? 0;
                if ($required > PHP_INT_MAX - $currentRequired) {
                    $this->fail('items', 'A required flower quantity exceeds the supported range.');
                }
                $requiredByFlower[$component->flower_id] = $currentRequired + $required;
            }
        }

        $flowers = Flower::query()
            ->whereIn('id', array_keys($requiredByFlower))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($flowers->count() !== count($requiredByFlower)) {
            $this->fail('items', 'An order references a flower that no longer exists.');
        }

        $insufficientStock = [];
        foreach ($requiredByFlower as $flowerId => $required) {
            $flower = $flowers->get($flowerId);
            if ($required > $flower->stock) {
                $insufficientStock[] = "{$flower->name}: required {$required} stems, current stock {$flower->stock}.";
            }
        }

        if ($insufficientStock !== []) {
            throw ValidationException::withMessages([
                'stock' => array_merge(
                    ['Insufficient flower stock. No inventory was deducted and processing was not started.'],
                    $insufficientStock,
                ),
            ]);
        }

        foreach ($requiredByFlower as $flowerId => $required) {
            $flower = $flowers->get($flowerId);
            $flower->stock -= $required;
            $flower->save();

            InventoryAdjustment::create([
                'flower_id' => $flowerId,
                'adjustment_type' => InventoryAdjustment::TYPE_REDUCTION,
                'quantity' => $required,
                'reason' => 'Other',
                'notes' => "Stock deducted for order {$order->order_code} processing.",
            ]);
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
