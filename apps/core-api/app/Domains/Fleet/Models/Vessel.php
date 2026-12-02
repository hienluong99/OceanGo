<?php

namespace App\Domains\Fleet\Models;

use App\Domains\MasterData\Models\Country;
use App\Domains\MasterData\Models\VesselType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vessel extends Model
{
    protected $fillable = [
        'imo_number',
        'mmsi',
        'call_sign',
        'name',
        'vessel_type_id',
        'flag_iso2',
        'class_society',
        'year_built',
        'dwt',
        'gross_tonnage',
        'net_tonnage',
        'main_engine_kw',
        'main_engine_model',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'year_built' => 'integer',
            'dwt' => 'integer',
            'gross_tonnage' => 'integer',
            'net_tonnage' => 'integer',
            'main_engine_kw' => 'integer',
        ];
    }

    public function vesselType(): BelongsTo
    {
        return $this->belongsTo(VesselType::class);
    }

    public function flag(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'flag_iso2', 'iso2');
    }

    public function statutoryCertificates(): HasMany
    {
        return $this->hasMany(VesselStatutoryCertificate::class)->orderBy('expiry_date');
    }

    public function safeMannings(): HasMany
    {
        return $this->hasMany(VesselSafeManning::class);
    }

    public function crewAssignments(): HasMany
    {
        return $this->hasMany(VesselCrewAssignment::class);
    }

    public function onboardAssignments(): HasMany
    {
        return $this->hasMany(VesselCrewAssignment::class)->where('status', 'onboard');
    }
}
