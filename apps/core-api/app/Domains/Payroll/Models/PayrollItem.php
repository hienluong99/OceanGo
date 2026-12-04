<?php

namespace App\Domains\Payroll\Models;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\MasterData\Models\Rank;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollItem extends Model
{
    protected $fillable = [
        'payroll_run_id',
        'seafarer_id',
        'rank_id',
        'days_onboard',
        'days_in_month',
        'pro_rata_basic',
        'pro_rata_fot',
        'leave_pay',
        'allowances',
        'war_risk_days',
        'war_risk_bonus',
        'gross_pay',
        'allotment_deduction',
        'ctm_deduction',
        'slop_chest_deduction',
        'net_payable_onboard',
    ];

    protected function casts(): array
    {
        return [
            'days_onboard' => 'integer',
            'days_in_month' => 'integer',
            'pro_rata_basic' => 'float',
            'pro_rata_fot' => 'float',
            'leave_pay' => 'float',
            'allowances' => 'float',
            'war_risk_days' => 'integer',
            'war_risk_bonus' => 'float',
            'gross_pay' => 'float',
            'allotment_deduction' => 'float',
            'ctm_deduction' => 'float',
            'slop_chest_deduction' => 'float',
            'net_payable_onboard' => 'float',
        ];
    }

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class);
    }

    public function seafarer(): BelongsTo
    {
        return $this->belongsTo(Seafarer::class);
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }
}
