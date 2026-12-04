<?php

namespace App\Domains\Payroll\Services;

use App\Domains\Fleet\Models\Vessel;
use App\Domains\Fleet\Models\VesselCrewAssignment;
use App\Domains\Payroll\Models\PayrollItem;
use App\Domains\Payroll\Models\PayrollRun;
use App\Domains\Payroll\Models\SeafarerAllotment;
use App\Domains\Payroll\Models\VesselCashAdvance;
use App\Domains\Payroll\Models\WageScale;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollCalculationService
{
    public function generatePortageBill(
        Vessel $vessel,
        string $periodMonth,
        int $warRiskDays = 0
    ): PayrollRun {
        $monthStart = Carbon::createFromFormat('Y-m', $periodMonth)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $daysInMonth = $monthStart->daysInMonth;

        $existing = PayrollRun::where('vessel_id', $vessel->id)
            ->where('period_month', $periodMonth)
            ->first();

        if ($existing && in_array($existing->status, ['approved', 'paid'], true)) {
            throw ValidationException::withMessages([
                'period_month' => ["Portage Bill for {$periodMonth} is already {$existing->status} and immutable."],
            ]);
        }

        // Crew onboard during any part of the target month
        $assignments = VesselCrewAssignment::query()
            ->with(['seafarer', 'rank'])
            ->where('vessel_id', $vessel->id)
            ->whereDate('sign_on_date', '<=', $monthEnd->toDateString())
            ->where(function ($q) use ($monthStart) {
                $q->whereNull('sign_off_date')
                    ->orWhereDate('sign_off_date', '>=', $monthStart->toDateString());
            })
            ->get();

        return DB::transaction(function () use (
            $vessel,
            $periodMonth,
            $warRiskDays,
            $monthStart,
            $monthEnd,
            $daysInMonth,
            $existing,
            $assignments
        ) {
            if ($existing) {
                $existing->items()->delete();
                $run = $existing;
                $run->update(['war_risk_days' => $warRiskDays]);
            } else {
                $run = PayrollRun::create([
                    'run_code' => sprintf('PB-%s-%s', $vessel->imo_number, $periodMonth),
                    'vessel_id' => $vessel->id,
                    'period_month' => $periodMonth,
                    'war_risk_days' => $warRiskDays,
                    'currency_code' => 'USD',
                    'status' => 'draft',
                ]);
            }

            $totalGross = 0.0;
            $totalAllotments = 0.0;
            $totalDeductions = 0.0;
            $totalNetOnboard = 0.0;

            foreach ($assignments as $assignment) {
                $effectiveStart = $assignment->sign_on_date->gt($monthStart)
                    ? $assignment->sign_on_date->copy()
                    : $monthStart->copy();
                $effectiveEnd = ($assignment->sign_off_date && $assignment->sign_off_date->lt($monthEnd))
                    ? $assignment->sign_off_date->copy()
                    : $monthEnd->copy();

                $daysOnboard = (int) $effectiveStart->diffInDays($effectiveEnd) + 1;
                $daysOnboard = max(1, min($daysInMonth, $daysOnboard));
                $ratio = $daysOnboard / $daysInMonth;

                $scale = $this->resolveWageScale($assignment->rank_id, $vessel->vessel_type_id);

                $proBasic = round(($scale?->basic_wage ?? 0) * $ratio, 2);
                $proFot = round(($scale?->fixed_overtime ?? 0) * $ratio, 2);
                $leavePay = round(($scale?->leave_pay ?? 0) * $ratio, 2);
                $allowances = round(
                    (($scale?->seniority_allowance ?? 0) + ($scale?->tanker_allowance ?? 0)) * $ratio,
                    2
                );

                $crewWarDays = min($warRiskDays, $daysOnboard);
                $dailyBasic = ($scale?->basic_wage ?? 0) / $daysInMonth;
                $warRiskBonus = round($dailyBasic * $crewWarDays, 2);

                $gross = round($proBasic + $proFot + $leavePay + $allowances + $warRiskBonus, 2);

                // Allotments
                $allotmentAmount = 0.0;
                $allotments = SeafarerAllotment::where('seafarer_id', $assignment->seafarer_id)
                    ->where('is_active', true)
                    ->get();

                foreach ($allotments as $al) {
                    if ($al->fixed_amount !== null) {
                        $allotmentAmount += min($al->fixed_amount, max(0, $gross - $allotmentAmount));
                    } elseif ($al->percentage !== null) {
                        $allotmentAmount += round($gross * ($al->percentage / 100), 2);
                    }
                }
                $allotmentAmount = round(min($gross, $allotmentAmount), 2);

                // CTM & Slop Chest deductions
                $advances = VesselCashAdvance::where('vessel_id', $vessel->id)
                    ->where('seafarer_id', $assignment->seafarer_id)
                    ->where('period_month', $periodMonth)
                    ->get();

                $ctmDeduction = round((float) $advances->where('type', 'cash_advance')->sum('amount'), 2);
                $slopDeduction = round((float) $advances->whereIn('type', ['slop_chest', 'radio_phone'])->sum('amount'), 2);

                $netOnboard = round($gross - $allotmentAmount - $ctmDeduction - $slopDeduction, 2);

                PayrollItem::create([
                    'payroll_run_id' => $run->id,
                    'seafarer_id' => $assignment->seafarer_id,
                    'rank_id' => $assignment->rank_id,
                    'days_onboard' => $daysOnboard,
                    'days_in_month' => $daysInMonth,
                    'pro_rata_basic' => $proBasic,
                    'pro_rata_fot' => $proFot,
                    'leave_pay' => $leavePay,
                    'allowances' => $allowances,
                    'war_risk_days' => $crewWarDays,
                    'war_risk_bonus' => $warRiskBonus,
                    'gross_pay' => $gross,
                    'allotment_deduction' => $allotmentAmount,
                    'ctm_deduction' => $ctmDeduction,
                    'slop_chest_deduction' => $slopDeduction,
                    'net_payable_onboard' => $netOnboard,
                ]);

                $totalGross += $gross;
                $totalAllotments += $allotmentAmount;
                $totalDeductions += ($ctmDeduction + $slopDeduction);
                $totalNetOnboard += $netOnboard;
            }

            $run->update([
                'total_gross' => round($totalGross, 2),
                'total_allotments' => round($totalAllotments, 2),
                'total_deductions' => round($totalDeductions, 2),
                'total_net_onboard' => round($totalNetOnboard, 2),
            ]);

            return $run->fresh(['vessel:id,imo_number,name', 'items.seafarer:id,seafarer_code,first_name,last_name', 'items.rank:id,code,name']);
        });
    }

    public function approve(PayrollRun $run, User $approver): PayrollRun
    {
        if ($run->status !== 'draft') {
            throw ValidationException::withMessages([
                'status' => ["Only 'draft' payroll runs can be approved."],
            ]);
        }

        $run->update([
            'status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);

        return $run->fresh(['vessel:id,imo_number,name', 'items.seafarer', 'items.rank']);
    }

    private function resolveWageScale(int $rankId, int $vesselTypeId): ?WageScale
    {
        return WageScale::where('is_active', true)
            ->where('rank_id', $rankId)
            ->where('vessel_type_id', $vesselTypeId)
            ->first()
            ?? WageScale::where('is_active', true)
                ->where('rank_id', $rankId)
                ->whereNull('vessel_type_id')
                ->first();
    }
}
