<?php

namespace Tests\Unit;

use App\Models\EggEntry;
use App\Models\Expense;
use App\Models\Sale;
use App\Models\User;
use App\Services\ProfitReportService;
use App\Support\SavingsPeriod;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfitReportServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-17 12:00:00');
        $this->user = User::factory()->premium()->business()->create();
    }

    public function test_only_a_business_has_a_report(): void
    {
        $this->assertNull($this->report(SavingsPeriod::month(), User::factory()->premium()->hobby()->create()));
    }

    public function test_an_empty_account(): void
    {
        $this->assertSame([
            'monthly' => [],
            'costs' => ['ofEarnings' => false, 'rows' => [], 'left' => null],
            'eggs' => null,
            'owed' => 0.0,
        ], $this->report(SavingsPeriod::month()));
    }

    public function test_each_month_has_what_came_in_and_went_out(): void
    {
        $this->sale('2026-03-31', 40);
        $this->expense('2026-03-01', 15.5);
        $this->expense('2026-05-31', 20);
        $this->sale('2026-06-17', 10);
        Sale::factory()->create(['sale_date' => '2026-06-01', 'total_amount' => 900]); // someone else's

        $months = $this->report(SavingsPeriod::year())['monthly'];

        // From the first month with a record, with the empty April in between
        $this->assertSame([
            ['2026-03', 40.0, 15.5, 24.5],
            ['2026-04', 0.0, 0.0, 0.0],
            ['2026-05', 0.0, 20.0, -20.0],
            ['2026-06', 10.0, 0.0, 10.0],
        ], array_map(fn (array $item): array => [$item['month']->format('Y-m'), $item['earned'], $item['spent'], $item['profit']], $months));
    }

    #[DataProvider('chartPeriods')]
    public function test_the_months_the_chart_covers(string $period, ?string $from, ?string $to, string $first, string $last, float $earned): void
    {
        foreach (['2023-01-15', '2025-06-30', '2025-07-01', '2026-01-10', '2026-03-10', '2026-03-20', '2026-06-10'] as $date) {
            $this->sale($date, 10);
        }

        $months = collect($this->report(SavingsPeriod::fromRequest($period, $from, $to))['monthly']);

        $this->assertSame([$first, $last], [$months->first()['month']->format('Y-m'), $months->last()['month']->format('Y-m')]);
        $this->assertSame($earned, $months->sum('earned'));
    }

    /**
     * @return array<string, array{string, ?string, ?string, string, string, float}>
     */
    public static function chartPeriods(): array
    {
        return [
            'a month shows the year up to it' => ['month', null, null, '2025-07', '2026-06', 50.0],
            'this year' => ['year', null, null, '2026-01', '2026-06', 40.0],
            'all time stops at two years' => ['all', null, null, '2025-06', '2026-06', 60.0],
            'chosen dates count to the day' => ['custom', '2026-01-11', '2026-03-15', '2026-03', '2026-03', 10.0],
            'a few chosen days show the year up to them' => ['custom', '2026-03-10', '2026-03-12', '2025-06', '2026-03', 50.0],
        ];
    }

    public function test_expenses_are_shares_of_what_was_earned(): void
    {
        $this->sale('2026-06-02', 200);
        $this->expense('2026-06-03', 30, 'Feed');
        $this->expense('2026-06-04', 20, 'Feed');
        $this->expense('2026-06-04', 10, 'Supplies');
        $this->expense('2026-05-31', 500, 'Equipment');

        $this->assertEquals([
            'ofEarnings' => true,
            'rows' => [
                ['label' => __('expenses.categories.feed'), 'total' => 50, 'share' => 25],
                ['label' => __('expenses.categories.supplies'), 'total' => 10, 'share' => 5],
            ],
            'left' => ['total' => 140, 'share' => 70],
        ], $this->report(SavingsPeriod::month())['costs']);
    }

    public function test_expenses_are_shares_of_the_spending_when_nothing_was_earned(): void
    {
        $this->expense('2026-06-03', 30, 'Feed');
        $this->expense('2026-06-04', 10, 'Supplies');

        $costs = $this->report(SavingsPeriod::month())['costs'];

        $this->assertFalse($costs['ofEarnings']);
        $this->assertEquals([75, 25], array_column($costs['rows'], 'share'));
        $this->assertNull($costs['left']);
    }

    public function test_where_the_eggs_went(): void
    {
        EggEntry::factory()->create(['user_id' => $this->user->id, 'date' => '2026-06-02', 'count' => 100]);
        $this->sale('2026-06-03', 12, dozens: 5, single: 2);
        $this->sale('2026-06-04', 0, single: 8);

        $this->assertEquals(
            ['collected' => 100, 'sold' => 62, 'given' => 8, 'left' => 30, 'soldShare' => 62, 'givenShare' => 8, 'leftShare' => 30],
            $this->report(SavingsPeriod::month())['eggs'],
        );
    }

    public function test_selling_more_eggs_than_were_collected(): void
    {
        EggEntry::factory()->create(['user_id' => $this->user->id, 'date' => '2026-06-02', 'count' => 10]);
        $this->sale('2026-06-03', 12, single: 15);
        $this->sale('2026-06-04', 0, single: 5);

        $eggs = $this->report(SavingsPeriod::month())['eggs'];

        $this->assertSame(0, $eggs['left']);
        $this->assertEquals([75, 25, 0], [$eggs['soldShare'], $eggs['givenShare'], $eggs['leftShare']]);
    }

    public function test_money_still_to_be_paid_is_from_any_time(): void
    {
        $this->sale('2024-01-03', 12, paid: false);
        $this->sale('2026-06-03', 8, paid: false);
        $this->sale('2026-06-03', 50);

        $this->assertSame(20.0, $this->report(SavingsPeriod::month())['owed']);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function report(SavingsPeriod $period, ?User $user = null): ?array
    {
        return app(ProfitReportService::class)->for($user ?? $this->user, $period);
    }

    private function sale(string $date, float $amount, int $dozens = 0, int $single = 0, bool $paid = true): void
    {
        Sale::factory()->create([
            'user_id' => $this->user->id, 'sale_date' => $date, 'total_amount' => $amount,
            'dozen_count' => $dozens, 'individual_count' => $single, 'paid' => $paid,
        ]);
    }

    private function expense(string $date, float $amount, string $category = 'Feed'): void
    {
        Expense::factory()->create(['user_id' => $this->user->id, 'date' => $date, 'amount' => $amount, 'category' => $category]);
    }
}
