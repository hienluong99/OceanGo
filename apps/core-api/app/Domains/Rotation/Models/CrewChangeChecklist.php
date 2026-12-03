<?php

namespace App\Domains\Rotation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrewChangeChecklist extends Model
{
    protected $fillable = [
        'crew_rotation_id',
        'item_code',
        'title',
        'is_completed',
        'completed_at',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function rotation(): BelongsTo
    {
        return $this->belongsTo(CrewRotation::class, 'crew_rotation_id');
    }
}
