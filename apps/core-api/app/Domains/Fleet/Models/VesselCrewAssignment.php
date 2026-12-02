<?php

namespace App\Domains\Fleet\Models;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\MasterData\Models\Rank;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VesselCrewAssignment extends Model
{
    protected $fillable = [
        'vessel_id',
        'seafarer_id',
        'rank_id',
        'sign_on_date',
        'expected_relief_date',
        'sign_off_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'sign_on_date' => 'date:Y-m-d',
            'expected_relief_date' => 'date:Y-m-d',
            'sign_off_date' => 'date:Y-m-d',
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

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }
}
