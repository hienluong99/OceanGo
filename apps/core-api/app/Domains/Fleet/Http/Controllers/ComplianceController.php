<?php

namespace App\Domains\Fleet\Http\Controllers;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Fleet\Models\ComplianceMatrixRule;
use App\Domains\Fleet\Models\Vessel;
use App\Domains\Fleet\Services\ComplianceMatrixService;
use App\Domains\MasterData\Models\Rank;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ComplianceController extends Controller
{
    public function __construct(
        private readonly ComplianceMatrixService $compliance
    ) {}

    public function rules(): JsonResponse
    {
        $rules = ComplianceMatrixRule::query()
            ->with([
                'vesselType:id,code,name',
                'flag:iso2,name',
                'rank:id,code,name',
                'certificateType:id,code,name,stcw_regulation',
            ])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $rules]);
    }

    public function storeRule(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'vessel_type_id' => ['nullable', 'integer', 'exists:vessel_types,id'],
            'flag_iso2' => ['nullable', 'string', 'size:2', 'exists:countries,iso2'],
            'rank_id' => ['nullable', 'integer', 'exists:ranks,id'],
            'min_gt' => ['nullable', 'integer', 'min:0'],
            'min_engine_kw' => ['nullable', 'integer', 'min:0'],
            'certificate_type_id' => ['required', 'integer', 'exists:certificate_types,id'],
            'min_validity_days_on_join' => ['nullable', 'integer', 'min:0', 'max:730'],
            'is_mandatory' => ['boolean'],
        ]);

        if (isset($validated['flag_iso2'])) {
            $validated['flag_iso2'] = strtoupper($validated['flag_iso2']);
        }

        $validated['min_gt'] = $validated['min_gt'] ?? 0;
        $validated['min_engine_kw'] = $validated['min_engine_kw'] ?? 0;
        $validated['min_validity_days_on_join'] = $validated['min_validity_days_on_join'] ?? 90;

        $rule = ComplianceMatrixRule::create($validated)->load([
            'vesselType:id,code,name',
            'rank:id,code,name',
            'certificateType:id,code,name,stcw_regulation',
        ]);

        return response()->json(['data' => $rule], 201);
    }

    public function check(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'seafarer_id' => ['required', 'integer', 'exists:seafarers,id'],
            'vessel_id' => ['required', 'integer', 'exists:vessels,id'],
            'rank_id' => ['required', 'integer', 'exists:ranks,id'],
        ]);

        $seafarer = Seafarer::findOrFail($validated['seafarer_id']);
        $vessel = Vessel::findOrFail($validated['vessel_id']);
        $rank = Rank::findOrFail($validated['rank_id']);

        return response()->json([
            'data' => $this->compliance->evaluate($seafarer, $vessel, $rank),
        ]);
    }
}
