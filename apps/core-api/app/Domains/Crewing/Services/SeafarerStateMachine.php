<?php

namespace App\Domains\Crewing\Services;

use App\Domains\Crewing\Models\Seafarer;
use Illuminate\Validation\ValidationException;

class SeafarerStateMachine
{
    public const STATUS_APPLICANT = 'applicant';
    public const STATUS_POOL = 'pool';
    public const STATUS_PLANNED = 'planned';
    public const STATUS_ONBOARD = 'onboard';
    public const STATUS_ON_LEAVE = 'on_leave';
    public const STATUS_TERMINATED = 'terminated';

    /**
     * Allowed transitions between seafarer lifecycle states.
     *
     * @var array<string, list<string>>
     */
    private const TRANSITIONS = [
        self::STATUS_APPLICANT => [self::STATUS_POOL, self::STATUS_TERMINATED],
        self::STATUS_POOL => [self::STATUS_PLANNED, self::STATUS_ON_LEAVE, self::STATUS_TERMINATED],
        self::STATUS_PLANNED => [self::STATUS_ONBOARD, self::STATUS_POOL, self::STATUS_TERMINATED],
        self::STATUS_ONBOARD => [self::STATUS_ON_LEAVE, self::STATUS_POOL, self::STATUS_TERMINATED],
        self::STATUS_ON_LEAVE => [self::STATUS_POOL, self::STATUS_PLANNED, self::STATUS_TERMINATED],
        self::STATUS_TERMINATED => [self::STATUS_POOL],
    ];

    public static function allStatuses(): array
    {
        return array_keys(self::TRANSITIONS);
    }

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /**
     * @return list<string>
     */
    public function allowedNextStatuses(string $from): array
    {
        return self::TRANSITIONS[$from] ?? [];
    }

    public function transition(Seafarer $seafarer, string $targetStatus): Seafarer
    {
        if ($seafarer->status === $targetStatus) {
            return $seafarer;
        }

        if (! $this->canTransition($seafarer->status, $targetStatus)) {
            throw ValidationException::withMessages([
                'status' => [
                    "Cannot transition seafarer from '{$seafarer->status}' to '{$targetStatus}'. Allowed: "
                    .implode(', ', $this->allowedNextStatuses($seafarer->status)),
                ],
            ]);
        }

        $seafarer->update(['status' => $targetStatus]);

        return $seafarer->refresh();
    }
}
