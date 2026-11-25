<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    public const COLORS = [
        'pink' => 'Pink',
        'red' => 'Red',
        'white' => 'White',
        'yellow' => 'Yellow',
        'orange' => 'Orange',
        'purple' => 'Purple',
        'blue' => 'Blue',
        'green' => 'Green',
        'peach' => 'Peach',
        'mixed' => 'Mixed',
    ];

    protected $fillable = [
        'name',
        'description',
        'price',
        'image',
        'is_active',
        'primary_color',
        'secondary_colors',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'secondary_colors' => 'array',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(ProductIngredient::class);
    }

    public function occasions(): BelongsToMany
    {
        return $this->belongsToMany(Occasion::class)
            ->withTimestamps();
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
