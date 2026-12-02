<?php

namespace App\Domains\Crewing\Models;

use App\Domains\MasterData\Models\CertificateType;
use App\Domains\MasterData\Models\Country;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeafarerCertificate extends Model
{
    protected $fillable = [
        'seafarer_id',
        'certificate_type_id',
        'certificate_number',
        'issuing_country_iso2',
        'issuing_authority',
        'issue_date',
        'expiry_date',
        'is_lifetime',
        's3_key',
        'file_name',
        'mime_type',
        'file_size',
        'version',
        'is_current',
        'replaced_by_id',
        'status',
        'verified_at',
        'verified_by',
    ];

    protected $appends = ['days_remaining', 'alert_level'];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date:Y-m-d',
            'expiry_date' => 'date:Y-m-d',
            'is_lifetime' => 'boolean',
            'is_current' => 'boolean',
            'version' => 'integer',
            'file_size' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function getDaysRemainingAttribute(): ?int
    {
        if ($this->is_lifetime || ! $this->expiry_date) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->expiry_date->startOfDay(), false);
    }

    public function getAlertLevelAttribute(): string
    {
        $days = $this->days_remaining;
        if ($days === null) {
            return 'green';
        }
        if ($days <= 30) {
            return 'red';
        }
        if ($days <= 90) {
            return 'amber';
        }

        return 'green';
    }

    public function seafarer(): BelongsTo
    {
        return $this->belongsTo(Seafarer::class);
    }

    public function certificateType(): BelongsTo
    {
        return $this->belongsTo(CertificateType::class);
    }

    public function issuingCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'issuing_country_iso2', 'iso2');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
