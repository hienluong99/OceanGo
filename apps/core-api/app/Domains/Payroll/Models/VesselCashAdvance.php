<?php

namespace App\Domains\Payroll\Models;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Fleet\Models\Vessel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VesselCashAdvance extends Model
{
    protected $fillable = [
        'vessel_id',
        'seafarer_id',
        'period_month',
        'type',
        'description',
        'amount',
        'currency_code',
        'transaction_date',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'transaction_date' => 'date:Y-m-d',
        ];
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function seafarer(): BelongsTo
    {
        return $this->belongsTo(Seafarer::class);
    }
}
