<?php

namespace App\Domains\Payroll\Models;

use App\Domains\MasterData\Models\Rank;
use App\Domains\MasterData\Models\VesselType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WageScale extends Model
{
    protected $fillable = [
        'name',
        'rank_id',
        'vessel_type_id',
        'basic_wage',
        'fixed_overtime',
        'leave_pay',
        'seniority_allowance',
        'tanker_allowance',
        'currency_code',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'basic_wage' => 'float',
            'fixed_overtime' => 'float',
            'leave_pay' => 'float',
            'seniority_allowance' => 'float',
            'tanker_allowance' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    public function vesselType(): BelongsTo
    {
        return $this->belongsTo(VesselType::class);
    }
}
