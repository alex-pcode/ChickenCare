<?php

namespace Tests\Feature;

use App\Models\EggEntry;
use App\Models\Expense;
use App\Models\FeedInventory;
use App\Models\FlockBatch;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardV2Test extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-17 12:00:00');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('app.dashboard.v2'))->assertRedirect(route('login'));
        $this->post(route('app.dashboard.v2.eggs'), ['date' => '2026-06-17', 'count' => 3])->assertRedirect(route('login'));
    }

    public function test_new_premium_user_sees_the_logger_and_setup_steps_only(): void
    {
        $user = User::factory()->premium()->create(['name' => 'Dana Hill']);

        $this->actingAs($user)->get(route('app.dashboard.v2'))
            ->assertOk()
            ->assertViewIs('dashboard.v2.index')
            ->assertSeeInOrder(["Here's your farm, Dana", __('dashboard_v2.overview.welcome'), __('dashboard_v2.logger.question'), __('dashboard_v2.setup.heading')])
            ->assertDontSee(__('dashboard_v2.compare.heading'))
            ->assertDontSee(__('dashboard_v2.log.heading'));
    }

    public function test_page_opens_with_an_overview_across_the_farm(): void
    {
        $user = User::factory()->premium()->create();
        $this->logEggs($user, '2026-06-16', 20);
        $this->logEggs($user, '2026-06-15', 25);
        FlockBatch::factory()->active()->create(['user_id' => $user->id, 'current_count' => 14, 'hens_count' => 12]);
        FlockBatch::factory()->archived()->create(['user_id' => $user->id, 'current_count' => 9, 'hens_count' => 9]);
        Sale::factory()->create(['user_id' => $user->id, 'sale_date' => '2026-06-05', 'total_amount' => 40, 'paid' => false]);

        $this->actingAs($user)->get(route('app.dashboard.v2'))
            ->assertOk()
            ->assertSeeInOrder([
                __('dashboard_v2.overview.eggs_waiting'),
                __('dashboard_v2.overview.week_eggs'), '45', '22.5 a day',
                'June so far', '+$40.00',
                __('dashboard_v2.overview.flock'), '14', '12 hens',
                __('dashboard_v2.overview.unpaid'), '$40.00', '1 sale',
                __('dashboard_v2.logger.question'),
            ]);
    }

    public function test_free_user_sees_the_premium_note_and_no_links_to_locked_pages(): void
    {
        $user = User::factory()->create(['tier' => 'free']);
        $this->logEggs($user, '2026-06-16', 4);

        $this->actingAs($user)->get(route('app.dashboard.v2'))
            ->assertOk()
            ->assertSee(__('dashboard_v2.premium.heading'))
            ->assertDontSee(__('dashboard_v2.setup.heading'))
            ->assertDontSee(route('app.expenses.index'), false)
            ->assertDontSee(route('app.flock.index'), false);
    }

    public function test_setup_steps_disappear_once_complete(): void
    {
        $user = User::factory()->premium()->create();
        $this->logEggs($user, '2026-06-16', 4);
        FlockBatch::factory()->create(['user_id' => $user->id]);
        Expense::factory()->create(['user_id' => $user->id, 'date' => '2026-06-01']);
        FeedInventory::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('app.dashboard.v2'))
            ->assertOk()
            ->assertDontSee(__('dashboard_v2.setup.heading'));
    }

    public function test_saving_eggs_creates_an_entry_and_returns_the_updated_board(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withHeaders(['HX-Request' => 'true'])
            ->post(route('app.dashboard.v2.eggs'), ['date' => '2026-06-17', 'count' => '07'])
            ->assertOk()
            ->assertViewIs('dashboard.v2.board')
            ->assertHeader('HX-Trigger')
            ->assertSee('7 eggs today');

        $this->assertSame([7], $this->countsOn($user, '2026-06-17'));
    }

    public function test_saving_without_htmx_redirects_back_to_the_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('app.dashboard.v2.eggs'), ['date' => '2026-06-15', 'count' => 0])
            ->assertRedirect(route('app.dashboard.v2'));

        $this->assertSame([0], $this->countsOn($user, '2026-06-15'));
    }

    public function test_saving_sets_the_day_total_so_repeating_it_never_double_counts(): void
    {
        $user = User::factory()->create();
        $payload = ['date' => '2026-06-17', 'count' => 9];

        $this->actingAs($user)->post(route('app.dashboard.v2.eggs'), $payload);
        $this->actingAs($user)->post(route('app.dashboard.v2.eggs'), $payload);
        $this->assertSame([9], $this->countsOn($user, '2026-06-17'));

        $this->actingAs($user)->post(route('app.dashboard.v2.eggs'), [...$payload, 'count' => 5]);
        $this->assertSame([5], $this->countsOn($user, '2026-06-17'));
    }

    public function test_entries_with_a_size_or_colour_are_left_alone(): void
    {
        $user = User::factory()->create();
        $detailed = $this->logEggs($user, '2026-06-17', 3, ['size' => 'large']);

        $this->actingAs($user)->post(route('app.dashboard.v2.eggs'), ['date' => '2026-06-17', 'count' => 8]);

        $this->assertSame(3, $detailed->fresh()->count);
        $this->assertSame([3, 5], $this->countsOn($user, '2026-06-17'));

        $this->actingAs($user)
            ->post(route('app.dashboard.v2.eggs'), ['date' => '2026-06-17', 'count' => 2])
            ->assertSessionHasErrors('count');
        $this->assertSame([3, 5], $this->countsOn($user, '2026-06-17'));
    }

    public function test_reducing_a_day_with_several_plain_entries_keeps_every_entry(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-17', 4);
        $this->logEggs($user, '2026-06-17', 3);

        $this->actingAs($user)->post(route('app.dashboard.v2.eggs'), ['date' => '2026-06-17', 'count' => 2]);

        $this->assertSame([2, 0], $this->countsOn($user, '2026-06-17'));
    }

    public function test_saving_only_touches_the_users_own_entries(): void
    {
        $other = User::factory()->create();
        $this->logEggs($other, '2026-06-17', 6);

        $this->actingAs(User::factory()->create())
            ->post(route('app.dashboard.v2.eggs'), ['date' => '2026-06-17', 'count' => 1]);

        $this->assertSame([6], $this->countsOn($other, '2026-06-17'));
    }

    public function test_invalid_input_shows_an_error_inside_the_logger(): void
    {
        $user = User::factory()->create();

        foreach ([['date' => '2026-06-18', 'count' => 3], ['date' => '2026-06-17', 'count' => -1], ['date' => '2026-06-17', 'count' => 1001], ['date' => '2026-06-17']] as $payload) {
            $this->actingAs($user)
                ->withHeaders(['HX-Request' => 'true'])
                ->post(route('app.dashboard.v2.eggs'), $payload)
                ->assertStatus(422)
                ->assertHeader('HX-Retarget', '#dv2-logger-errors');
        }

        $this->assertSame(0, $user->eggEntries()->count());
    }

    public function test_forgotten_days_do_not_look_like_a_drop_in_laying(): void
    {
        $user = User::factory()->create();

        foreach (range(7, 13) as $daysAgo) {
            $this->logEggs($user, now()->subDays($daysAgo)->toDateString(), 8);
        }

        foreach ([1, 2, 3] as $daysAgo) {
            $this->logEggs($user, now()->subDays($daysAgo)->toDateString(), 9);
        }

        $response = $this->actingAs($user)->get(route('app.dashboard.v2'))->assertOk();
        $week = collect($response->viewData('comparisons'))->firstWhere('key', 'week');

        $this->assertSame(9.0, $week['average']);
        $this->assertSame(1.0, $week['difference']);
        $this->assertSame(13, $week['percent']);
        $this->assertSame(3, collect($response->viewData('days'))->where('isMissing', true)->count());
        $response->assertSeeInOrder(['dv2-change--up', '+13%'], false);
    }

    public function test_a_drop_in_eggs_is_marked_as_down(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-08', 10);
        $this->logEggs($user, '2026-06-16', 8);

        $this->actingAs($user)->get(route('app.dashboard.v2'))
            ->assertOk()
            ->assertSeeInOrder(['dv2-change--down', '−20%'], false)
            ->assertDontSee('dv2-change--up', false);
    }

    public function test_no_percentage_without_an_earlier_period_to_compare(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-16', 8);

        $this->actingAs($user)->get(route('app.dashboard.v2'))
            ->assertOk()
            ->assertSee(__('dashboard_v2.compare.week_none'))
            ->assertDontSee('dv2-change', false);
    }

    public function test_days_before_the_first_entry_are_not_missing(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-14', 4);
        $this->logEggs($user, '2026-06-16', 4);

        $chart = $this->actingAs($user)->get(route('app.dashboard.v2'))->viewData('chart');

        $this->assertSame(1, $chart['missing']);
    }

    public function test_money_shows_whether_the_month_is_ahead(): void
    {
        $user = User::factory()->premium()->create();
        Sale::factory()->create(['user_id' => $user->id, 'sale_date' => '2026-06-05', 'total_amount' => 40, 'paid' => true]);
        Sale::factory()->create(['user_id' => $user->id, 'sale_date' => '2026-05-05', 'total_amount' => 12, 'paid' => false]);
        Sale::factory()->create(['user_id' => $user->id, 'sale_date' => '2026-06-06', 'total_amount' => 0, 'dozen_count' => 1, 'individual_count' => 2, 'paid' => true]);
        Expense::factory()->create(['user_id' => $user->id, 'date' => '2026-06-30', 'amount' => 15.5]);

        $response = $this->actingAs($user)->get(route('app.dashboard.v2'))
            ->assertOk()
            ->assertSee('You\'re $24.50 ahead in June');
        $money = $response->viewData('money');

        $this->assertSame(1, $money['unpaidCount']);
        $this->assertSame(12.0, $money['unpaidAmount']);
        $this->assertSame(14, $money['freeEggs']);
        $this->assertSame([12.0, 40.0], collect($money['months'])->pluck('earned')->slice(-2)->values()->all());
    }

    public function test_old_unpaid_sales_lead_the_money_panel_when_nothing_is_recent(): void
    {
        $user = User::factory()->premium()->create();
        Sale::factory()->count(2)->create(['user_id' => $user->id, 'sale_date' => '2025-10-05', 'total_amount' => 7.5, 'paid' => false]);

        $this->actingAs($user)->get(route('app.dashboard.v2'))
            ->assertOk()
            ->assertSee('2 sales are still to be paid')
            ->assertSee('href="'.route('app.crm.index').'#crm-owed"', false)
            ->assertSee('$15.00')
            ->assertDontSee('dv2-plot--money', false);
    }

    public function test_yearly_goal_progress_and_the_prompt_without_a_goal(): void
    {
        $user = User::factory()->withYearlyGoal(100)->create();
        $this->logEggs($user, '2026-01-01', 25);
        $this->logEggs($user, '2025-12-31', 50);

        $response = $this->actingAs($user)->get(route('app.dashboard.v2'))->assertSee('25 of 100 eggs');
        $this->assertSame(25, $response->viewData('year')['percent']);

        $user->update(['yearly_egg_goal' => null]);
        $this->actingAs($user)->get(route('app.dashboard.v2'))->assertSee(__('dashboard_v2.compare.set_goal'));
    }

    public function test_page_renders_in_serbian_with_every_string_translated(): void
    {
        $english = Arr::dot(require lang_path('en/dashboard_v2.php'));
        $serbian = Arr::dot(require lang_path('sr/dashboard_v2.php'));
        $this->assertSame(array_keys($english), array_keys($serbian));

        $user = User::factory()->premium()->create(['locale' => 'sr', 'name' => 'Aleksandar']);
        $this->logEggs($user, '2026-06-17', 21);

        $this->actingAs($user)->get(route('app.dashboard.v2'))
            ->assertOk()
            ->assertSeeInOrder(['Vaše gazdinstvo, Aleksandar', 'Jaja za 7 dana', 'Danas 21 jaje', 'Raniji unos'])
            ->assertDontSee('dashboard_v2.');
    }

    public function test_query_count_does_not_grow_with_the_records(): void
    {
        $user = User::factory()->premium()->create();
        $this->logEggs($user, '2026-06-16', 4);
        Sale::factory()->count(6)->create(['user_id' => $user->id, 'sale_date' => '2026-06-05']);
        Expense::factory()->count(6)->create(['user_id' => $user->id, 'date' => '2026-06-05']);

        $this->actingAs($user);
        DB::enableQueryLog();
        $this->get(route('app.dashboard.v2'))->assertOk();

        $this->assertLessThanOrEqual(16, count(DB::getQueryLog()));
    }

    public function test_overview_chicken_waves_once_after_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['play_welcome_animation' => true])
            ->get(route('app.dashboard.v2'))
            ->assertOk()
            ->assertViewHas('playWelcomeAnimation', true)
            ->assertSee('images/cute-chicken-waving-still.webp', false)
            ->assertSessionMissing('play_welcome_animation');

        $this->get(route('app.dashboard.v2'))->assertViewHas('playWelcomeAnimation', false);
    }

    public function test_current_dashboard_is_unchanged(): void
    {
        $this->actingAs(User::factory()->create())->get(route('app.dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.index');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function logEggs(User $user, string $date, int $count, array $attributes = []): EggEntry
    {
        return EggEntry::factory()->create([
            'user_id' => $user->id,
            'date' => $date,
            'count' => $count,
            'size' => null,
            'color' => null,
            ...$attributes,
        ]);
    }

    /**
     * @return list<int>
     */
    private function countsOn(User $user, string $date): array
    {
        return $user->eggEntries()->whereDate('date', $date)->orderBy('id')->pluck('count')->all();
    }
}
