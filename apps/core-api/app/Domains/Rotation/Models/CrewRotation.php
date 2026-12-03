<?php

namespace App\Domains\Rotation\Models;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Fleet\Models\Vessel;
use App\Domains\MasterData\Models\Port;
use App\Domains\MasterData\Models\Rank;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrewRotation extends Model
{
    protected $fillable = [
        'rotation_code',
        'vessel_id',
        'rank_id',
        'port_unlocode',
        'planned_date',
        'joining_seafarer_id',
        'off_signing_seafarer_id',
        'sea_contract_id',
        'port_agent_name',
        'port_agent_contact',
        'flight_reference',
        'ok_to_board_status',
        'visa_status',
        'status',
        'approved_by',
        'approved_at',
        'executed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'planned_date' => 'date:Y-m-d',
            'approved_at' => 'datetime',
            'executed_at' => 'datetime',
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

    public function port(): BelongsTo
    {
        return $this->belongsTo(Port::class, 'port_unlocode', 'unlocode');
    }

    public function joiningSeafarer(): BelongsTo
    {
        return $this->belongsTo(Seafarer::class, 'joining_seafarer_id');
    }

    public function offSigningSeafarer(): BelongsTo
    {
        return $this->belongsTo(Seafarer::class, 'off_signing_seafarer_id');
    }

    public function seaContract(): BelongsTo
    {
        return $this->belongsTo(SeafarerContract::class, 'sea_contract_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(CrewChangeChecklist::class)->orderBy('id');
    }
}
