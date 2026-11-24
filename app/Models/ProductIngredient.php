<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class ProductIngredient extends Model
{
    protected $fillable = [
        'product_id',
        'flower_id',
        'stems_required',
    ];

    protected function casts(): array
    {
        return [
            'stems_required' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ProductIngredient $ingredient): void {
            if (
                ! $ingredient->isDirty('flower_id')
                || ! Flower::query()
                    ->whereKey($ingredient->flower_id)
                    ->where('is_active', false)
                    ->exists()
            ) {
                return;
            }

            throw ValidationException::withMessages([
                'flower_id' => 'Inactive flowers cannot be added to new bouquet compositions.',
            ]);
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function flower(): BelongsTo
    {
        return $this->belongsTo(Flower::class);
    }
}
