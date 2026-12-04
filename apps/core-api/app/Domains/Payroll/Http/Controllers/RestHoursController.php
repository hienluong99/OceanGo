<?php

namespace App\Domains\Payroll\Http\Controllers;

use App\Domains\Payroll\Models\WorkRestRecord;
use App\Domains\Payroll\Services\MlcRestHoursService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RestHoursController extends Controller
{
    public function __construct(
        private readonly MlcRestHoursService $mlc
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = WorkRestRecord::query()
            ->with(['seafarer:id,seafarer_code,first_name,last_name', 'vessel:id,imo_number,name']);

        if ($request->filled('seafarer_id')) {
            $query->where('seafarer_id', $request->integer('seafarer_id'));
        }

        if ($request->filled('vessel_id')) {
            $query->where('vessel_id', $request->integer('vessel_id'));
        }

        return response()->json(['data' => $query->orderByDesc('record_date')->limit(60)->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vessel_id' => ['required', 'integer', 'exists:vessels,id'],
            'seafarer_id' => ['required', 'integer', 'exists:seafarers,id'],
            'record_date' => ['required', 'date'],
            'slots' => ['required', 'array', 'size:48'],
            'slots.*' => ['integer', 'in:0,1'],
            'corrective_action' => ['nullable', 'string', 'max:255'],
        ]);

        $record = $this->mlc->recordDaily(
            (int) $validated['vessel_id'],
            (int) $validated['seafarer_id'],
            $validated['record_date'],
            $validated['slots'],
            $validated['corrective_action'] ?? null
        )->load(['seafarer:id,seafarer_code,first_name,last_name', 'vessel:id,imo_number,name']);

        return response()->json(['data' => $record], 201);
    }

    public function lock(WorkRestRecord $record): JsonResponse
    {
        $record->update(['master_locked_at' => now()]);

        return response()->json(['data' => $record->fresh()]);
    }
}
