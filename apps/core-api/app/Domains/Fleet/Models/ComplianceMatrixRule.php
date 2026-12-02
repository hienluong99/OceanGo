<?php

namespace App\Domains\Fleet\Models;

use App\Domains\MasterData\Models\CertificateType;
use App\Domains\MasterData\Models\Country;
use App\Domains\MasterData\Models\Rank;
use App\Domains\MasterData\Models\VesselType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplianceMatrixRule extends Model
{
    protected $fillable = [
        'name',
        'vessel_type_id',
        'flag_iso2',
        'rank_id',
        'min_gt',
        'min_engine_kw',
        'certificate_type_id',
        'min_validity_days_on_join',
        'is_mandatory',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_gt' => 'integer',
            'min_engine_kw' => 'integer',
            'min_validity_days_on_join' => 'integer',
            'is_mandatory' => 'boolean',
            'is_active' => 'boolean',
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

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    public function certificateType(): BelongsTo
    {
        return $this->belongsTo(CertificateType::class);
    }
}
