<?php

namespace App\Domains\MasterData\Models;

use Illuminate\Database\Eloquent\Model;

class VesselType extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category',
        'requires_tanker_endorsement',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'requires_tanker_endorsement' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
