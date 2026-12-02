<?php

namespace App\Domains\Crewing\Models;

use App\Domains\MasterData\Models\Country;
use App\Domains\MasterData\Models\Rank;
use App\Domains\MasterData\Models\VesselType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeafarerSeaService extends Model
{
    protected $fillable = [
        'seafarer_id',
        'vessel_name',
        'imo_number',
        'vessel_type_id',
        'rank_id',
        'flag_iso2',
        'gross_tonnage',
        'engine_kw',
        'sign_on_date',
        'sign_off_date',
        'sign_off_reason',
        'company_name',
    ];

    protected $appends = ['duration_days'];

    protected function casts(): array
    {
        return [
            'sign_on_date' => 'date:Y-m-d',
            'sign_off_date' => 'date:Y-m-d',
            'gross_tonnage' => 'integer',
            'engine_kw' => 'integer',
        ];
    }

    public function getDurationDaysAttribute(): int
    {
        $end = $this->sign_off_date ?? now();

        return max(0, (int) $this->sign_on_date->diffInDays($end));
    }

    public function seafarer(): BelongsTo
    {
        return $this->belongsTo(Seafarer::class);
    }

    public function vesselType(): BelongsTo
    {
        return $this->belongsTo(VesselType::class);
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    public function flag(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'flag_iso2', 'iso2');
    }
}
