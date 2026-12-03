<?php

namespace App\Domains\Rotation\Services;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Fleet\Models\VesselCrewAssignment;
use App\Domains\Rotation\Models\CrewRotation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CrewChangeLifecycleService
{
    public function __construct(
        private readonly RotationSafetyService $safety
    ) {}

    public function createDefaultChecklist(CrewRotation $rotation): void
    {
        $items = [
            ['item_code' => 'STCW_COMPLIANCE', 'title' => 'Verify STCW Compliance Matrix & Flag Endorsement'],
            ['item_code' => 'SEA_CONTRACT', 'title' => 'Sign Seafarer Employment Agreement (MLC 2006)'],
            ['item_code' => 'VISA_IMMIGRATION', 'title' => 'Visa & Port Immigration Clearance'],
            ['item_code' => 'OK_TO_BOARD', 'title' => 'Issue Ok-to-Board (OTB) & Port Agent Notice'],
            ['item_code' => 'FLIGHT_BOOKING', 'title' => 'Confirm Marine Fare Flight Itinerary'],
        ];

        foreach ($items as $item) {
            $rotation->checklists()->create($item);
        }
    }

    public function approve(CrewRotation $rotation, User $approver): CrewRotation
    {
        if ($rotation->status !== 'draft') {
            throw ValidationException::withMessages([
                'status' => ["Only 'draft' rotations can be approved (current: {$rotation->status})."],
            ]);
        }

        $rotation->loadMissing('rank');
        $this->safety->assertNoSimultaneousKeyRelief(
            $rotation->vessel_id,
            $rotation->rank,
            $rotation->planned_date,
            $rotation->id
        );

        $rotation->update([
            'status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);

        return $rotation->fresh(['vessel', 'rank', 'joiningSeafarer', 'offSigningSeafarer', 'seaContract', 'checklists']);
    }

    public function executeSignOnOff(CrewRotation $rotation): CrewRotation
    {
        if ($rotation->status !== 'approved') {
            throw ValidationException::withMessages([
                'status' => ["Rotation must be 'approved' before executing Sign-On / Sign-Off."],
            ]);
        }

        return DB::transaction(function () use ($rotation) {
            $rotation->loadMissing(['vessel', 'rank', 'seaContract']);
            $signDate = $rotation->planned_date->toDateString();

            // 1. Handle Off-Signing Seafarer (Sign-Off + Auto-log Sea Service)
            if ($rotation->off_signing_seafarer_id) {
                $offSeafarer = Seafarer::lockForUpdate()->findOrFail($rotation->off_signing_seafarer_id);

                $activeAssignment = VesselCrewAssignment::where('vessel_id', $rotation->vessel_id)
                    ->where('seafarer_id', $offSeafarer->id)
                    ->where('status', 'onboard')
                    ->first();

                if ($activeAssignment) {
                    $activeAssignment->update([
                        'sign_off_date' => $signDate,
                        'status' => 'completed',
                    ]);

                    $offSeafarer->seaServices()->create([
                        'vessel_name' => $rotation->vessel->name,
                        'imo_number' => $rotation->vessel->imo_number,
                        'vessel_type_id' => $rotation->vessel->vessel_type_id,
                        'rank_id' => $activeAssignment->rank_id,
                        'flag_iso2' => $rotation->vessel->flag_iso2,
                        'gross_tonnage' => $rotation->vessel->gross_tonnage,
                        'engine_kw' => $rotation->vessel->main_engine_kw,
                        'sign_on_date' => $activeAssignment->sign_on_date->toDateString(),
                        'sign_off_date' => $signDate,
                        'sign_off_reason' => 'contract_completed',
                    ]);
                }

                $offSeafarer->update(['status' => 'on_leave']);

                $offSeafarer->contracts()
                    ->where('vessel_id', $rotation->vessel_id)
                    ->where('status', 'active')
                    ->update(['status' => 'completed']);
            }

            // 2. Handle Joining Seafarer (Sign-On)
            $joiningSeafarer = Seafarer::lockForUpdate()->findOrFail($rotation->joining_seafarer_id);

            $alreadyOnboard = VesselCrewAssignment::where('seafarer_id', $joiningSeafarer->id)
                ->where('status', 'onboard')
                ->exists();

            if ($alreadyOnboard) {
                throw ValidationException::withMessages([
                    'joining_seafarer_id' => ['Joining seafarer is already onboard an active vessel.'],
                ]);
            }

            $expectedRelief = $rotation->seaContract?->contract_end_date?->toDateString()
                ?? $rotation->planned_date->copy()->addMonths(6)->toDateString();

            VesselCrewAssignment::create([
                'vessel_id' => $rotation->vessel_id,
                'seafarer_id' => $joiningSeafarer->id,
                'rank_id' => $rotation->rank_id,
                'sign_on_date' => $signDate,
                'expected_relief_date' => $expectedRelief,
                'status' => 'onboard',
            ]);

            $joiningSeafarer->update([
                'status' => 'onboard',
                'rank_id' => $rotation->rank_id,
            ]);

            if ($rotation->seaContract) {
                $rotation->seaContract->update(['status' => 'active']);
            }

            $rotation->update([
                'status' => 'executed',
                'executed_at' => now(),
            ]);

            return $rotation->fresh(['vessel', 'rank', 'joiningSeafarer', 'offSigningSeafarer', 'seaContract', 'checklists']);
        });
    }
}
