<?php

namespace App\Domains\Fleet\Services;

use App\Domains\Fleet\Models\Vessel;

class FleetReadinessService
{
    public function evaluateVessel(Vessel $vessel): array
    {
        $vessel->loadMissing([
            'vesselType:id,code,name,requires_tanker_endorsement',
            'flag:iso2,name',
            'safeMannings.rank:id,code,name,department,sort_order',
            'onboardAssignments.seafarer:id,seafarer_code,first_name,last_name,nationality_iso2',
            'onboardAssignments.rank:id,code,name',
            'statutoryCertificates',
        ]);

        $onboardByRank = $vessel->onboardAssignments->groupBy('rank_id');

        $manningRows = [];
        $minRequiredTotal = 0;
        $targetTotal = 0;
        $onboardTotal = $vessel->onboardAssignments->count();
        $shortfallTotal = 0;

        $sortedMannings = $vessel->safeMannings->sortBy(fn ($m) => $m->rank?->sort_order ?? 999);

        foreach ($sortedMannings as $m) {
            $onboardCount = $onboardByRank->get($m->rank_id, collect())->count();
            $shortfall = $m->is_mandatory ? max(0, $m->min_required_count - $onboardCount) : 0;

            $minRequiredTotal += $m->min_required_count;
            $targetTotal += $m->target_complement_count;
            $shortfallTotal += $shortfall;

            $manningRows[] = [
                'rank_id' => $m->rank_id,
                'rank_code' => $m->rank?->code,
                'rank_name' => $m->rank?->name,
                'department' => $m->rank?->department,
                'min_required_count' => $m->min_required_count,
                'target_complement_count' => $m->target_complement_count,
                'onboard_count' => $onboardCount,
                'shortfall' => $shortfall,
                'is_satisfied' => $shortfall === 0,
            ];
        }

        $expiredStatutory = $vessel->statutoryCertificates
            ->filter(fn ($c) => $c->days_remaining !== null && $c->days_remaining < 0)
            ->count();

        $expiringStatutory = $vessel->statutoryCertificates
            ->filter(fn ($c) => $c->days_remaining !== null && $c->days_remaining >= 0 && $c->days_remaining <= 60)
            ->count();

        $isSafeToSail = $vessel->status === 'active'
            && $minRequiredTotal > 0
            && $shortfallTotal === 0
            && $expiredStatutory === 0;

        return [
            'vessel_id' => $vessel->id,
            'imo_number' => $vessel->imo_number,
            'name' => $vessel->name,
            'status' => $vessel->status,
            'flag_iso2' => $vessel->flag_iso2,
            'vessel_type' => $vessel->vesselType,
            'gross_tonnage' => $vessel->gross_tonnage,
            'dwt' => $vessel->dwt,
            'main_engine_kw' => $vessel->main_engine_kw,
            'is_safe_to_sail' => $isSafeToSail,
            'min_required_total' => $minRequiredTotal,
            'target_complement_total' => $targetTotal,
            'onboard_total' => $onboardTotal,
            'shortfall_total' => $shortfallTotal,
            'expired_statutory_count' => $expiredStatutory,
            'expiring_statutory_count' => $expiringStatutory,
            'manning_breakdown' => $manningRows,
        ];
    }
}
