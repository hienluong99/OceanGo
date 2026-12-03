<?php

namespace App\Domains\Rotation\Models;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Fleet\Models\Vessel;
use App\Domains\MasterData\Models\Port;
use App\Domains\MasterData\Models\Rank;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeafarerContract extends Model
{
    protected $fillable = [
        'contract_number',
        'seafarer_id',
        'vessel_id',
        'rank_id',
        'contract_start_date',
        'duration_months',
        'contract_end_date',
        'basic_wage',
        'currency_code',
        'repatriation_port_unlocode',
        'cba_reference',
        'status',
        'signed_at',
    ];

    protected function casts(): array
    {
        return [
            'contract_start_date' => 'date:Y-m-d',
            'contract_end_date' => 'date:Y-m-d',
            'duration_months' => 'integer',
            'basic_wage' => 'float',
            'signed_at' => 'datetime',
        ];
    }

    public function seafarer(): BelongsTo
    {
        return $this->belongsTo(Seafarer::class);
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    public function repatriationPort(): BelongsTo
    {
        return $this->belongsTo(Port::class, 'repatriation_port_unlocode', 'unlocode');
    }
}
