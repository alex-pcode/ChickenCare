<?php

namespace Tests\Feature;

use App\Models\EggEntry;
use App\Models\Expense;
use App\Models\FlockBatch;
use App\Models\Sale;
use App\Models\User;
use App\Services\FlockGrowthService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class FlockGrowthServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-30 12:00:00');
    }

    public function test_without_records_everything_unknown_is_null(): void
    {
        $flock = $this->flock(User::factory()->create());

        $this->assertSame(0, $flock['hens']);
        $this->assertNull($flock['eggsAWeek']);
        $this->assertNull($flock['eggsPerHen']);
        $this->assertNull($flock['feedPerBird']);
        $this->assertSame(['price' => null, 'paidOn' => null, 'layingAfter' => null], $flock['bought']['adult']);
    }

    public function test_only_hens_that_should_be_laying_are_counted(): void
    {
        $user = User::factory()->create();
        $this->batch($user, ['hens_count' => 6, 'brooding_count' => 1, 'current_count' => 7, 'actual_laying_start_date' => '2026-01-01']);
        $this->batch($user, ['hens_count' => 4, 'current_count' => 4, 'age_at_acquisition' => 'adult']);
        $this->batch($user, ['hens_count' => 3, 'current_count' => 3, 'age_at_acquisition' => 'juvenile']);
        $this->batch($user, ['hens_count' => 2, 'current_count' => 2, 'expected_laying_start_date' => '2026-09-01']);
        $this->batch($user, ['hens_count' => 9, 'current_count' => 9, 'actual_laying_start_date' => '2026-01-01', 'is_active' => false]);
        $this->batch(User::factory()->create(), ['hens_count' => 8, 'current_count' => 8, 'age_at_acquisition' => 'adult']);

        $flock = $this->flock($user);

        $this->assertSame(9, $flock['hens']);
        $this->assertSame(16, $flock['birds']);
    }

    public function test_eggs_per_hen_uses_the_logged_days_of_the_last_30(): void
    {
        $user = User::factory()->create();
        $this->batch($user, ['hens_count' => 10, 'current_count' => 10, 'age_at_acquisition' => 'adult']);
        $this->logEggs($user, days: 10, count: 5);
        EggEntry::factory()->for($user)->create(['date' => '2026-05-31', 'count' => 500]);

        $flock = $this->flock($user);

        $this->assertSame(35.0, $flock['eggsAWeek']);
        $this->assertSame(10, $flock['eggDays']);
        $this->assertSame(3.5, $flock['eggsPerHen']);
    }

    public function test_too_few_days_or_impossible_laying_give_no_rate(): void
    {
        $user = User::factory()->create();
        $this->batch($user, ['hens_count' => 2, 'current_count' => 2, 'age_at_acquisition' => 'adult']);
        $this->logEggs($user, days: 6, count: 1);

        $this->assertNull($this->flock($user)['eggsAWeek']);

        $this->logEggs($user, days: 8, count: 10);
        $flock = $this->flock($user);

        $this->assertNotNull($flock['eggsAWeek']);
        $this->assertNull($flock['eggsPerHen']);
    }

    public function test_feed_is_shared_by_every_bird(): void
    {
        $user = User::factory()->create();
        $this->batch($user, ['hens_count' => 5, 'roosters_count' => 1, 'current_count' => 6]);
        $this->feed($user, '2026-06-10', 30);

        $this->assertNull($this->flock($user)['feedPerBird']);

        // Bought for the first time 73 days ago: 2.4 months
        $this->feed($user, '2026-04-19', 42);
        $flock = $this->flock($user);

        $this->assertSame(73, $flock['feedDays']);
        $this->assertSame(5.0, $flock['feedPerBird']);

        // They were buying before the period too, so all of it counts
        $this->feed($user, '2026-03-01', 1000);
        $this->assertSame(90, $this->flock($user)['feedDays']);
    }

    public function test_earlier_purchases_give_the_price_and_the_wait_for_eggs(): void
    {
        $user = User::factory()->create();
        $chicks = ['age_at_acquisition' => 'chick', 'initial_count' => 10, 'current_count' => 6];
        $this->batch($user, [...$chicks, 'acquisition_date' => '2025-01-01', 'actual_laying_start_date' => '2025-07-01', 'cost' => 50]);
        $this->batch($user, [...$chicks, 'acquisition_date' => '2025-10-01', 'cost' => 30]);
        $this->batch($user, [...$chicks, 'acquisition_date' => '2026-01-01', 'cost' => 0]);
        // Dates that can't be right are left out
        $this->batch($user, [...$chicks, 'acquisition_date' => '2025-09-01', 'actual_laying_start_date' => '2025-02-01', 'cost' => 0, 'is_active' => false]);

        $flock = $this->flock($user);

        $this->assertSame(['price' => 3.0, 'paidOn' => 'October 2025', 'layingAfter' => 6.0], $flock['bought']['chick']);
        $this->assertSame(40, $flock['chicksBought']);
        $this->assertSame(18, $flock['chicksKept']);
    }

    public function test_eggs_given_away_do_not_count_as_sold(): void
    {
        $user = User::factory()->create();
        Sale::factory()->for($user)->create(['sale_date' => '2026-06-20', 'dozen_count' => 5, 'individual_count' => 0, 'total_amount' => 15]);
        Sale::factory()->for($user)->create(['sale_date' => '2026-06-21', 'dozen_count' => 9, 'individual_count' => 0, 'total_amount' => 0]);

        $this->assertSame(14.0, $this->flock($user)['soldAWeek']);
    }

    /**
     * @return array<string, mixed>
     */
    private function flock(User $user): array
    {
        return app(FlockGrowthService::class)->today($user);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function batch(User $user, array $attributes): void
    {
        FlockBatch::factory()->for($user)->create([
            'acquisition_date' => '2025-06-01', 'age_at_acquisition' => 'chick', 'initial_count' => 10, 'cost' => 0,
            'hens_count' => 0, 'roosters_count' => 0, 'chicks_count' => 0, 'brooding_count' => 0,
            'expected_laying_start_date' => null, 'actual_laying_start_date' => null, ...$attributes,
        ]);
    }

    private function logEggs(User $user, int $days, int $count): void
    {
        foreach (range(0, $days - 1) as $daysAgo) {
            EggEntry::factory()->for($user)->create(['date' => today()->subDays($daysAgo)->toDateString(), 'count' => $count]);
        }
    }

    private function feed(User $user, string $date, float $amount): void
    {
        Expense::factory()->for($user)->create(['date' => $date, 'category' => 'Feed', 'amount' => $amount]);
    }
}
