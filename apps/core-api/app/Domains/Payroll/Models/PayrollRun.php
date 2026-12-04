<?php

namespace App\Domains\Payroll\Models;

use App\Domains\Fleet\Models\Vessel;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRun extends Model
{
    protected $fillable = [
        'run_code',
        'vessel_id',
        'period_month',
        'war_risk_days',
        'currency_code',
        'total_gross',
        'total_allotments',
        'total_deductions',
        'total_net_onboard',
        'status',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'war_risk_days' => 'integer',
            'total_gross' => 'float',
            'total_allotments' => 'float',
            'total_deductions' => 'float',
            'total_net_onboard' => 'float',
            'approved_at' => 'datetime',
        ];
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
