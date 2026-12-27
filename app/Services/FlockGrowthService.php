<?php

namespace App\Services;

use App\Enums\BatchAgeAtAcquisition;
use App\Enums\ExpenseCategory;
use App\Models\FlockBatch;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * What a keeper's own records say about their flock, for working out whether more
 * birds would pay off. Anything the records can't answer comes back as null.
 */
final class FlockGrowthService
{
    private const EGG_DAYS = 30;

    private const MIN_EGG_DAYS = 7;

    private const FEED_DAYS = 90;

    private const MIN_FEED_PURCHASES = 2;

    private const DAYS_A_MONTH = 365 / 12;

    /** No hen lays more than about one egg a day, so above this the flock or the egg log is incomplete */
    private const MAX_EGGS_A_WEEK = 7.5;

    private const MAX_LAYING_DELAY_MONTHS = 14;

    /**
     * @return array{
     *     hens: int,
     *     birds: int,
     *     eggsAWeek: ?float,
     *     eggDays: int,
     *     eggsPerHen: ?float,
     *     soldAWeek: float,
     *     feedPerBird: ?float,
     *     feedDays: int,
     *     eggPrice: float,
     *     bought: array<string, array{price: ?float, paidOn: ?string, layingAfter: ?float}>,
     *     chicksBought: int,
     *     chicksKept: int
     * }
     */
    public function today(User $user): array
    {
        $batches = $user->flockBatches()->get([
            'acquisition_date', 'initial_count', 'current_count', 'hens_count', 'brooding_count',
            'age_at_acquisition', 'expected_laying_start_date', 'actual_laying_start_date', 'cost', 'is_active',
        ]);
        $active = $batches->where('is_active', true);
        $birds = (int) $active->sum('current_count');
        $hens = (int) $active
            ->filter($this->shouldBeLaying(...))
            ->sum(fn (FlockBatch $batch): int => max(0, $batch->hens_count - $batch->brooding_count));
        $chicks = $batches->where('age_at_acquisition', BatchAgeAtAcquisition::Chick);

        return [
            'hens' => $hens,
            'birds' => $birds,
            ...$this->eggs($user, $hens),
            'soldAWeek' => $this->soldAWeek($user),
            ...$this->feed($user, $birds),
            'eggPrice' => (float) ($user->egg_price ?? 0.30),
            'bought' => $this->bought($batches),
            'chicksBought' => (int) $chicks->sum('initial_count'),
            'chicksKept' => (int) $chicks->where('is_active', true)->sum('current_count'),
        ];
    }

    private function shouldBeLaying(FlockBatch $batch): bool
    {
        $start = $batch->actual_laying_start_date ?? $batch->expected_laying_start_date;

        return $start !== null
            ? $start->lte(today())
            : $batch->age_at_acquisition === BatchAgeAtAcquisition::Adult;
    }

    /**
     * The average counts only the days with an entry, like the dashboard does.
     *
     * @return array{eggsAWeek: ?float, eggDays: int, eggsPerHen: ?float}
     */
    private function eggs(User $user, int $hens): array
    {
        $log = $user->eggEntries()
            ->whereDate('date', '>', today()->subDays(self::EGG_DAYS)->toDateString())
            ->whereDate('date', '<=', today()->toDateString())
            ->selectRaw('COALESCE(SUM(count), 0) as eggs, COUNT(DISTINCT DATE(date)) as days')
            ->toBase()
            ->first();
        $days = (int) $log->days;

        if ($days < self::MIN_EGG_DAYS || (int) $log->eggs === 0) {
            return ['eggsAWeek' => null, 'eggDays' => $days, 'eggsPerHen' => null];
        }

        $eggsAWeek = $log->eggs / $days * 7;
        $eggsPerHen = $hens > 0 ? $eggsAWeek / $hens : null;

        return [
            'eggsAWeek' => round($eggsAWeek, 1),
            'eggDays' => $days,
            'eggsPerHen' => $eggsPerHen !== null && $eggsPerHen <= self::MAX_EGGS_A_WEEK ? round($eggsPerHen, 2) : null,
        ];
    }

    private function soldAWeek(User $user): float
    {
        $sold = (int) $user->sales()
            ->whereDate('sale_date', '>', today()->subDays(self::EGG_DAYS)->toDateString())
            ->whereDate('sale_date', '<=', today()->toDateString())
            ->where('total_amount', '>', 0)
            ->selectRaw('COALESCE(SUM(dozen_count * 12 + individual_count), 0) as eggs')
            ->value('eggs');

        return round($sold / self::EGG_DAYS * 7, 1);
    }

    /**
     * What feed costs per bird, over the whole period if they were already buying feed
     * before it, or else since their first purchase in it.
     *
     * @return array{feedPerBird: ?float, feedDays: int}
     */
    private function feed(User $user, int $birds): array
    {
        $from = today()->subDays(self::FEED_DAYS)->toDateString();
        $spending = $user->expenses()
            ->where('category', ExpenseCategory::Feed->value)
            ->whereDate('date', '>', today()->subDays(self::FEED_DAYS * 2)->toDateString())
            ->whereDate('date', '<=', today()->toDateString())
            ->selectRaw('COALESCE(SUM(CASE WHEN DATE(date) > ? THEN amount ELSE 0 END), 0) as amount', [$from])
            ->selectRaw('COUNT(CASE WHEN DATE(date) > ? THEN 1 END) as purchases', [$from])
            ->selectRaw('COUNT(CASE WHEN DATE(date) <= ? THEN 1 END) as earlier', [$from])
            ->selectRaw('MIN(CASE WHEN DATE(date) > ? THEN DATE(date) END) as first', [$from])
            ->toBase()
            ->first();

        if ($birds === 0 || (int) $spending->purchases < self::MIN_FEED_PURCHASES || (float) $spending->amount <= 0) {
            return ['feedPerBird' => null, 'feedDays' => 0];
        }

        $days = (int) $spending->earlier > 0
            ? self::FEED_DAYS
            : (int) max(ceil(self::DAYS_A_MONTH), Carbon::parse($spending->first)->diffInDays(today()) + 1);

        return [
            'feedPerBird' => round($spending->amount / $days * self::DAYS_A_MONTH / $birds, 2),
            'feedDays' => $days,
        ];
    }

    /**
     * The last price paid per bird and the usual wait for the first egg, per age at purchase.
     *
     * @param  Collection<int, FlockBatch>  $batches
     * @return array<string, array{price: ?float, paidOn: ?string, layingAfter: ?float}>
     */
    private function bought(Collection $batches): array
    {
        return collect(BatchAgeAtAcquisition::cases())->mapWithKeys(function (BatchAgeAtAcquisition $age) use ($batches): array {
            $group = $batches->where('age_at_acquisition', $age);
            $paid = $group
                ->filter(fn (FlockBatch $batch): bool => (float) $batch->cost > 0 && $batch->initial_count > 0)
                ->sortByDesc('acquisition_date')
                ->first();
            $layingAfter = $group
                ->filter(fn (FlockBatch $batch): bool => $batch->acquisition_date !== null && $batch->actual_laying_start_date !== null)
                ->map(fn (FlockBatch $batch): float => $batch->acquisition_date->diffInDays($batch->actual_laying_start_date) / self::DAYS_A_MONTH)
                ->filter(fn (float $months): bool => $months >= 0 && $months <= self::MAX_LAYING_DELAY_MONTHS)
                ->avg();

            return [$age->value => [
                'price' => $paid ? round((float) $paid->cost / $paid->initial_count, 2) : null,
                'paidOn' => $paid?->acquisition_date?->translatedFormat('F Y'),
                'layingAfter' => $layingAfter !== null ? round($layingAfter, 1) : null,
            ]];
        })->all();
    }
}
