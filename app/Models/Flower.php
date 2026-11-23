<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Flower extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price_per_stem',
        'stock',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_per_stem' => 'decimal:2',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function productIngredients(): HasMany
    {
        return $this->hasMany(ProductIngredient::class);
    }

    public function orderItemComponents(): HasMany
    {
        return $this->hasMany(OrderItemComponent::class);
    }

    public function inventoryAdjustments(): HasMany
    {
        return $this->hasMany(InventoryAdjustment::class);
    }
}
