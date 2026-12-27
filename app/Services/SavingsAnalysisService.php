<?php

namespace App\Services;

use App\Enums\BatchAgeAtAcquisition;
use App\Models\User;
use App\Support\SavingsPeriod;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class SavingsAnalysisService
{
    /**
     * @return array{totalEggs: int, eggValue: float, actualRevenue: float, totalExpenses: float, netResult: float, isBusinessGoal: bool, eggPrice: float}
     */
    public function financialSummary(User $user, SavingsPeriod $period): array
    {
        $eggPrice = (float) ($user->egg_price ?? 0.30);
        $isBusinessGoal = $user->isBusiness();

        // Query eggs for period
        $eggsQuery = $user->eggEntries();
        if ($period->from) {
            $eggsQuery->where('date', '>=', $period->from);
        }
        if ($period->to) {
            $eggsQuery->where('date', '<=', $period->to);
        }
        $totalEggs = (int) $eggsQuery->sum('count');
        $eggValue = $totalEggs * $eggPrice;

        $actualRevenue = $this->salesRevenue($user, $period);

        // Query expenses for period
        $expensesQuery = $user->expenses();
        if ($period->from) {
            $expensesQuery->where('date', '>=', $period->from);
        }
        if ($period->to) {
            $expensesQuery->where('date', '<=', $period->to);
        }
        $totalExpenses = (float) $expensesQuery->sum('amount');

        // Net result depends on goal
        $netResult = $isBusinessGoal
            ? $actualRevenue - $totalExpenses
            : $eggValue - $totalExpenses;

        return [
            'totalEggs' => $totalEggs,
            'eggValue' => $eggValue,
            'actualRevenue' => $actualRevenue,
            'totalExpenses' => $totalExpenses,
            'netResult' => $netResult,
            'isBusinessGoal' => $isBusinessGoal,
            'eggPrice' => $eggPrice,
        ];
    }

    /**
     * @return array{daysGone: int, freeEggs: int, omelettes: int, comedyHours: int, chickensSaved: int, flocksRaised: int}
     */
    public function lifetimeImpact(User $user): array
    {
        $firstEgg = $user->eggEntries()->orderBy('date')->value('date');
        $lastEgg = $user->eggEntries()->orderByDesc('date')->value('date');
        $daysGone = ($firstEgg && $lastEgg)
            ? Carbon::parse($firstEgg)->diffInDays(Carbon::parse($lastEgg)) + 1
            : 0;

        $lifetimeEggs = (int) $user->eggEntries()->sum('count');

        $eggsSold = (int) $user->sales()
            ->where('total_amount', '>', 0)
            ->selectRaw('COALESCE(SUM(dozen_count * 12 + individual_count), 0) as total')
            ->value('total');

        $freeEggs = (int) $user->sales()
            ->where('total_amount', 0)
            ->selectRaw('COALESCE(SUM(dozen_count * 12 + individual_count), 0) as total')
            ->value('total');

        $consumed = $lifetimeEggs - $eggsSold - $freeEggs;
        $omelettes = max(0, (int) floor($consumed / 5));

        $comedyHours = (int) floor($daysGone * 0.5);

        $chickensSaved = (int) $user->flockBatches()->sum('initial_count');

        $flocksRaised = (int) $user->flockBatches()
            ->where('age_at_acquisition', BatchAgeAtAcquisition::Chick->value)
            ->count();

        return [
            'daysGone' => $daysGone,
            'freeEggs' => $freeEggs,
            'omelettes' => $omelettes,
            'comedyHours' => $comedyHours,
            'chickensSaved' => $chickensSaved,
            'flocksRaised' => $flocksRaised,
        ];
    }

    /**
     * Profit per egg is the net result of financialSummary() spread over the eggs collected: a business
     * earns what it sold, anyone else saves the price of every egg. In the same way, a business covers its
     * costs at the average price it sold for, and at its own price until it has sold something. Eggs past
     * break even are negative while there are still eggs to go.
     *
     * @return array{costPerEgg: float|null, profitPerEgg: float|null, eggsToBreakEven: int|null, eggsPastBreakEven: int|null, hasCostData: bool, hasBreakEvenData: bool, profitPositive: bool, averagePrice: float|null, margin: float|null}
     */
    public function costAnalysis(User $user, SavingsPeriod $period, float $eggPrice): array
    {
        // Reuse the same period-scoped queries
        $eggsQuery = $user->eggEntries();
        if ($period->from) {
            $eggsQuery->where('date', '>=', $period->from);
        }
        if ($period->to) {
            $eggsQuery->where('date', '<=', $period->to);
        }
        $totalEggs = (int) $eggsQuery->sum('count');

        $expensesQuery = $user->expenses();
        if ($period->from) {
            $expensesQuery->where('date', '>=', $period->from);
        }
        if ($period->to) {
            $expensesQuery->where('date', '<=', $period->to);
        }
        $totalExpenses = (float) $expensesQuery->sum('amount');

        // Cost per egg
        $costPerEgg = $totalEggs > 0 ? $totalExpenses / $totalEggs : null;

        $isBusiness = $user->isBusiness();
        $revenue = $isBusiness ? $this->salesRevenue($user, $period) : 0.0;
        $eggsSold = $isBusiness ? $this->eggsSold($user, $period) : 0;
        $averagePrice = $eggsSold > 0 ? $revenue / $eggsSold : null;

        // Profit per egg
        $profitPerEgg = null;
        if ($totalEggs > 0) {
            $profitPerEgg = $isBusiness ? ($revenue - $totalExpenses) / $totalEggs : $eggPrice - $costPerEgg;
        }

        // Eggs to break even
        $eggPrice = $averagePrice ?? $eggPrice;
        $eggsToBreakEven = ($totalExpenses > 0 && $eggPrice > 0)
            ? (int) ceil(round($totalExpenses / $eggPrice, 6))
            : null;

        return [
            'costPerEgg' => $costPerEgg,
            'profitPerEgg' => $profitPerEgg,
            'eggsToBreakEven' => $eggsToBreakEven,
            'eggsPastBreakEven' => $eggsToBreakEven === null ? null : ($isBusiness ? $eggsSold : $totalEggs) - $eggsToBreakEven,
            'hasCostData' => $totalEggs > 0,
            'hasBreakEvenData' => $totalExpenses > 0 && $eggPrice > 0,
            'profitPositive' => $profitPerEgg !== null && $profitPerEgg >= 0,
            'averagePrice' => $averagePrice,
            'margin' => $revenue > 0 ? ($revenue - $totalExpenses) / $revenue * 100 : null,
        ];
    }

    private function salesRevenue(User $user, SavingsPeriod $period): float
    {
        return (float) $period->constrain($user->sales(), 'sale_date')->sum('total_amount');
    }

    /**
     * Without the eggs that were given away.
     */
    private function eggsSold(User $user, SavingsPeriod $period): int
    {
        return (int) $period->constrain($user->sales(), 'sale_date')
            ->where('total_amount', '>', 0)
            ->sum(DB::raw('dozen_count * 12 + individual_count'));
    }
}
