<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryAdjustment extends Model
{
    public const TYPE_ADDITION = 'addition';
    public const TYPE_REDUCTION = 'reduction';

    protected $fillable = [
        'flower_id',
        'adjustment_type',
        'quantity',
        'reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function flower(): BelongsTo
    {
        return $this->belongsTo(Flower::class);
    }
}
