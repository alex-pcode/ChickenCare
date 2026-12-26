<?php

namespace Tests\Unit;

use App\Models\Expense;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardServiceExpenseChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_expense_chart_covers_six_different_months_on_the_last_day_of_a_month(): void
    {
        $this->travelTo('2026-12-31 12:00:00');

        $user = User::factory()->create();
        Expense::factory()->for($user)->create(['date' => '2026-07-01', 'amount' => 20]);
        Expense::factory()->for($user)->create(['date' => '2026-11-10', 'amount' => 12.50]);
        Expense::factory()->for($user)->create(['date' => '2026-12-31', 'amount' => 4]);

        $chart = app(DashboardService::class)->getExpenseChartData($user);

        $this->assertSame(['Jul 2026', 'Aug 2026', 'Sep 2026', 'Oct 2026', 'Nov 2026', 'Dec 2026'], $chart['labels']);
        $this->assertSame([20.0, 0.0, 0.0, 0.0, 12.5, 4.0], $chart['datasets'][0]['data']);
    }

    public function test_expense_chart_is_empty_without_expenses(): void
    {
        $this->assertSame([], app(DashboardService::class)->getExpenseChartData(User::factory()->create()));
    }
}
