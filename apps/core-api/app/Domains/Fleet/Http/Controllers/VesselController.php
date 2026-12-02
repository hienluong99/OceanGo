<?php

namespace App\Domains\Fleet\Http\Controllers;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Fleet\Models\Vessel;
use App\Domains\Fleet\Models\VesselCrewAssignment;
use App\Domains\Fleet\Models\VesselSafeManning;
use App\Domains\Fleet\Services\ComplianceMatrixService;
use App\Domains\Fleet\Services\FleetReadinessService;
use App\Domains\MasterData\Models\Rank;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VesselController extends Controller
{
    public function __construct(
        private readonly FleetReadinessService $readiness,
        private readonly ComplianceMatrixService $compliance,
    ) {}

    public function readiness(): JsonResponse
    {
        $vessels = Vessel::query()->orderBy('name')->get();
        $evaluations = $vessels->map(fn (Vessel $v) => $this->readiness->evaluateVessel($v));

        return response()->json([
            'data' => $evaluations,
            'summary' => [
                'total_vessels' => $evaluations->count(),
                'safe_to_sail' => $evaluations->where('is_safe_to_sail', true)->count(),
                'with_shortfalls' => $evaluations->where('shortfall_total', '>', 0)->count(),
                'total_shortfall_positions' => $evaluations->sum('shortfall_total'),
                'expired_statutory_certs' => $evaluations->sum('expired_statutory_count'),
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Vessel::query()->with(['vesselType:id,code,name,requires_tanker_endorsement', 'flag:iso2,name']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('imo_number', 'like', "%{$search}%")
                    ->orWhere('call_sign', 'like', "%{$search}%");
            });
        }

        return response()->json(['data' => $query->orderBy('name')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'imo_number' => ['required', 'digits:7', 'unique:vessels,imo_number'],
            'mmsi' => ['nullable', 'digits:9', 'unique:vessels,mmsi'],
            'call_sign' => ['nullable', 'string', 'max:16'],
            'name' => ['required', 'string', 'max:120'],
            'vessel_type_id' => ['required', 'integer', 'exists:vessel_types,id'],
            'flag_iso2' => ['required', 'string', 'size:2', 'exists:countries,iso2'],
            'class_society' => ['nullable', 'string', 'max:40'],
            'year_built' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'dwt' => ['required', 'integer', 'min:0'],
            'gross_tonnage' => ['required', 'integer', 'min:0'],
            'net_tonnage' => ['nullable', 'integer', 'min:0'],
            'main_engine_kw' => ['required', 'integer', 'min:0'],
            'main_engine_model' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'dry_dock', 'laid_up', 'sold'])],
        ]);

        $validated['flag_iso2'] = strtoupper($validated['flag_iso2']);
        $validated['name'] = strtoupper($validated['name']);
        $validated['status'] = $validated['status'] ?? 'active';

        $vessel = Vessel::create($validated)->load(['vesselType:id,code,name', 'flag:iso2,name']);

        return response()->json(['data' => $vessel], 201);
    }

    public function show(Vessel $vessel): JsonResponse
    {
        $readiness = $this->readiness->evaluateVessel($vessel);

        return response()->json([
            'data' => $vessel,
            'readiness' => $readiness,
        ]);
    }

    public function update(Request $request, Vessel $vessel): JsonResponse
    {
        $validated = $request->validate([
            'mmsi' => ['nullable', 'digits:9', Rule::unique('vessels', 'mmsi')->ignore($vessel->id)],
            'call_sign' => ['nullable', 'string', 'max:16'],
            'name' => ['sometimes', 'string', 'max:120'],
            'vessel_type_id' => ['sometimes', 'integer', 'exists:vessel_types,id'],
            'flag_iso2' => ['sometimes', 'string', 'size:2', 'exists:countries,iso2'],
            'class_society' => ['nullable', 'string', 'max:40'],
            'year_built' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'dwt' => ['sometimes', 'integer', 'min:0'],
            'gross_tonnage' => ['sometimes', 'integer', 'min:0'],
            'net_tonnage' => ['nullable', 'integer', 'min:0'],
            'main_engine_kw' => ['sometimes', 'integer', 'min:0'],
            'main_engine_model' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(['active', 'dry_dock', 'laid_up', 'sold'])],
        ]);

        if (isset($validated['flag_iso2'])) {
            $validated['flag_iso2'] = strtoupper($validated['flag_iso2']);
        }

        $vessel->update($validated);

        return response()->json(['data' => $vessel->fresh(['vesselType:id,code,name', 'flag:iso2,name'])]);
    }

    public function upsertSafeManning(Request $request, Vessel $vessel): JsonResponse
    {
        $validated = $request->validate([
            'rank_id' => ['required', 'integer', 'exists:ranks,id'],
            'min_required_count' => ['required', 'integer', 'min:0', 'max:50'],
            'target_complement_count' => ['required', 'integer', 'min:0', 'max:50'],
            'is_mandatory' => ['boolean'],
        ]);

        $manning = VesselSafeManning::updateOrCreate(
            ['vessel_id' => $vessel->id, 'rank_id' => $validated['rank_id']],
            [
                'min_required_count' => $validated['min_required_count'],
                'target_complement_count' => $validated['target_complement_count'],
                'is_mandatory' => $validated['is_mandatory'] ?? true,
            ]
        )->load('rank:id,code,name,department');

        return response()->json(['data' => $manning]);
    }

    public function storeStatutoryCertificate(Request $request, Vessel $vessel): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:150'],
            'certificate_number' => ['required', 'string', 'max:80'],
            'issuing_authority' => ['nullable', 'string', 'max:120'],
            'issue_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'next_survey_date' => ['nullable', 'date'],
            'survey_type' => ['nullable', Rule::in(['annual', 'intermediate', 'special'])],
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $cert = $vessel->statutoryCertificates()->create($validated);

        return response()->json(['data' => $cert], 201);
    }

    public function assignCrew(Request $request, Vessel $vessel): JsonResponse
    {
        $validated = $request->validate([
            'seafarer_id' => ['required', 'integer', 'exists:seafarers,id'],
            'rank_id' => ['required', 'integer', 'exists:ranks,id'],
            'sign_on_date' => ['required', 'date'],
            'expected_relief_date' => ['nullable', 'date', 'after:sign_on_date'],
            'bypass_compliance' => ['boolean'],
        ]);

        return DB::transaction(function () use ($vessel, $validated) {
            $seafarer = Seafarer::lockForUpdate()->findOrFail($validated['seafarer_id']);
            $rank = Rank::findOrFail($validated['rank_id']);

            $alreadyOnboard = VesselCrewAssignment::where('seafarer_id', $seafarer->id)
                ->where('status', 'onboard')
                ->exists();

            if ($alreadyOnboard) {
                throw ValidationException::withMessages([
                    'seafarer_id' => ['Seafarer is already onboard an active vessel assignment.'],
                ]);
            }

            $evaluation = $this->compliance->evaluate($seafarer, $vessel, $rank);
            if (! $evaluation['is_compliant'] && empty($validated['bypass_compliance'])) {
                throw ValidationException::withMessages([
                    'compliance' => [
                        "Seafarer has {$evaluation['gaps_count']} mandatory STCW compliance gap(s) for {$vessel->name}.",
                    ],
                ]);
            }

            $assignment = $vessel->crewAssignments()->create([
                'seafarer_id' => $seafarer->id,
                'rank_id' => $rank->id,
                'sign_on_date' => $validated['sign_on_date'],
                'expected_relief_date' => $validated['expected_relief_date'] ?? null,
                'status' => 'onboard',
            ]);

            $seafarer->update(['status' => 'onboard']);

            return response()->json([
                'data' => $assignment->load(['seafarer:id,seafarer_code,first_name,last_name', 'rank:id,code,name']),
                'compliance' => $evaluation,
            ], 201);
        });
    }
}
