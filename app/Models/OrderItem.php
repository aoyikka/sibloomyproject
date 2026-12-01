<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class OrderItem extends Model
{
    public const TYPE_READY_MADE = 'ready_made';
    public const TYPE_DIY = 'diy';
    public const TYPE_FLOWER_STEM = 'flower_stem';

    protected $fillable = [
        'order_id',
        'item_type',
        'product_id',
        'item_name',
        'quantity',
        'unit_price',
        'subtotal',
        'diy_additional_fee',
        'customer_note',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'diy_additional_fee' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (OrderItem $item): void {
            if (
                $item->item_type !== self::TYPE_READY_MADE
                || $item->product_id === null
                || (! $item->isDirty('product_id') && ! $item->isDirty('item_type'))
            ) {
                return;
            }

            if (! Product::active()->whereKey($item->product_id)->exists()) {
                throw ValidationException::withMessages([
                    'product_id' => 'Inactive products cannot be added to new orders.',
                ]);
            }
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function components(): HasMany
    {
        return $this->hasMany(OrderItemComponent::class);
    }
}
