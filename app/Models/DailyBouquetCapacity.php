<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyBouquetCapacity extends Model
{
    protected $fillable = [
        'capacity_date',
        'capacity',
    ];

    protected function casts(): array
    {
        return [
            'capacity_date' => 'date',
            'capacity' => 'integer',
        ];
    }
}
