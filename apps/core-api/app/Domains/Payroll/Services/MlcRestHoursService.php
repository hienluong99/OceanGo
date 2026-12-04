<?php

namespace App\Domains\Payroll\Services;

use App\Domains\Payroll\Models\WorkRestRecord;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class MlcRestHoursService
{
    /**
     * Evaluate MLC 2006 Standard A2.3 Work & Rest Hours on 48 half-hour slots (1=Rest, 0=Work).
     *
     * @param  list<int>  $todaySlots
     * @param  list<int>  $previousDaySlots
     * @param  list<list<int>>  $pastSixDaysSlots
     */
    public function evaluate(
        array $todaySlots,
        array $previousDaySlots = [],
        array $pastSixDaysSlots = []
    ): array {
        if (count($todaySlots) !== 48) {
            throw ValidationException::withMessages([
                'slots' => ['Exactly 48 half-hour slots are required per day.'],
            ]);
        }

        $today = array_map(fn ($v) => $v ? 1 : 0, array_values($todaySlots));
        $restToday = array_sum($today);
        $totalRestHours = $restToday * 0.5;
        $totalWorkHours = 24.0 - $totalRestHours;

        $violations = [];
        $seen = [];

        $hasPrev = count($previousDaySlots) === 48;
        $prev = $hasPrev ? array_map(fn ($v) => $v ? 1 : 0, array_values($previousDaySlots)) : [];
        $timeline = array_merge($prev, $today);
        $startIdx = $hasPrev ? 1 : 0;

        for ($i = $startIdx; $i <= count($timeline) - 48; $i++) {
            $window = array_slice($timeline, $i, 48);
            $restCount = array_sum($window);

            $periods = 0;
            $longestBlock = 0;
            $currentBlock = 0;

            foreach ($window as $slot) {
                if ($slot === 1) {
                    if ($currentBlock === 0) {
                        $periods++;
                    }
                    $currentBlock++;
                    if ($currentBlock > $longestBlock) {
                        $longestBlock = $currentBlock;
                    }
                } else {
                    $currentBlock = 0;
                }
            }

            if ($restCount < 20 && ! isset($seen['MIN_10H_24H'])) {
                $seen['MIN_10H_24H'] = true;
                $violations[] = [
                    'rule' => 'MIN_10H_24H',
                    'message' => 'Only '.($restCount * 0.5).'h rest in a 24h sliding window (minimum 10h required).',
                    'window_start_slot' => $i,
                    'actual_value' => $restCount * 0.5,
                    'required_value' => 10,
                ];
            }

            if ($periods > 2 && ! isset($seen['MAX_2_PERIODS_24H'])) {
                $seen['MAX_2_PERIODS_24H'] = true;
                $violations[] = [
                    'rule' => 'MAX_2_PERIODS_24H',
                    'message' => "Rest split into {$periods} periods in a 24h window (maximum 2 periods allowed).",
                    'window_start_slot' => $i,
                    'actual_value' => $periods,
                    'required_value' => 2,
                ];
            }

            if ($longestBlock < 12 && ! isset($seen['MIN_6H_BLOCK_24H'])) {
                $seen['MIN_6H_BLOCK_24H'] = true;
                $violations[] = [
                    'rule' => 'MIN_6H_BLOCK_24H',
                    'message' => 'Longest continuous rest block is '.($longestBlock * 0.5).'h (at least 6h continuous required).',
                    'window_start_slot' => $i,
                    'actual_value' => $longestBlock * 0.5,
                    'required_value' => 6,
                ];
            }
        }

        if (count($pastSixDaysSlots) === 6) {
            $sevenDaySlots = $restToday;
            foreach ($pastSixDaysSlots as $daySlots) {
                $sevenDaySlots += array_sum(array_map(fn ($v) => $v ? 1 : 0, $daySlots));
            }
            if ($sevenDaySlots < 154) {
                $violations[] = [
                    'rule' => 'MIN_77H_7D',
                    'message' => '7-day rolling rest is '.($sevenDaySlots * 0.5).'h (minimum 77h required).',
                    'window_start_slot' => 0,
                    'actual_value' => $sevenDaySlots * 0.5,
                    'required_value' => 77,
                ];
            }
        }

        return [
            'is_compliant' => count($violations) === 0,
            'total_rest_hours' => $totalRestHours,
            'total_work_hours' => $totalWorkHours,
            'violations' => $violations,
        ];
    }

    public function recordDaily(
        int $vesselId,
        int $seafarerId,
        string $recordDate,
        array $slots,
        ?string $correctiveAction = null
    ): WorkRestRecord {
        $existing = WorkRestRecord::where('seafarer_id', $seafarerId)
            ->whereDate('record_date', $recordDate)
            ->first();

        if ($existing && $existing->master_locked_at !== null) {
            throw ValidationException::withMessages([
                'record_date' => ['This work/rest record has been locked by the Vessel Master and cannot be modified.'],
            ]);
        }

        $date = Carbon::parse($recordDate);
        $prevDates = [];
        for ($d = 6; $d >= 1; $d--) {
            $prevDates[] = $date->copy()->subDays($d)->toDateString();
        }

        $history = WorkRestRecord::where('seafarer_id', $seafarerId)
            ->whereIn('record_date', $prevDates)
            ->get()
            ->keyBy(fn ($r) => $r->record_date->toDateString());

        $prevDaySlots = $history->get($date->copy()->subDay()->toDateString())?->slots ?? [];
        $pastSix = [];
        if ($history->count() === 6) {
            foreach ($prevDates as $d) {
                $pastSix[] = $history->get($d)->slots;
            }
        }

        $eval = $this->evaluate($slots, $prevDaySlots, $pastSix);

        return WorkRestRecord::updateOrCreate(
            ['seafarer_id' => $seafarerId, 'record_date' => $date->toDateString()],
            [
                'vessel_id' => $vesselId,
                'slots' => array_map(fn ($v) => $v ? 1 : 0, array_values($slots)),
                'total_rest_hours' => $eval['total_rest_hours'],
                'total_work_hours' => $eval['total_work_hours'],
                'is_compliant' => $eval['is_compliant'],
                'violations' => $eval['violations'],
                'corrective_action' => $correctiveAction,
            ]
        );
    }
}
