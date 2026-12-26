<?php

namespace Tests\Unit;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use App\Services\CrmReportsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CrmReportsPerCustomerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<int, string>  $dates
     */
    #[DataProvider('saleDates')]
    public function test_average_days_between_purchases(array $dates, ?int $expected): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->for($user)->create();

        foreach ($dates as $date) {
            Sale::factory()->for($user)->create(['customer_id' => $customer->id, 'sale_date' => $date]);
        }

        $report = app(CrmReportsService::class)->perCustomer($user, $customer->id);

        $this->assertSame($expected, $report['avgDaysBetween']);
    }

    public function test_monthly_trend_has_six_different_months_on_the_last_day_of_a_month(): void
    {
        $this->travelTo('2026-12-31 12:00:00');

        $user = User::factory()->create();
        $customer = Customer::factory()->for($user)->create();
        Sale::factory()->for($user)->create(['customer_id' => $customer->id, 'sale_date' => '2026-11-10', 'total_amount' => 7.50]);

        $trend = collect(app(CrmReportsService::class)->perCustomer($user, $customer->id)['monthlyTrend']);

        $this->assertSame(['Jul 2026', 'Aug 2026', 'Sep 2026', 'Oct 2026', 'Nov 2026', 'Dec 2026'], $trend->pluck('month')->all());
        $this->assertSame(7.5, $trend->firstWhere('month', 'Nov 2026')['revenue']);
    }

    /**
     * @return array<string, array{0: array<int, string>, 1: int|null}>
     */
    public static function saleDates(): array
    {
        return [
            'no sales' => [[], null],
            'one sale' => [['2026-05-01'], null],
            'regular' => [['2026-05-01', '2026-05-20'], 19],
            'averaged, entered out of order' => [['2026-05-31', '2026-05-01', '2026-05-11'], 15],
            'same day' => [['2026-05-01', '2026-05-01'], 0],
        ];
    }
}
