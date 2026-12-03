<?php

namespace App\Domains\Rotation\Http\Controllers;

use App\Domains\Rotation\Models\SeafarerContract;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContractController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = SeafarerContract::query()
            ->with([
                'seafarer:id,seafarer_code,first_name,last_name',
                'vessel:id,imo_number,name',
                'rank:id,code,name',
            ]);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('seafarer_id')) {
            $query->where('seafarer_id', $request->integer('seafarer_id'));
        }

        return response()->json(['data' => $query->orderByDesc('id')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        // MLC 2006 Standard A2.1 & A2.5: max continuous sea service duration <= 11 months
        $validated = $request->validate([
            'seafarer_id' => ['required', 'integer', 'exists:seafarers,id'],
            'vessel_id' => ['required', 'integer', 'exists:vessels,id'],
            'rank_id' => ['required', 'integer', 'exists:ranks,id'],
            'contract_start_date' => ['required', 'date'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:11'],
            'basic_wage' => ['required', 'numeric', 'min:0'],
            'currency_code' => ['required', 'string', 'size:3', 'exists:currencies,code'],
            'repatriation_port_unlocode' => ['nullable', 'string', 'size:5', 'exists:ports,unlocode'],
            'cba_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $nextId = (SeafarerContract::max('id') ?? 0) + 1;
        $start = Carbon::parse($validated['contract_start_date']);

        $contract = SeafarerContract::create([
            ...$validated,
            'contract_number' => sprintf('SEA-%s-%04d', now()->format('Y'), $nextId),
            'currency_code' => strtoupper($validated['currency_code']),
            'contract_end_date' => $start->copy()->addMonths((int) $validated['duration_months'])->toDateString(),
            'status' => 'draft',
        ])->load(['seafarer:id,seafarer_code,first_name,last_name', 'vessel:id,imo_number,name', 'rank:id,code,name']);

        return response()->json(['data' => $contract], 201);
    }

    public function sign(SeafarerContract $contract): JsonResponse
    {
        if ($contract->status !== 'draft') {
            return response()->json(['message' => 'Only draft contracts can be signed.'], 422);
        }

        $contract->update([
            'status' => 'signed',
            'signed_at' => now(),
        ]);

        return response()->json(['data' => $contract->fresh()]);
    }
}
