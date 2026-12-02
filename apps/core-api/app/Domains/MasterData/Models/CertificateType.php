<?php

namespace App\Domains\MasterData\Models;

use Illuminate\Database\Eloquent\Model;

class CertificateType extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category',
        'stcw_regulation',
        'is_mandatory_all',
        'default_validity_months',
        'alert_days_before',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_mandatory_all' => 'boolean',
            'default_validity_months' => 'integer',
            'alert_days_before' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
