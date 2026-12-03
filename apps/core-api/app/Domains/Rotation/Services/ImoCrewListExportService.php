<?php

namespace App\Domains\Rotation\Services;

use App\Domains\Fleet\Models\Vessel;

class ImoCrewListExportService
{
    public function buildFalForm5(Vessel $vessel): array
    {
        $vessel->loadMissing([
            'flag:iso2,name',
            'vesselType:id,code,name',
            'onboardAssignments.seafarer.nationality:iso2,name',
            'onboardAssignments.rank:id,code,name,sort_order',
        ]);

        $sorted = $vessel->onboardAssignments
            ->sortBy(fn ($a) => $a->rank?->sort_order ?? 999)
            ->values();

        $crewRows = [];
        foreach ($sorted as $idx => $assignment) {
            $sf = $assignment->seafarer;
            $crewRows[] = [
                'no' => $idx + 1,
                'family_name' => strtoupper($sf?->last_name ?? ''),
                'given_names' => $sf?->first_name ?? '',
                'rank' => $assignment->rank?->name ?? '',
                'rank_code' => $assignment->rank?->code ?? '',
                'nationality' => $sf?->nationality?->name ?? ($sf?->nationality_iso2 ?? ''),
                'date_of_birth' => $sf?->date_of_birth?->toDateString(),
                'seaman_book_number' => $sf?->seaman_book_number,
                'passport_number' => $sf?->passport_number,
                'sign_on_date' => $assignment->sign_on_date->toDateString(),
            ];
        }

        return [
            'form' => 'IMO FAL Form 5 — Crew List',
            'generated_at' => now()->toIso8601String(),
            'vessel' => [
                'name' => $vessel->name,
                'imo_number' => $vessel->imo_number,
                'call_sign' => $vessel->call_sign,
                'flag_state' => $vessel->flag?->name ?? $vessel->flag_iso2,
                'vessel_type' => $vessel->vesselType?->name,
            ],
            'crew_count' => count($crewRows),
            'crew' => $crewRows,
        ];
    }

    public function toCsv(Vessel $vessel): string
    {
        $payload = $this->buildFalForm5($vessel);

        $lines = [
            'IMO FAL Form 5 - Crew List',
            "Vessel: {$payload['vessel']['name']},IMO: {$payload['vessel']['imo_number']},Flag: {$payload['vessel']['flag_state']},Call Sign: {$payload['vessel']['call_sign']}",
            'No,Family Name,Given Names,Rank,Nationality,Date of Birth,Seaman Book No,Passport No,Sign-On Date',
        ];

        foreach ($payload['crew'] as $row) {
            $lines[] = implode(',', [
                $row['no'],
                '"'.str_replace('"', '""', (string) $row['family_name']).'"',
                '"'.str_replace('"', '""', (string) $row['given_names']).'"',
                '"'.str_replace('"', '""', (string) $row['rank']).'"',
                '"'.str_replace('"', '""', (string) $row['nationality']).'"',
                $row['date_of_birth'] ?? '',
                $row['seaman_book_number'] ?? '',
                $row['passport_number'] ?? '',
                $row['sign_on_date'] ?? '',
            ]);
        }

        return implode("\r\n", $lines)."\r\n";
    }
}
