<?php

namespace App\Services;

use App\Models\BatchEvent;
use App\Models\User;
use App\Support\Money;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class DashboardV2Service
{
    private const CHART_DAYS = 30;

    private const MONEY_MONTHS = 6;

    private const LOG_ITEMS = 5;

    /**
     * Everything the v2 dashboard shows. Egg figures all come from one query of
     * daily totals, so the parts of the page can never disagree with each other.
     *
     * @return array{
     *     overview: array{week: array{eggs: int, days: int, average: float}, month: array{eggs: int, days: int, average: float}, flock: ?array{birds: int, hens: int}},
     *     days: list<array{date: string, weekday: string, full: string, isToday: bool, total: ?int, isMissing: bool, detailed: int}>,
     *     usual: ?int,
     *     lastEntry: ?Carbon,
     *     lifetimeEggs: int,
     *     chart: array<string, mixed>,
     *     comparisons: list<array{key: string, average: float, eggs: int, days: int, difference: ?float, percent: ?int}>,
     *     year: array{label: string, eggs: int, goal: int, percent: int, remaining: int},
     *     money: ?array<string, mixed>,
     *     farmLog: Collection<int, array<string, mixed>>
     * }
     */
    public function getBoard(User $user): array
    {
        $today = Carbon::today();
        $totals = $this->getDailyTotals($user, $today);

        $lifetime = $user->eggEntries()
            ->selectRaw('COALESCE(SUM(count), 0) as eggs, MIN(date) as first_date, MAX(date) as last_date')
            ->first();
        $firstEntry = $lifetime->first_date ? Carbon::parse($lifetime->first_date) : null;

        $month = $this->summarise($totals, $today->copy()->subDays(self::CHART_DAYS), $today->copy()->subDay());

        return [
            'overview' => [
                'week' => $this->summarise($totals, $today->copy()->subDays(6), $today),
                'month' => $this->summarise($totals, $today->copy()->startOfMonth(), $today),
                'flock' => $user->isPremium() ? $this->getFlock($user) : null,
            ],
            'days' => $this->getLastSevenDays($totals, $today, $firstEntry),
            'usual' => $month['days'] > 0 ? (int) round($month['average']) : null,
            'lastEntry' => $lifetime->last_date ? Carbon::parse($lifetime->last_date) : null,
            'lifetimeEggs' => (int) $lifetime->eggs,
            'chart' => $this->getChart($totals, $today, $firstEntry),
            'comparisons' => $this->getComparisons($totals, $today),
            'year' => $this->getYear($user, $totals, $today),
            'money' => $user->isPremium() ? $this->getMoney($user, $totals, $today) : null,
            'farmLog' => $user->isPremium() ? $this->getFarmLog($user) : collect(),
        ];
    }

    /**
     * Totals per logged day, going back far enough for every figure on the page.
     * A day without entries has no key: "not logged" is different from "0 eggs".
     *
     * @return Collection<string, array{total: int, detailed: int}>
     */
    private function getDailyTotals(User $user, Carbon $today): Collection
    {
        $from = collect([
            $today->copy()->startOfYear(),
            $today->copy()->startOfMonth()->subMonth(),
            $today->copy()->subDays(self::CHART_DAYS),
        ])->min();

        return $user->eggEntries()
            ->where('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $today->toDateString())
            ->selectRaw('DATE(date) as day, SUM(count) as total')
            ->selectRaw('SUM(CASE WHEN size IS NOT NULL OR color IS NOT NULL THEN count ELSE 0 END) as detailed')
            ->groupByRaw('DATE(date)')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row): array => [
                (string) $row->day => ['total' => (int) $row->total, 'detailed' => (int) $row->detailed],
            ]);
    }

    /**
     * @param  Collection<string, array{total: int, detailed: int}>  $totals
     * @return array{eggs: int, days: int, average: float}
     */
    private function summarise(Collection $totals, Carbon $from, Carbon $to): array
    {
        $logged = $totals->filter(
            fn (array $day, string $date): bool => $date >= $from->toDateString() && $date <= $to->toDateString()
        );
        $eggs = (int) $logged->sum('total');

        return [
            'eggs' => $eggs,
            'days' => $logged->count(),
            'average' => $logged->isEmpty() ? 0.0 : round($eggs / $logged->count(), 1),
        ];
    }

    /**
     * @param  Collection<string, array{total: int, detailed: int}>  $totals
     * @return list<array{date: string, weekday: string, full: string, isToday: bool, total: ?int, isMissing: bool, detailed: int}>
     */
    private function getLastSevenDays(Collection $totals, Carbon $today, ?Carbon $firstEntry): array
    {
        return collect(range(6, 0))
            ->map(function (int $daysAgo) use ($totals, $today, $firstEntry): array {
                $date = $today->copy()->subDays($daysAgo);
                $day = $totals->get($date->toDateString());

                return [
                    'date' => $date->toDateString(),
                    'weekday' => $date->translatedFormat('D'),
                    'full' => $date->translatedFormat('l'),
                    'isToday' => $daysAgo === 0,
                    'total' => $day['total'] ?? null,
                    'isMissing' => $day === null && $this->isOverdue($date, $today, $firstEntry),
                    'detailed' => $day['detailed'] ?? 0,
                ];
            })
            ->all();
    }

    /**
     * @param  Collection<string, array{total: int, detailed: int}>  $totals
     * @return array{bars: list<array{label: string, total: ?int, isMissing: bool, height: float}>, ticks: list<int>, summary: array{eggs: int, days: int, average: float}, averageHeight: float, missing: int}
     */
    private function getChart(Collection $totals, Carbon $today, ?Carbon $firstEntry): array
    {
        $from = $today->copy()->subDays(self::CHART_DAYS - 1);
        $summary = $this->summarise($totals, $from, $today);
        $dates = collect(CarbonPeriod::create($from, $today));
        $ticks = $this->getTicks((float) $dates->max(fn ($date) => $totals->get($date->toDateString())['total'] ?? 0));
        $top = max($ticks);

        $bars = $dates->map(function ($date) use ($totals, $top, $today, $firstEntry): array {
            $total = $totals->get($date->toDateString())['total'] ?? null;

            return [
                'label' => $date->translatedFormat(__('dashboard_v2.dates.short')),
                'total' => $total,
                'isMissing' => $total === null && $this->isOverdue($date, $today, $firstEntry),
                'height' => round(($total ?? 0) / $top * 100, 2),
            ];
        })->values()->all();

        return [
            'bars' => $bars,
            'ticks' => $ticks,
            'summary' => $summary,
            'averageHeight' => round($summary['average'] / $top * 100, 2),
            'missing' => collect($bars)->where('isMissing', true)->count(),
        ];
    }

    /**
     * Whether a day should have been logged by now: not today, and not before
     * the user started keeping records.
     */
    private function isOverdue(CarbonInterface $date, Carbon $today, ?Carbon $firstEntry): bool
    {
        return $firstEntry !== null && $date->lt($today) && $date->gte($firstEntry);
    }

    /**
     * Two to four round axis values from zero up to at least the highest value.
     *
     * @return list<int>
     */
    private function getTicks(float $highest): array
    {
        $step = 1;

        foreach ([1, 2, 3, 4, 5, 10, 20, 25, 50, 100, 200, 250, 500, 1000, 2000, 2500, 5000, 10000] as $candidate) {
            $step = $candidate;

            if ($candidate * 3 >= $highest) {
                break;
            }
        }

        return range(0, max(1, (int) ceil($highest / $step)) * $step, $step);
    }

    /**
     * Compares eggs per logged day, not sums, so a forgotten day doesn't read
     * as a drop in laying.
     *
     * @param  Collection<string, array{total: int, detailed: int}>  $totals
     * @return list<array{key: string, average: float, eggs: int, days: int, difference: ?float}>
     */
    private function getComparisons(Collection $totals, Carbon $today): array
    {
        $monthStart = $today->copy()->startOfMonth();
        $lastMonthStart = $monthStart->copy()->subMonth();

        $periods = [
            'week' => [
                [$today->copy()->subDays(6), $today],
                [$today->copy()->subDays(13), $today->copy()->subDays(7)],
            ],
            'month' => [
                [$monthStart, $today],
                [$lastMonthStart, $lastMonthStart->copy()->endOfMonth()],
            ],
        ];

        return collect($periods)
            ->map(function (array $period, string $key) use ($totals): array {
                $current = $this->summarise($totals, ...$period[0]);
                $previous = $this->summarise($totals, ...$period[1]);
                $difference = round($current['average'] - $previous['average'], 1);

                return [
                    'key' => $key,
                    'average' => $current['average'],
                    'eggs' => $current['eggs'],
                    'days' => $current['days'],
                    'difference' => $previous['days'] > 0 ? $difference : null,
                    'percent' => $previous['average'] > 0 ? (int) round($difference / $previous['average'] * 100) : null,
                ];
            })
            ->filter(fn (array $comparison): bool => $comparison['days'] > 0)
            ->values()
            ->all();
    }

    /**
     * @param  Collection<string, array{total: int, detailed: int}>  $totals
     * @return array{label: string, eggs: int, goal: int, percent: int, remaining: int}
     */
    private function getYear(User $user, Collection $totals, Carbon $today): array
    {
        $eggs = $this->summarise($totals, $today->copy()->startOfYear(), $today)['eggs'];
        $goal = (int) $user->yearly_egg_goal;

        return [
            'label' => (string) $today->year,
            'eggs' => $eggs,
            'goal' => $goal,
            'percent' => $goal > 0 ? min(100, (int) floor($eggs / $goal * 100)) : 0,
            'remaining' => max(0, $goal - $eggs),
        ];
    }

    /**
     * @param  Collection<string, array{total: int, detailed: int}>  $totals
     * @return array{month: string, earned: float, spent: float, balance: float, unpaidCount: int, unpaidAmount: float, freeEggs: int, eggValue: float, eggPrice: float, months: list<array<string, mixed>>, ticks: list<int>, hasHistory: bool}
     */
    private function getMoney(User $user, Collection $totals, Carbon $today): array
    {
        $monthStart = $today->copy()->startOfMonth();
        $from = $monthStart->copy()->subMonths(self::MONEY_MONTHS - 1);
        $until = $today->copy()->endOfMonth();

        $sales = $user->sales()
            ->where('sale_date', '>=', $from->toDateString())
            ->whereDate('sale_date', '<=', $until->toDateString())
            ->selectRaw('DATE(sale_date) as day, SUM(total_amount) as amount')
            ->selectRaw('SUM(CASE WHEN total_amount = 0 THEN dozen_count * 12 + individual_count ELSE 0 END) as free_eggs')
            ->groupByRaw('DATE(sale_date)')
            ->toBase()
            ->get()
            ->groupBy(fn (object $row): string => substr($row->day, 0, 7));

        $expenses = $user->expenses()
            ->where('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $until->toDateString())
            ->selectRaw('DATE(date) as day, SUM(amount) as amount')
            ->groupByRaw('DATE(date)')
            ->toBase()
            ->get()
            ->groupBy(fn (object $row): string => substr($row->day, 0, 7));

        $unpaid = $user->sales()
            ->where('paid', false)
            ->where('total_amount', '>', 0)
            ->selectRaw('COUNT(*) as sales, COALESCE(SUM(total_amount), 0) as amount')
            ->first();

        $months = collect(range(self::MONEY_MONTHS - 1, 0))->map(function (int $monthsAgo) use ($monthStart, $sales, $expenses): array {
            $month = $monthStart->copy()->subMonths($monthsAgo);
            $key = $month->format('Y-m');

            return [
                'label' => $month->translatedFormat('M'),
                'name' => $month->translatedFormat('F Y'),
                'earned' => round((float) $sales->get($key)?->sum('amount'), 2),
                'spent' => round((float) $expenses->get($key)?->sum('amount'), 2),
            ];
        });

        $ticks = $this->getTicks((float) $months->max(fn (array $month): float => max($month['earned'], $month['spent'])));
        $top = max($ticks);
        $current = $months->last();
        $eggPrice = (float) ($user->egg_price ?? 0.30);

        return [
            'month' => $monthStart->translatedFormat('F'),
            'earned' => $current['earned'],
            'spent' => $current['spent'],
            'balance' => round($current['earned'] - $current['spent'], 2),
            'unpaidCount' => (int) $unpaid->sales,
            'unpaidAmount' => (float) $unpaid->amount,
            'freeEggs' => (int) $sales->get($monthStart->format('Y-m'))?->sum('free_eggs'),
            'eggValue' => round($this->summarise($totals, $monthStart, $today)['eggs'] * $eggPrice, 2),
            'eggPrice' => $eggPrice,
            'months' => $months->map(fn (array $month): array => [
                ...$month,
                'earnedHeight' => round($month['earned'] / $top * 100, 2),
                'spentHeight' => round($month['spent'] / $top * 100, 2),
            ])->all(),
            'ticks' => $ticks,
            'hasHistory' => $months->contains(fn (array $month): bool => $month['earned'] > 0 || $month['spent'] > 0),
        ];
    }

    /**
     * @return array{birds: int, hens: int}
     */
    private function getFlock(User $user): array
    {
        $flock = $user->flockBatches()->active()
            ->selectRaw('COALESCE(SUM(current_count), 0) as birds, COALESCE(SUM(hens_count), 0) as hens')
            ->first();

        return ['birds' => (int) $flock->birds, 'hens' => (int) $flock->hens];
    }

    /**
     * Latest sales, expenses and flock events in one list. Eggs are left out:
     * the last seven days are already on the page.
     *
     * @return Collection<int, array{type: string, date: Carbon, text: string, note: ?string, amount: ?string, href: string}>
     */
    private function getFarmLog(User $user): Collection
    {
        $sales = $user->sales()->with('customer')->latest('sale_date')->latest('id')->limit(self::LOG_ITEMS)->get()
            ->map(function ($sale): array {
                $eggs = $sale->dozen_count * 12 + $sale->individual_count;
                $isFree = (float) $sale->total_amount === 0.0;

                return [
                    'type' => $isFree ? 'gift' : 'sale',
                    'date' => $sale->sale_date,
                    'text' => trans_choice($isFree ? 'dashboard_v2.log.gave' : 'dashboard_v2.log.sold', $eggs),
                    'note' => match (true) {
                        ! $isFree && ! $sale->paid => __('dashboard_v2.log.unpaid'),
                        $sale->customer_id !== null => $sale->customer->name,
                        default => null,
                    },
                    'amount' => $isFree ? null : '+'.Money::usd($sale->total_amount),
                    'href' => route('app.crm.index'),
                ];
            });

        $expenses = $user->expenses()->latest('date')->latest('id')->limit(self::LOG_ITEMS)->get()
            ->map(fn ($expense): array => [
                'type' => 'expense',
                'date' => $expense->date,
                'text' => $expense->description ?: $expense->category,
                'note' => null,
                'amount' => '−'.Money::usd($expense->amount),
                'href' => route('app.expenses.index'),
            ]);

        $events = BatchEvent::query()->where('user_id', $user->id)->latest('date')->latest('id')->limit(self::LOG_ITEMS)->get()
            ->map(fn (BatchEvent $event): array => [
                'type' => 'flock',
                'date' => $event->date,
                'text' => $event->description,
                'note' => null,
                'amount' => null,
                'href' => route('app.batches.show', $event->batch_id),
            ]);

        return collect([...$sales, ...$expenses, ...$events])
            ->sortByDesc('date')
            ->take(self::LOG_ITEMS)
            ->values();
    }
}
