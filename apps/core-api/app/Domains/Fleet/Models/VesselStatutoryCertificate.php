<?php

namespace App\Domains\Fleet\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VesselStatutoryCertificate extends Model
{
    protected $fillable = [
        'vessel_id',
        'code',
        'name',
        'certificate_number',
        'issuing_authority',
        'issue_date',
        'expiry_date',
        'next_survey_date',
        'survey_type',
    ];

    protected $appends = ['days_remaining', 'alert_level'];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date:Y-m-d',
            'expiry_date' => 'date:Y-m-d',
            'next_survey_date' => 'date:Y-m-d',
        ];
    }

    public function getDaysRemainingAttribute(): ?int
    {
        if (! $this->expiry_date) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->expiry_date->startOfDay(), false);
    }

    public function getAlertLevelAttribute(): string
    {
        $days = $this->days_remaining;
        if ($days === null || $days > 60) {
            return 'green';
        }
        if ($days <= 0) {
            return 'red';
        }

        return 'amber';
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }
}
