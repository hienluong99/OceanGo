<?php

namespace App\Domains\Payroll\Http\Controllers;

use App\Domains\Fleet\Models\Vessel;
use App\Domains\Payroll\Models\PayrollRun;
use App\Domains\Payroll\Models\SeafarerAllotment;
use App\Domains\Payroll\Models\VesselCashAdvance;
use App\Domains\Payroll\Models\WageScale;
use App\Domains\Payroll\Services\PayrollCalculationService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PayrollController extends Controller
{
    public function __construct(
        private readonly PayrollCalculationService $calculator
    ) {}

    public function wageScales(): JsonResponse
    {
        return response()->json([
            'data' => WageScale::with(['rank:id,code,name', 'vesselType:id,code,name'])
                ->where('is_active', true)
                ->orderBy('rank_id')
                ->get(),
        ]);
    }

    public function runs(Request $request): JsonResponse
    {
        $query = PayrollRun::query()
            ->with([
                'vessel:id,imo_number,name',
                'items.seafarer:id,seafarer_code,first_name,last_name',
                'items.rank:id,code,name',
            ]);

        if ($request->filled('vessel_id')) {
            $query->where('vessel_id', $request->integer('vessel_id'));
        }

        return response()->json(['data' => $query->orderByDesc('period_month')->orderByDesc('id')->get()]);
    }

    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vessel_id' => ['required', 'integer', 'exists:vessels,id'],
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'war_risk_days' => ['nullable', 'integer', 'min:0', 'max:31'],
        ]);

        $vessel = Vessel::findOrFail($validated['vessel_id']);
        $run = $this->calculator->generatePortageBill(
            $vessel,
            $validated['period_month'],
            (int) ($validated['war_risk_days'] ?? 0)
        );

        return response()->json(['data' => $run], 201);
    }

    public function approve(Request $request, PayrollRun $payrollRun): JsonResponse
    {
        $approved = $this->calculator->approve($payrollRun, $request->user());

        return response()->json(['data' => $approved]);
    }

    public function storeAllotment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'seafarer_id' => ['required', 'integer', 'exists:seafarers,id'],
            'beneficiary_name' => ['required', 'string', 'max:120'],
            'bank_name' => ['required', 'string', 'max:120'],
            'account_number' => ['required', 'string', 'max:60'],
            'swift_code' => ['nullable', 'string', 'max:20'],
            'percentage' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'fixed_amount' => ['nullable', 'numeric', 'min:1'],
            'currency_code' => ['nullable', 'string', 'size:3', 'exists:currencies,code'],
        ]);

        $allotment = SeafarerAllotment::create([
            ...$validated,
            'currency_code' => strtoupper($validated['currency_code'] ?? 'USD'),
            'is_active' => true,
        ]);

        return response()->json(['data' => $allotment], 201);
    }

    public function storeCashAdvance(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vessel_id' => ['required', 'integer', 'exists:vessels,id'],
            'seafarer_id' => ['required', 'integer', 'exists:seafarers,id'],
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'type' => ['required', Rule::in(['cash_advance', 'slop_chest', 'radio_phone'])],
            'description' => ['required', 'string', 'max:180'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency_code' => ['nullable', 'string', 'size:3', 'exists:currencies,code'],
            'transaction_date' => ['required', 'date'],
        ]);

        $advance = VesselCashAdvance::create([
            ...$validated,
            'currency_code' => strtoupper($validated['currency_code'] ?? 'USD'),
        ]);

        return response()->json(['data' => $advance], 201);
    }
}
