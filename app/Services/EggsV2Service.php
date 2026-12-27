<?php

namespace App\Services;

use App\Models\EggEntry;
use App\Models\User;
use App\Support\MonthToDate;
use App\Support\RecordPeriod;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class EggsV2Service
{
    public const FIRST_YEAR = 2000;

    public const RANGES = [7, 30];

    private const DEFAULT_RANGE = 7;

    private const LAY_RATE_DAYS = 30;

    public function __construct(private readonly FlockBatchStatsService $flockStats) {}

    /**
     * Everything the eggs page shows: one selected day, a calendar and its year.
     *
     * @param  int|Carbon|null  $view  the last so many days, or a month
     * @return array<string, mixed>
     */
    public function getPage(User $user, int|Carbon|null $view = null, ?Carbon $day = null): array
    {
        $today = Carbon::today();
        $day = $day && $day->lte($today) ? $day : $today->copy();

        if (! $view instanceof Carbon || $view->gt($today)) {
            $view = is_int($view) ? $view : self::DEFAULT_RANGE;

            // The selected day is always on the calendar
            if ($day->lt($today->copy()->subDays($view - 1))) {
                $view = $day->copy();
            }
        }

        $month = ($view instanceof Carbon ? $view : $today)->copy()->startOfMonth();
        $firstDate = $user->eggEntries()->min('date');
        $firstEntry = $firstDate ? Carbon::parse($firstDate) : null;
        $days = $this->getDays(
            $user,
            $month->copy()->startOfYear()->subMonth()->min($today->copy()->subDays(2 * max(self::RANGES) - 1)),
            $month->copy()->endOfYear(),
        );

        $year = $this->getYear($user, $days, $month, $today);

        // The summary figures always use current records, even when viewing a past year.
        $current = $year['isCurrent'] ? $days : $this->getDays(
            $user,
            $today->copy()->startOfYear()->subMonth()->min($today->copy()->subDays(self::LAY_RATE_DAYS - 1)),
            $today,
        );

        return [
            'today' => $today,
            'day' => $this->getDay($user, $day, $today, $firstEntry),
            'calendar' => is_int($view)
                ? $this->getRange($days, $view, $day, $today, $firstEntry)
                : $this->getMonth($days, $month, $day, $today, $firstEntry),
            'months' => $this->getMonthChoices($user, $month, $today),
            'year' => $year,
            'goal' => $this->getMonthlyGoal($user, $day, $today, $current),
            'figures' => $this->getFigures($user, $current, $today),
            'mix' => $this->getMix($user, $month),
            'hasEntries' => $firstEntry !== null,
        ];
    }

    /**
     * Totals per logged day. A day without entries has no key: "not logged" is
     * different from "0 eggs".
     *
     * @return Collection<string, array{total: int, hasNote: bool}>
     */
    private function getDays(User $user, Carbon $from, Carbon $to): Collection
    {
        return $user->eggEntries()
            ->where('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->selectRaw('DATE(date) as day, SUM(count) as total')
            ->selectRaw("MAX(CASE WHEN notes IS NOT NULL AND notes <> '' THEN 1 ELSE 0 END) as has_note")
            ->groupByRaw('DATE(date)')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row): array => [
                (string) $row->day => ['total' => (int) $row->total, 'hasNote' => (bool) $row->has_note],
            ]);
    }

    /**
     * @return array{date: Carbon, isToday: bool, total: ?int, detailed: int, plain: int, groups: Collection<int, EggEntry>, usual: ?int, lastEntry: ?Carbon}
     */
    private function getDay(User $user, Carbon $day, Carbon $today, ?Carbon $firstEntry): array
    {
        $entries = $user->eggEntries()->whereDate('date', $day->toDateString())->oldest('id')->get();
        $isDetailed = fn (EggEntry $entry): bool => $entry->size !== null || $entry->color !== null;

        $recent = $this->getDays($user, $day->copy()->subDays(30), $day->copy()->subDay());

        return [
            'date' => $day,
            'isToday' => $day->isSameDay($today),
            'total' => $entries->isEmpty() ? null : (int) $entries->sum('count'),
            'detailed' => (int) $entries->filter($isDetailed)->sum('count'),
            'plain' => (int) $entries->reject($isDetailed)->sum('count'),
            'groups' => $entries->filter(fn (EggEntry $entry): bool => $isDetailed($entry) || filled($entry->notes))->values(),
            'usual' => $recent->isEmpty() ? null : (int) round($recent->avg('total')),
            'isFirst' => $firstEntry === null,
        ];
    }

    /**
     * The last 12 months, so an empty one can be filled in, and every older month with eggs. The shown month is always there.
     *
     * @return list<Carbon>
     */
    private function getMonthChoices(User $user, Carbon $month, Carbon $today): array
    {
        $months = array_map(fn (int $ago): Carbon => $today->copy()->startOfMonth()->subMonths($ago), range(0, 11));
        $older = RecordPeriod::months(
            $user->eggEntries()->where('date', '<', end($months)->toDateString()),
            'date',
            $month->lt(end($months)) ? RecordPeriod::tryFrom($month->format('Y-m')) : null,
        );

        return [...$months, ...$older];
    }

    /**
     * @param  Collection<string, array{total: int, hasNote: bool}>  $days
     * @return array<string, mixed>
     */
    private function getRange(Collection $days, int $length, Carbon $selected, Carbon $today, ?Carbon $firstEntry): array
    {
        $from = $today->copy()->subDays($length - 1);
        $isWeek = $length === 7;

        return [
            'view' => (string) $length,
            'month' => null,
            'range' => $length,
            // One week fits one row, so it starts on its own first day and ends on today
            'weekStart' => $isWeek ? $from : $from->copy()->startOfWeek(CarbonInterface::MONDAY),
            'offset' => $isWeek ? 0 : $from->dayOfWeekIso - 1,
            'previous' => null,
            'next' => null,
            ...$this->getPeriod(
                $days,
                [$from, $today],
                [$from->copy()->subDays($length), $from->copy()->subDay()],
                $selected,
                $today,
                $firstEntry,
            ),
        ];
    }

    /**
     * @param  Collection<string, array{total: int, hasNote: bool}>  $days
     * @return array<string, mixed>
     */
    private function getMonth(Collection $days, Carbon $month, Carbon $selected, Carbon $today, ?Carbon $firstEntry): array
    {
        $previous = $month->copy()->subMonth();

        return [
            'view' => $month->format('Y-m'),
            'month' => $month,
            'range' => null,
            'weekStart' => $month->copy()->startOfWeek(CarbonInterface::MONDAY),
            'offset' => $month->dayOfWeekIso - 1,
            'previous' => $previous->year >= self::FIRST_YEAR ? $previous : null,
            'next' => $month->isSameMonth($today) ? null : $month->copy()->addMonth(),
            ...$this->getPeriod(
                $days,
                [$month, $month->copy()->endOfMonth()],
                [$previous, $previous->copy()->endOfMonth()],
                $selected,
                $today,
                $firstEntry,
            ),
        ];
    }

    /**
     * The days of a period, and how it compares with the period before.
     *
     * @param  Collection<string, array{total: int, hasNote: bool}>  $days
     * @param  array{Carbon, Carbon}  $period
     * @param  array{Carbon, Carbon}  $before
     * @return array<string, mixed>
     */
    private function getPeriod(Collection $days, array $period, array $before, Carbon $selected, Carbon $today, ?Carbon $firstEntry): array
    {
        $logged = $this->between($days, ...$period);
        $average = $this->average($logged);
        $previousAverage = $this->average($this->between($days, ...$before));
        $best = $logged->sortByDesc('total')->take(1);

        $cells = collect(CarbonPeriod::create($period[0]->toDateString(), $period[1]->toDateString()))
            ->map(function (CarbonInterface $date) use ($days, $selected, $today, $firstEntry, $average): array {
                $entry = $days->get($date->toDateString());

                return [
                    'date' => Carbon::instance($date),
                    'total' => $entry['total'] ?? null,
                    'level' => $entry === null ? null : $this->getLevel($entry['total'], $average),
                    'hasNote' => $entry['hasNote'] ?? false,
                    'isToday' => $date->isSameDay($today),
                    'isFuture' => $date->gt($today),
                    'isSelected' => $date->isSameDay($selected),
                    'isMissing' => $entry === null && $firstEntry !== null && $date->lt($today) && $date->gte($firstEntry),
                ];
            });

        return [
            'cells' => $cells->all(),
            'eggs' => (int) $logged->sum('total'),
            'average' => $average,
            'percent' => $this->change($average, $previousAverage),
            'best' => $best->isEmpty() || $best->first()['total'] === 0 ? null : [
                'total' => $best->first()['total'],
                'date' => Carbon::parse($best->keys()->first()),
            ],
            'logged' => $logged->count(),
            'missing' => $cells->where('isMissing', true)->count(),
            'empty' => $cells->filter(fn (array $cell): bool => $cell['total'] === null && $cell['date']->lt($today))->count(),
        ];
    }

    /**
     * How a day compares with the period's average: 1 is far fewer, 3 is usual, 5 is far more.
     */
    private function getLevel(int $total, float $average): int
    {
        if ($total === 0 || $average <= 0) {
            return 0;
        }

        $ratio = $total / $average;

        return match (true) {
            $ratio < 0.6 => 1,
            $ratio < 0.85 => 2,
            $ratio <= 1.15 => 3,
            $ratio <= 1.4 => 4,
            default => 5,
        };
    }

    /**
     * @param  Collection<string, array{total: int, hasNote: bool}>  $days
     * @return array<string, mixed>
     */
    private function getYear(User $user, Collection $days, Carbon $month, Carbon $today): array
    {
        $months = collect(range(1, 12))->map(function (int $number) use ($days, $month, $today): array {
            $date = $month->copy()->month($number);

            return [
                'date' => $date,
                'eggs' => (int) $this->between($days, $date, $date->copy()->endOfMonth())->sum('total'),
                'isSelected' => $number === $month->month,
                'isFuture' => $date->gt($today),
            ];
        });
        $highest = max(1, $months->max('eggs'));
        $eggs = (int) $months->sum('eggs');
        $isCurrent = $month->isSameYear($today);
        $goal = $isCurrent ? (int) $user->yearly_egg_goal : 0;
        $price = (float) ($user->egg_price ?? 0.30);
        $sameMonthNextYear = $month->copy()->addYear();

        return [
            'label' => (string) $month->year,
            'isCurrent' => $isCurrent,
            'months' => $months->map(fn (array $item): array => [...$item, 'height' => round($item['eggs'] / $highest * 100, 2)])->all(),
            'eggs' => $eggs,
            'price' => $price,
            'value' => round($eggs * $price, 2),
            'goal' => $goal,
            'percent' => $goal > 0 ? min(100, (int) floor($eggs / $goal * 100)) : 0,
            'remaining' => max(0, $goal - $eggs),
            'previous' => $month->year > self::FIRST_YEAR ? $month->copy()->subYear() : null,
            'next' => $isCurrent ? null : ($sameMonthNextYear->gt($today) ? $today->copy()->startOfMonth() : $sameMonthNextYear),
        ];
    }

    /**
     * The selected day's month uses one twelfth of the current year's goal.
     *
     * @param  Collection<string, array{total: int, hasNote: bool}>  $current
     * @return array{month: string, eggs: int, target: int, percent: float, remaining: int}|null
     */
    private function getMonthlyGoal(User $user, Carbon $day, Carbon $today, Collection $current): ?array
    {
        $annualGoal = (int) $user->yearly_egg_goal;

        if ($annualGoal <= 0 || ! $day->isSameYear($today)) {
            return null;
        }

        $target = max(1, (int) round($annualGoal / 12));
        $eggs = (int) $this->between($current, $day->copy()->startOfMonth(), $day->copy()->endOfMonth())->sum('total');

        return [
            'month' => $day->translatedFormat('F'),
            'eggs' => $eggs,
            'target' => $target,
            'percent' => min(100, round($eggs / $target * 100, 2)),
            'remaining' => max(0, $target - $eggs),
        ];
    }

    /**
     * This month beside the last one, how well the hens lay, and what the year's eggs would have cost.
     *
     * @param  Collection<string, array{total: int, hasNote: bool}>  $current
     * @return array{
     *     months: array{previous: int, current: int, percent: ?int, comparedTo: string},
     *     year: array{label: string, eggs: int, average: float},
     *     lay: array{rate: ?int, hens: int},
     *     saved: float
     * }
     */
    private function getFigures(User $user, Collection $current, Carbon $today): array
    {
        $thisMonth = $today->copy()->startOfMonth();
        $month = MonthToDate::until($today);
        $eggs = (int) $this->between($current, $thisMonth, $today)->sum('total');
        $previous = (int) $this->between($current, $month->previousFrom, $month->previousTo)->sum('total');

        $average = $this->average($this->between($current, $today->copy()->subDays(self::LAY_RATE_DAYS - 1), $today));
        $hens = $this->flockStats->overview($user)['laying']['total'];
        $thisYear = $this->between($current, $today->copy()->startOfYear(), $today);

        return [
            'months' => [
                'previous' => $previous,
                'current' => $eggs,
                'percent' => $previous > 0 && ! $month->isEarly() ? (int) round(($eggs - $previous) / $previous * 100) : null,
                'comparedTo' => $month->lastDay(),
            ],
            'year' => [
                'label' => (string) $today->year,
                'eggs' => (int) $thisYear->sum('total'),
                'average' => $this->average($thisYear),
            ],
            'lay' => [
                'rate' => $hens > 0 && $average > 0 ? (int) round($average / $hens * 100) : null,
                'hens' => $hens,
            ],
            'saved' => round($this->eggsThisYear($current, $today) * (float) ($user->egg_price ?? 0.30), 2),
        ];
    }

    /**
     * Sizes and colours over the year, or null when none were recorded.
     *
     * @return array{sizes: list<array{key: string, eggs: int, percent: int}>, colors: list<array{key: string, eggs: int, percent: int}>}|null
     */
    private function getMix(User $user, Carbon $month): ?array
    {
        $rows = $user->eggEntries()
            ->where('date', '>=', $month->copy()->startOfYear()->toDateString())
            ->whereDate('date', '<=', $month->copy()->endOfYear()->toDateString())
            ->where(fn ($query) => $query->whereNotNull('size')->orWhereNotNull('color'))
            ->selectRaw('size, color, SUM(count) as eggs')
            ->groupBy('size', 'color')
            ->toBase()
            ->get();

        $mix = [
            'sizes' => $this->getShares($rows, 'size'),
            'colors' => $this->getShares($rows, 'color'),
        ];

        return $mix['sizes'] === [] && $mix['colors'] === [] ? null : $mix;
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return list<array{key: string, eggs: int, percent: int}>
     */
    private function getShares(Collection $rows, string $field): array
    {
        $eggs = $rows->whereNotNull($field)
            ->groupBy($field)
            ->map(fn (Collection $group): int => (int) $group->sum('eggs'))
            ->filter()
            ->sortDesc();
        $total = max(1, $eggs->sum());

        return $eggs
            ->map(fn (int $count, string $key): array => ['key' => $key, 'eggs' => $count, 'percent' => (int) round($count / $total * 100)])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<string, array{total: int, hasNote: bool}>  $days
     * @return Collection<string, array{total: int, hasNote: bool}>
     */
    private function between(Collection $days, Carbon $from, Carbon $to): Collection
    {
        [$first, $last] = [$from->toDateString(), $to->toDateString()];

        return $days->filter(fn (array $day, string $date): bool => $date >= $first && $date <= $last);
    }

    /**
     * @param  Collection<string, array{total: int, hasNote: bool}>  $current
     */
    private function eggsThisYear(Collection $current, Carbon $today): int
    {
        return (int) $this->between($current, $today->copy()->startOfYear(), $today)->sum('total');
    }

    /**
     * How much an average went up or down, or null without two to compare.
     */
    private function change(float $average, float $before): ?int
    {
        return $average > 0 && $before > 0 ? (int) round(($average - $before) / $before * 100) : null;
    }

    /**
     * Eggs per logged day, so a forgotten day doesn't read as a drop in laying.
     *
     * @param  Collection<string, array{total: int, hasNote: bool}>  $logged
     */
    private function average(Collection $logged): float
    {
        return $logged->isEmpty() ? 0.0 : round((float) $logged->avg('total'), 1);
    }
}
