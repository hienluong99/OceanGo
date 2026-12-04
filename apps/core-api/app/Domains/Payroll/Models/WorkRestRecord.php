<?php

namespace App\Domains\Payroll\Models;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Fleet\Models\Vessel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkRestRecord extends Model
{
    protected $fillable = [
        'vessel_id',
        'seafarer_id',
        'record_date',
        'slots',
        'total_rest_hours',
        'total_work_hours',
        'is_compliant',
        'violations',
        'corrective_action',
        'master_locked_at',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date:Y-m-d',
            'slots' => 'array',
            'total_rest_hours' => 'float',
            'total_work_hours' => 'float',
            'is_compliant' => 'boolean',
            'violations' => 'array',
            'master_locked_at' => 'datetime',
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
