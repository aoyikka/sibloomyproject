<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function flower(): BelongsTo
    {
        return $this->belongsTo(Flower::class);
    }
}
