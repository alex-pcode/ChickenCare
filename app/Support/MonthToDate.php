<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * This month so far next to the same days of last month, so a month that has just begun
 * isn't measured against a whole one.
 */
final class MonthToDate
{
    /** Until this day a few entries more or less say nothing about the month */
    private const EARLY_DAYS = 7;

    /** A change up to this size counts as no change */
    private const STEADY_PERCENT = 10;

    private function __construct(
        public readonly Carbon $today,
        public readonly Carbon $previousFrom,
        public readonly Carbon $previousTo,
    ) {}

    public static function until(Carbon $today): self
    {
        $previousFrom = $today->copy()->startOfMonth()->subMonth();
        $day = min($today->day, $previousFrom->daysInMonth);

        return new self($today->copy(), $previousFrom, $previousFrom->copy()->day($day)->endOfDay());
    }

    public function isEarly(): bool
    {
        return $this->today->day <= self::EARLY_DAYS;
    }

    /**
     * The last day compared, as it is said in the user's language: "27th" or "27."
     */
    public function lastDay(): string
    {
        return $this->previousTo->isoFormat('Do');
    }

    /**
     * @return 'early'|'new'|'steady'|'up'|'down' `new` when there is nothing last month to compare with
     */
    public function trend(float $previous, float $current): string
    {
        return match (true) {
            $this->isEarly() => 'early',
            $previous <= 0 => 'new',
            abs($current - $previous) / $previous * 100 <= self::STEADY_PERCENT => 'steady',
            default => $current > $previous ? 'up' : 'down',
        };
    }
}
