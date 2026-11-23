<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BouquetCapacitySetting extends Model
{
    public const KEY_DEFAULT = 'default';

    protected $primaryKey = 'setting_key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'setting_key',
        'default_capacity',
    ];

    protected function casts(): array
    {
        return [
            'default_capacity' => 'integer',
        ];
    }
}
