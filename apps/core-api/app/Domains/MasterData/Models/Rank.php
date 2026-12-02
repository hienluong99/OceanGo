<?php

namespace App\Domains\MasterData\Models;

use Illuminate\Database\Eloquent\Model;

class Rank extends Model
{
    protected $fillable = [
        'code',
        'name',
        'department',
        'level',
        'is_officer',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_officer' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
