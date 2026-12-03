<?php

namespace App\Domains\Rotation\Services;

use App\Domains\MasterData\Models\Rank;
use App\Domains\Rotation\Models\CrewRotation;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class RotationSafetyService
{
    /**
     * Key officer pairs that must not be relieved simultaneously on the same vessel.
     *
     * @var array<string, string>
     */
    private const KEY_PAIRS = [
        'MST' => 'CO',
        'CO' => 'MST',
        'CE' => '2E',
        '2E' => 'CE',
    ];

    private const MIN_HANDOVER_GAP_DAYS = 3;

    public function assertNoSimultaneousKeyRelief(
        int $vesselId,
        Rank $rank,
        Carbon $plannedDate,
        ?int $ignoreRotationId = null
    ): void {
        $partnerCode = self::KEY_PAIRS[$rank->code] ?? null;
        if (! $partnerCode) {
            return;
        }

        $partnerRank = Rank::where('code', $partnerCode)->first();
        if (! $partnerRank) {
            return;
        }

        $windowStart = $plannedDate->copy()->subDays(self::MIN_HANDOVER_GAP_DAYS)->toDateString();
        $windowEnd = $plannedDate->copy()->addDays(self::MIN_HANDOVER_GAP_DAYS)->toDateString();

        $conflict = CrewRotation::query()
            ->where('vessel_id', $vesselId)
            ->where('rank_id', $partnerRank->id)
            ->whereIn('status', ['draft', 'approved'])
            ->when($ignoreRotationId, fn ($q) => $q->where('id', '!=', $ignoreRotationId))
            ->whereBetween('planned_date', [$windowStart, $windowEnd])
            ->first();

        if ($conflict) {
            throw ValidationException::withMessages([
                'planned_date' => [
                    "Safety Rule Violation: Cannot schedule {$rank->code} relief within "
                    .self::MIN_HANDOVER_GAP_DAYS
                    ." days of {$partnerCode} relief ({$conflict->rotation_code} on {$conflict->planned_date->toDateString()}).",
                ],
            ]);
        }
    }
}
