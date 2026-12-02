<?php

namespace App\Domains\MasterData\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
{
    protected $fillable = [
        'iso2',
        'iso3',
        'name',
        'dial_code',
        'is_flag_state',
        'paris_mou_status',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_flag_state' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function ports(): HasMany
    {
        return $this->hasMany(Port::class, 'country_iso2', 'iso2');
    }
}
