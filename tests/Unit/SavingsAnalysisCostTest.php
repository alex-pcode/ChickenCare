<?php

namespace Tests\Unit;

use App\Models\EggEntry;
use App\Models\Expense;
use App\Models\Sale;
use App\Models\User;
use App\Services\SavingsAnalysisService;
use App\Support\SavingsPeriod;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SavingsAnalysisCostTest extends TestCase
{
    use LazilyRefreshDatabase;

    private SavingsAnalysisService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SavingsAnalysisService;
    }

    public function test_cost_per_egg_divides_expenses_by_eggs(): void
    {
        $user = User::factory()->premium()->withEggPrice(0.50)->create();
        EggEntry::factory()->create(['user_id' => $user->id, 'count' => 100, 'date' => now()]);
        Expense::factory()->create(['user_id' => $user->id, 'amount' => 30.00, 'date' => now()]);

        $result = $this->service->costAnalysis($user, SavingsPeriod::month(), 0.50);

        $this->assertEqualsWithDelta(0.30, $result['costPerEgg'], 0.001);
    }

    public function test_profit_per_egg_is_egg_price_minus_cost(): void
    {
        $user = User::factory()->premium()->withEggPrice(0.50)->create();
        EggEntry::factory()->create(['user_id' => $user->id, 'count' => 100, 'date' => now()]);
        Expense::factory()->create(['user_id' => $user->id, 'amount' => 30.00, 'date' => now()]);

        $result = $this->service->costAnalysis($user, SavingsPeriod::month(), 0.50);

        // 0.50 - (30/100) = 0.50 - 0.30 = 0.20
        $this->assertEqualsWithDelta(0.20, $result['profitPerEgg'], 0.001);
        $this->assertTrue($result['profitPositive']);
    }

    public function test_negative_profit_per_egg(): void
    {
        $user = User::factory()->premium()->withEggPrice(0.20)->create();
        EggEntry::factory()->create(['user_id' => $user->id, 'count' => 100, 'date' => now()]);
        Expense::factory()->create(['user_id' => $user->id, 'amount' => 50.00, 'date' => now()]);

        $result = $this->service->costAnalysis($user, SavingsPeriod::month(), 0.20);

        // 0.20 - (50/100) = 0.20 - 0.50 = -0.30
        $this->assertEqualsWithDelta(-0.30, $result['profitPerEgg'], 0.001);
        $this->assertFalse($result['profitPositive']);
    }

    public function test_business_profit_per_egg_comes_from_sales(): void
    {
        $user = User::factory()->premium()->business()->withEggPrice(0.50)->create();
        EggEntry::factory()->create(['user_id' => $user->id, 'count' => 100, 'date' => now()]);
        Expense::factory()->create(['user_id' => $user->id, 'amount' => 10.00, 'date' => now()]);
        Sale::factory()->create(['user_id' => $user->id, 'sale_date' => now(), 'total_amount' => 25.00]);
        // Given away, and sold outside the period
        Sale::factory()->create(['user_id' => $user->id, 'sale_date' => now(), 'total_amount' => 0]);
        Sale::factory()->create(['user_id' => $user->id, 'sale_date' => now()->subYear(), 'total_amount' => 500.00]);

        $result = $this->service->costAnalysis($user, SavingsPeriod::month(), 0.50);
        $summary = $this->service->financialSummary($user, SavingsPeriod::month());

        // (25 - 10) / 100, whatever the egg price is
        $this->assertEqualsWithDelta(0.15, $result['profitPerEgg'], 0.001);
        $this->assertTrue($result['profitPositive']);
        $this->assertEqualsWithDelta($summary['netResult'], $result['profitPerEgg'] * $summary['totalEggs'], 0.001);
    }

    public function test_business_without_sales_loses_the_cost_of_every_egg(): void
    {
        $user = User::factory()->premium()->business()->create();
        EggEntry::factory()->create(['user_id' => $user->id, 'count' => 100, 'date' => now()]);
        Expense::factory()->create(['user_id' => $user->id, 'amount' => 10.00, 'date' => now()]);

        $result = $this->service->costAnalysis($user, SavingsPeriod::month(), 0.50);

        $this->assertEqualsWithDelta(-0.10, $result['profitPerEgg'], 0.001);
        $this->assertFalse($result['profitPositive']);
    }

    public function test_sales_do_not_change_the_profit_per_egg_of_a_hobby(): void
    {
        $user = User::factory()->premium()->hobby()->create();
        EggEntry::factory()->create(['user_id' => $user->id, 'count' => 100, 'date' => now()]);
        Expense::factory()->create(['user_id' => $user->id, 'amount' => 10.00, 'date' => now()]);
        Sale::factory()->create(['user_id' => $user->id, 'sale_date' => now(), 'total_amount' => 25.00]);

        $result = $this->service->costAnalysis($user, SavingsPeriod::month(), 0.50);

        $this->assertEqualsWithDelta(0.40, $result['profitPerEgg'], 0.001);
    }

    public function test_eggs_to_break_even(): void
    {
        $user = User::factory()->premium()->create();
        EggEntry::factory()->create(['user_id' => $user->id, 'count' => 50, 'date' => now()]);
        Expense::factory()->create(['user_id' => $user->id, 'amount' => 100.00, 'date' => now()]);

        $result = $this->service->costAnalysis($user, SavingsPeriod::month(), 0.50);

        // ceil(100 / 0.50) = 200
        $this->assertEquals(200, $result['eggsToBreakEven']);
        $this->assertSame(-150, $result['eggsPastBreakEven']);
    }

    public function test_a_business_covers_its_costs_at_the_average_price_it_sold_for(): void
    {
        $user = User::factory()->premium()->business()->create();
        Expense::factory()->create(['user_id' => $user->id, 'amount' => 10.00, 'date' => now()]);

        // Its own price until something was sold
        $before = $this->service->costAnalysis($user, SavingsPeriod::month(), 0.50);
        $this->assertSame(20, $before['eggsToBreakEven']);
        $this->assertSame(-20, $before['eggsPastBreakEven']);
        $this->assertNull($before['averagePrice']);
        $this->assertNull($before['margin']);

        Sale::factory()->create(['user_id' => $user->id, 'sale_date' => now(), 'total_amount' => 40.00, 'dozen_count' => 8, 'individual_count' => 4]);
        Sale::factory()->create(['user_id' => $user->id, 'sale_date' => now(), 'total_amount' => 0, 'dozen_count' => 5]);

        $after = $this->service->costAnalysis($user, SavingsPeriod::month(), 0.50);
        $this->assertEqualsWithDelta(0.40, $after['averagePrice'], 0.0001);
        $this->assertSame(25, $after['eggsToBreakEven']);
        $this->assertSame(75, $after['eggsPastBreakEven']); // 100 sold, not counting the ones given away
        $this->assertEqualsWithDelta(75.0, $after['margin'], 0.001);
    }

    public function test_no_cost_data_when_zero_eggs(): void
    {
        $user = User::factory()->premium()->create();
        Expense::factory()->create(['user_id' => $user->id, 'amount' => 50.00, 'date' => now()]);

        $result = $this->service->costAnalysis($user, SavingsPeriod::month(), 0.50);

        $this->assertNull($result['costPerEgg']);
        $this->assertNull($result['profitPerEgg']);
        $this->assertFalse($result['hasCostData']);
    }

    public function test_no_break_even_when_zero_expenses(): void
    {
        $user = User::factory()->premium()->create();
        EggEntry::factory()->create(['user_id' => $user->id, 'count' => 50, 'date' => now()]);

        $result = $this->service->costAnalysis($user, SavingsPeriod::month(), 0.50);

        $this->assertNull($result['eggsToBreakEven']);
        $this->assertFalse($result['hasBreakEvenData']);
    }

    public function test_no_break_even_when_zero_egg_price(): void
    {
        $user = User::factory()->premium()->create();
        Expense::factory()->create(['user_id' => $user->id, 'amount' => 50.00, 'date' => now()]);

        $result = $this->service->costAnalysis($user, SavingsPeriod::month(), 0.00);

        $this->assertNull($result['eggsToBreakEven']);
        $this->assertFalse($result['hasBreakEvenData']);
    }

    public function test_cost_analysis_respects_period_filter(): void
    {
        $user = User::factory()->premium()->create();
        // This month
        EggEntry::factory()->create(['user_id' => $user->id, 'count' => 50, 'date' => now()]);
        Expense::factory()->create(['user_id' => $user->id, 'amount' => 25.00, 'date' => now()]);
        // Last year — should not be included in month filter
        EggEntry::factory()->create(['user_id' => $user->id, 'count' => 200, 'date' => now()->subYear()]);
        Expense::factory()->create(['user_id' => $user->id, 'amount' => 100.00, 'date' => now()->subYear()]);

        $result = $this->service->costAnalysis($user, SavingsPeriod::month(), 0.50);

        // Only this month: 25/50 = 0.50
        $this->assertEqualsWithDelta(0.50, $result['costPerEgg'], 0.001);
    }

    public function test_all_null_for_empty_user(): void
    {
        $user = User::factory()->premium()->create();

        $result = $this->service->costAnalysis($user, SavingsPeriod::month(), 0.50);

        $this->assertNull($result['costPerEgg']);
        $this->assertNull($result['profitPerEgg']);
        $this->assertNull($result['eggsToBreakEven']);
        $this->assertFalse($result['hasCostData']);
        $this->assertFalse($result['hasBreakEvenData']);
    }
}
