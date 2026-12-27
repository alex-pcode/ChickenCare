<?php

namespace Tests\Unit;

use App\Models\Expense;
use App\Models\User;
use App\Support\RecordPeriod;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RecordPeriodTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_it_reads_a_year_and_a_month(): void
    {
        $year = RecordPeriod::tryFrom('2025');
        $this->assertSame(['2025-01-01', '2026-01-01'], [$year->from->toDateString(), $year->until->toDateString()]);

        $month = RecordPeriod::tryFrom('2024-12');
        $this->assertSame(['2024-12-01', '2025-01-01'], [$month->from->toDateString(), $month->until->toDateString()]);
    }

    #[DataProvider('nonsense')]
    public function test_anything_else_means_all_records(mixed $value): void
    {
        $this->assertNull(RecordPeriod::tryFrom($value));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function nonsense(): array
    {
        return ['nothing' => [null], 'empty' => [''], 'month 13' => ['2025-13'], 'a day' => ['2025-01-01'], 'words' => ["2025' OR 1"], 'line break' => ["2025\n"], 'a list' => [['2025']]];
    }

    public function test_it_keeps_the_first_and_last_day_and_lists_months_with_records(): void
    {
        $user = User::factory()->create();
        foreach (['2024-12-31', '2025-01-01', '2025-03-10', '2025-03-31', '2025-12-31', '2026-01-01'] as $date) {
            Expense::factory()->create(['user_id' => $user->id, 'date' => $date]);
        }
        Expense::factory()->create(['date' => '2023-05-05']);

        $count = fn (string $key): int => RecordPeriod::tryFrom($key)->constrain($user->expenses(), 'date')->count();
        $this->assertSame([4, 2, 1, 0], [$count('2025'), $count('2025-03'), $count('2025-12'), $count('2025-04')]);

        $months = fn (?string $chosen = null): array => array_map(fn (Carbon $month): string => $month->format('Y-m'), RecordPeriod::months($user->expenses(), 'date', RecordPeriod::tryFrom($chosen)));
        $this->assertSame(['2026-01', '2025-12', '2025-03', '2025-01', '2024-12'], $months());
        $this->assertSame($months(), $months('2025'));
        // Its last record was deleted while it was chosen
        $this->assertSame(['2026-01', '2025-12', '2025-04', '2025-03', '2025-01', '2024-12'], $months('2025-04'));
    }
}
