<?php

namespace App\Domains\Fleet\Services;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Fleet\Models\ComplianceMatrixRule;
use App\Domains\Fleet\Models\Vessel;
use App\Domains\MasterData\Models\CertificateType;
use App\Domains\MasterData\Models\Rank;

class ComplianceMatrixService
{
    public function evaluate(Seafarer $seafarer, Vessel $vessel, Rank $rank): array
    {
        $seafarer->loadMissing('currentCertificates.certificateType');

        // 1. Collect matching matrix rules
        $rules = ComplianceMatrixRule::query()
            ->with('certificateType')
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('vessel_type_id')->orWhere('vessel_type_id', $vessel->vessel_type_id))
            ->where(fn ($q) => $q->whereNull('flag_iso2')->orWhere('flag_iso2', $vessel->flag_iso2))
            ->where(fn ($q) => $q->whereNull('rank_id')->orWhere('rank_id', $rank->id))
            ->where('min_gt', '<=', $vessel->gross_tonnage)
            ->where('min_engine_kw', '<=', $vessel->main_engine_kw)
            ->get();

        // Build map keyed by certificate_type_id (keep strictest min_validity_days_on_join)
        $requiredMap = [];

        // Baseline universal STCW / MLC certificates
        $universalCerts = CertificateType::where('is_active', true)
            ->where('is_mandatory_all', true)
            ->get();

        foreach ($universalCerts as $ct) {
            $requiredMap[$ct->id] = [
                'certificate_type' => $ct,
                'min_validity_days_on_join' => 90,
                'is_mandatory' => true,
                'rule_name' => 'Universal STCW / MLC Baseline',
            ];
        }

        foreach ($rules as $rule) {
            $ct = $rule->certificateType;
            if (! $ct) {
                continue;
            }

            // STCW Reg I/10: Flag State Endorsement is not required if seafarer nationality matches vessel flag
            if ($ct->code === 'FLAG_ENDORSEMENT' && $seafarer->nationality_iso2 === $vessel->flag_iso2) {
                continue;
            }

            $existing = $requiredMap[$ct->id] ?? null;
            if (! $existing || $rule->min_validity_days_on_join > $existing['min_validity_days_on_join']) {
                $requiredMap[$ct->id] = [
                    'certificate_type' => $ct,
                    'min_validity_days_on_join' => $rule->min_validity_days_on_join,
                    'is_mandatory' => $rule->is_mandatory || ($existing['is_mandatory'] ?? false),
                    'rule_name' => $rule->name,
                ];
            }
        }

        // Index seafarer's active certificates by certificate_type_id
        $heldByType = $seafarer->currentCertificates->groupBy('certificate_type_id');

        $results = [];
        $mandatoryTotal = 0;
        $mandatoryPassed = 0;

        foreach ($requiredMap as $typeId => $req) {
            /** @var CertificateType $ct */
            $ct = $req['certificate_type'];
            $minDays = $req['min_validity_days_on_join'];
            $isMandatory = $req['is_mandatory'];

            if ($isMandatory) {
                $mandatoryTotal++;
            }

            $candidates = $heldByType->get($typeId, collect());
            // For Flag Endorsement, prefer one issued by the vessel's Flag State
            $cert = $ct->code === 'FLAG_ENDORSEMENT'
                ? ($candidates->firstWhere('issuing_country_iso2', $vessel->flag_iso2) ?? $candidates->first())
                : $candidates->first();

            $status = 'satisfied';
            $reason = 'Valid and meets minimum joining validity';

            if (! $cert) {
                $status = 'missing';
                $reason = 'Certificate not found in seafarer profile';
            } elseif ($ct->code === 'FLAG_ENDORSEMENT' && $cert->issuing_country_iso2 && $cert->issuing_country_iso2 !== $vessel->flag_iso2) {
                $status = 'missing';
                $reason = "Endorsement held is for {$cert->issuing_country_iso2}, requires {$vessel->flag_iso2} Flag Endorsement";
            } elseif (! $cert->is_lifetime && $cert->days_remaining !== null) {
                if ($cert->days_remaining < 0) {
                    $status = 'expired';
                    $reason = 'Expired '.abs($cert->days_remaining).' days ago';
                } elseif ($cert->days_remaining < $minDays) {
                    $status = 'insufficient_validity';
                    $reason = "Only {$cert->days_remaining} days left (requires >= {$minDays} days on joining)";
                }
            }

            if ($isMandatory && $status === 'satisfied') {
                $mandatoryPassed++;
            }

            $results[] = [
                'certificate_type_id' => $ct->id,
                'code' => $ct->code,
                'name' => $ct->name,
                'stcw_regulation' => $ct->stcw_regulation,
                'is_mandatory' => $isMandatory,
                'rule_name' => $req['rule_name'],
                'min_validity_days_on_join' => $minDays,
                'status' => $status, // satisfied, insufficient_validity, expired, missing
                'reason' => $reason,
                'held_certificate_number' => $cert?->certificate_number,
                'held_expiry_date' => $cert?->is_lifetime ? 'Lifetime' : $cert?->expiry_date?->toDateString(),
                'days_remaining' => $cert?->days_remaining,
            ];
        }

        $score = $mandatoryTotal > 0 ? (int) round(($mandatoryPassed / $mandatoryTotal) * 100) : 100;

        return [
            'is_compliant' => $mandatoryPassed === $mandatoryTotal,
            'score_percent' => $score,
            'mandatory_total' => $mandatoryTotal,
            'mandatory_passed' => $mandatoryPassed,
            'gaps_count' => $mandatoryTotal - $mandatoryPassed,
            'seafarer' => [
                'id' => $seafarer->id,
                'seafarer_code' => $seafarer->seafarer_code,
                'full_name' => $seafarer->full_name,
                'nationality_iso2' => $seafarer->nationality_iso2,
            ],
            'vessel' => [
                'id' => $vessel->id,
                'name' => $vessel->name,
                'imo_number' => $vessel->imo_number,
                'flag_iso2' => $vessel->flag_iso2,
                'gross_tonnage' => $vessel->gross_tonnage,
                'main_engine_kw' => $vessel->main_engine_kw,
            ],
            'rank' => [
                'id' => $rank->id,
                'code' => $rank->code,
                'name' => $rank->name,
            ],
            'requirements' => $results,
        ];
    }
}
