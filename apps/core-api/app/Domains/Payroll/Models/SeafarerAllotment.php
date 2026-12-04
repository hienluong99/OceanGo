<?php

namespace App\Domains\Payroll\Models;

use App\Domains\Crewing\Models\Seafarer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeafarerAllotment extends Model
{
    protected $fillable = [
        'seafarer_id',
        'beneficiary_name',
        'bank_name',
        'account_number',
        'swift_code',
        'percentage',
        'fixed_amount',
        'currency_code',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'percentage' => 'float',
            'fixed_amount' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function seafarer(): BelongsTo
    {
        return $this->belongsTo(Seafarer::class);
    }
}
