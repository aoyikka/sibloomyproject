<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class OrderItemComponent extends Model
{
    protected $fillable = [
        'order_item_id',
        'flower_id',
        'flower_name',
        'stems_per_unit',
    ];

    protected function casts(): array
    {
        return [
            'stems_per_unit' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (OrderItemComponent $component): void {
            if (
                ! $component->isDirty('flower_id')
                || ! Flower::query()
                    ->whereKey($component->flower_id)
                    ->where('is_active', false)
                    ->exists()
            ) {
                return;
            }

            throw ValidationException::withMessages([
                'flower_id' => 'Inactive flowers cannot be added to new orders or bouquet components.',
            ]);
        });
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function flower(): BelongsTo
    {
        return $this->belongsTo(Flower::class);
    }
}
