<?php

namespace App\Domains\Fleet\Models;

use App\Domains\MasterData\Models\Rank;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VesselSafeManning extends Model
{
    protected $fillable = [
        'vessel_id',
        'rank_id',
        'min_required_count',
        'target_complement_count',
        'is_mandatory',
    ];

    protected function casts(): array
    {
        return [
            'min_required_count' => 'integer',
            'target_complement_count' => 'integer',
            'is_mandatory' => 'boolean',
        ];
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }
}
