<?php

namespace App\Services;

use App\Enums\ExpenseCategory;
use App\Models\User;
use App\Support\SavingsPeriod;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * What a business sees on the savings page besides the totals of SavingsAnalysisService.
 */
final class ProfitReportService
{
    /** A shorter period says little month by month, so the chart then shows the year up to it. */
    private const FEWEST_MONTHS = 3;

    private const MONTHS_FOR_SHORT_PERIODS = 12;

    private const MOST_MONTHS = 24;

    /**
     * Null when the user doesn't keep chickens as a business.
     *
     * @return array{
     *     monthly: list<array{month: CarbonInterface, earned: float, spent: float, profit: float}>,
     *     costs: array{ofEarnings: bool, rows: list<array{label: string, total: float, share: float}>, left: array{total: float, share: float}|null},
     *     eggs: array{collected: int, sold: int, given: int, left: int, soldShare: float, givenShare: float, leftShare: float}|null,
     *     owed: float
     * }|null
     */
    public function for(User $user, SavingsPeriod $period): ?array
    {
        if (! $user->isBusiness()) {
            return null;
        }

        return [
            'monthly' => $this->monthly($user, $period),
            'costs' => $this->costs($user, $period),
            'eggs' => $this->eggs($user, $period),
            'owed' => (float) $user->sales()->owed()->sum('total_amount'),
        ];
    }

    /**
     * From the first month with a sale or an expense.
     *
     * @return list<array{month: CarbonInterface, earned: float, spent: float, profit: float}>
     */
    private function monthly(User $user, SavingsPeriod $period): array
    {
        $range = $this->chartRange($period);
        $earned = $this->totalsByMonth($user->sales(), 'sale_date', 'total_amount', $range);
        $spent = $this->totalsByMonth($user->expenses(), 'date', 'amount', $range);
        $months = [];

        for ($month = $range->from->copy()->startOfMonth(); $month <= $range->to; $month->addMonth()) {
            $key = $month->format('Y-m');

            if ($months === [] && ! isset($earned[$key]) && ! isset($spent[$key])) {
                continue;
            }

            $in = (float) ($earned[$key] ?? 0);
            $out = (float) ($spent[$key] ?? 0);
            $months[] = ['month' => $month->copy(), 'earned' => round($in, 2), 'spent' => round($out, 2), 'profit' => round($in - $out, 2)];
        }

        return $months;
    }

    private function chartRange(SavingsPeriod $period): SavingsPeriod
    {
        $to = $period->to?->isPast() ? $period->to->copy() : now()->endOfMonth();
        $monthsBack = fn (int $months) => $to->copy()->startOfMonth()->subMonths($months - 1);
        $earliest = $monthsBack(self::MOST_MONTHS);

        if ($period->from === null) {
            return new SavingsPeriod('chart', $earliest, $to);
        }

        if ($period->from > $monthsBack(self::FEWEST_MONTHS)->endOfMonth()) {
            return new SavingsPeriod('chart', $monthsBack(self::MONTHS_FOR_SHORT_PERIODS), $to->endOfMonth());
        }

        return new SavingsPeriod('chart', $period->from->max($earliest), $to);
    }

    /**
     * @return array<string, float|string> by month, as 2026-03
     */
    private function totalsByMonth(HasMany $records, string $date, string $amount, SavingsPeriod $range): array
    {
        return $range->constrain($records, $date)->toBase()
            ->selectRaw("substr({$date}, 1, 7) as month_key, SUM({$amount}) as total")
            ->groupByRaw("substr({$date}, 1, 7)")
            ->pluck('total', 'month_key')
            ->all();
    }

    /**
     * Each category as a share of what was earned, or of all expenses when nothing was.
     *
     * @return array{ofEarnings: bool, rows: list<array{label: string, total: float, share: float}>, left: array{total: float, share: float}|null}
     */
    private function costs(User $user, SavingsPeriod $period): array
    {
        $totals = $period->constrain($user->expenses(), 'date')->toBase()
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->orderBy('category')
            ->pluck('total', 'category')
            ->map(fn ($total): float => (float) $total)
            ->filter(fn (float $total): bool => $total > 0);

        $spent = $totals->sum();
        $earned = (float) $period->constrain($user->sales(), 'sale_date')->sum('total_amount');
        $whole = $earned > 0 ? $earned : $spent;
        $left = round($earned - $spent, 2);

        return [
            'ofEarnings' => $earned > 0,
            'rows' => $totals->map(fn (float $total, string $category): array => [
                'label' => ExpenseCategory::tryFrom($category)?->label() ?? ucfirst($category),
                'total' => $total,
                'share' => $total / $whole * 100,
            ])->values()->all(),
            'left' => $left > 0 ? ['total' => $left, 'share' => $left / $whole * 100] : null,
        ];
    }

    /**
     * More can be sold than was collected, from eggs of an earlier period. The shares then are of the eggs that went out.
     *
     * @return array{collected: int, sold: int, given: int, left: int, soldShare: float, givenShare: float, leftShare: float}|null
     */
    private function eggs(User $user, SavingsPeriod $period): ?array
    {
        $collected = (int) $period->constrain($user->eggEntries(), 'date')->sum('count');
        $out = $period->constrain($user->sales(), 'sale_date')->toBase()
            ->selectRaw('SUM(CASE WHEN total_amount > 0 THEN dozen_count * 12 + individual_count ELSE 0 END) as sold')
            ->selectRaw('SUM(CASE WHEN total_amount > 0 THEN 0 ELSE dozen_count * 12 + individual_count END) as given')
            ->first();

        $sold = (int) $out->sold;
        $given = (int) $out->given;
        $all = max($collected, $sold + $given);

        if ($all === 0) {
            return null;
        }

        $left = $all - $sold - $given;

        return [
            'collected' => $collected,
            'sold' => $sold,
            'given' => $given,
            'left' => $left,
            'soldShare' => $sold / $all * 100,
            'givenShare' => $given / $all * 100,
            'leftShare' => $left / $all * 100,
        ];
    }
}
