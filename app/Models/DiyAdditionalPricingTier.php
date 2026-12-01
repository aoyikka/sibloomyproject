<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiyAdditionalPricingTier extends Model
{
    protected $fillable = [
        'maximum_stem_count',
        'additional_fee',
    ];

    protected function casts(): array
    {
        return [
            'maximum_stem_count' => 'integer',
            'additional_fee' => 'decimal:2',
        ];
    }
}
