<?php

namespace Tests\Feature;

use App\Models\EggEntry;
use App\Models\FlockBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class EggsV2Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-17 12:00:00');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('app.eggs.v2'))->assertRedirect(route('login'));
        $this->post(route('app.eggs.v2.day'), ['date' => '2026-06-17', 'count' => 3])->assertRedirect(route('login'));
    }

    public function test_new_user_starts_on_today_with_an_empty_week(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('app.eggs.v2'))
            ->assertOk()
            ->assertViewIs('eggs.v2.index')
            ->assertSee(__('dashboard_v2.logger.question'))
            ->assertSee('Last 7 days')
            ->assertDontSee('ev2-year-title', false);

        $this->assertSame(0, $response->viewData('calendar')['missing']);
        $this->assertSame(6, $response->viewData('calendar')['empty']);
    }

    public function test_serbian_day_form_shows_additional_options(): void
    {
        $user = User::factory()->create(['locale' => 'sr']);

        $this->actingAs($user)->get(route('app.eggs.v2'))
            ->assertOk()
            ->assertSeeText('Dodatne opcije');
    }

    public function test_calendar_shows_day_totals_and_missing_days(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-10', 4);
        $this->logEggs($user, '2026-06-10', 3, ['size' => 'large']);
        $this->logEggs($user, '2026-06-12', 0);
        $this->logEggs(User::factory()->create(), '2026-06-11', 50);

        $month = $this->actingAs($user)->get(route('app.eggs.v2', ['view' => '2026-06']))->assertOk()->viewData('calendar');
        $cells = collect($month['cells'])->keyBy(fn (array $cell): int => $cell['date']->day);

        $this->assertSame(7, $month['eggs']);
        $this->assertSame(7, $cells[10]['total']);
        $this->assertNull($cells[11]['total']);
        $this->assertTrue($cells[11]['isMissing']);
        $this->assertSame(0, $cells[12]['total']);
        $this->assertFalse($cells[12]['isMissing']);
        $this->assertFalse($cells[9]['isMissing']);
        $this->assertFalse($cells[17]['isMissing']);
        $this->assertTrue($cells[18]['isFuture']);
        $this->assertSame(5, $month['missing']);
    }

    public function test_calendar_starts_on_the_last_seven_days(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-10', 10);
        $this->logEggs($user, '2026-06-11', 14);
        $this->logEggs($user, '2026-06-16', 10);

        $response = $this->actingAs($user)->get(route('app.eggs.v2'))
            ->assertSee('<option value="7" selected>Last 7 days</option>', false)
            ->assertSee('compared with the 7 days before')
            ->assertDontSee('ev2-month-previous', false);
        $calendar = $response->viewData('calendar');

        $this->assertSame(['2026-06-11', '2026-06-17'], [$calendar['cells'][0]['date']->toDateString(), end($calendar['cells'])['date']->toDateString()]);
        $this->assertSame([24, 20, 4], [$calendar['eggs'], $calendar['percent'], $calendar['missing']]);
    }

    public function test_calendar_can_show_thirty_days_or_a_month(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('app.eggs.v2', ['view' => '30']))->assertSee('<option value="30" selected>', false);
        $this->assertCount(30, $response->viewData('calendar')['cells']);
        $this->assertCount(12, $response->viewData('months'));

        $response = $this->actingAs($user)->get(route('app.eggs.v2', ['view' => '2024-02']))->assertSee('<option value="2024-02" selected>', false);
        $this->assertCount(29, $response->viewData('calendar')['cells']);

        $this->assertSame('7', $this->actingAs($user)->get(route('app.eggs.v2', ['view' => '14']))->viewData('calendar')['view']);
    }

    public function test_calendar_moves_to_the_month_of_an_older_day(): void
    {
        $user = User::factory()->create();

        foreach (['2026-06-11' => '7', '2026-06-10' => '2026-06', '2026-05-20' => '2026-05'] as $day => $view) {
            $this->assertSame($view, $this->actingAs($user)->get(route('app.eggs.v2', ['day' => $day]))->viewData('calendar')['view']);
        }

        $this->assertSame('30', $this->actingAs($user)->get(route('app.eggs.v2', ['view' => '30', 'day' => '2026-05-20']))->viewData('calendar')['view']);
    }

    public function test_month_is_compared_with_the_month_before(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-05-20', 10);
        $this->logEggs($user, '2026-06-16', 12);

        $this->actingAs($user)->get(route('app.eggs.v2', ['view' => '2026-06']))
            ->assertSeeInOrder(['dv2-change--up', '+20%', 'compared with the month before'], false);

        // The top panel always shows this month's change, so look at the calendar's own
        $response = $this->actingAs($user)->get(route('app.eggs.v2', ['view' => '2026-05']))
            ->assertSee('Your eggs<span class="dv2-sr">, May 2026</span>', false);
        $this->assertNull($response->viewData('calendar')['percent']);
    }

    public function test_year_adds_up_months_sizes_and_colours(): void
    {
        $user = User::factory()->create(['yearly_egg_goal' => 100, 'egg_price' => 0.5]);
        $this->logEggs($user, '2025-12-31', 40);
        $this->logEggs($user, '2026-02-01', 6, ['size' => 'large', 'color' => 'blue']);
        $this->logEggs($user, '2026-06-01', 18, ['color' => 'brown']);
        $this->logEggs($user, '2026-06-02', 6);

        $response = $this->actingAs($user)->get(route('app.eggs.v2'))->assertOk();
        $year = $response->viewData('year');

        $this->assertSame(30, $year['eggs']);
        $this->assertSame(15.0, $year['value']);
        $this->assertSame(70, $year['remaining']);
        $this->assertSame([0, 6, 0, 0, 0, 24], array_column(array_slice($year['months'], 0, 6), 'eggs'));
        $this->assertSame([
            ['key' => 'brown', 'eggs' => 18, 'percent' => 75],
            ['key' => 'blue', 'eggs' => 6, 'percent' => 25],
        ], $response->viewData('mix')['colors']);
        $this->assertSame([['key' => 'large', 'eggs' => 6, 'percent' => 100]], $response->viewData('mix')['sizes']);
    }

    public function test_goal_progress_uses_the_selected_days_month(): void
    {
        $user = User::factory()->create(['yearly_egg_goal' => 1200]);
        $this->logEggs($user, '2025-12-30', 40);
        $this->logEggs($user, '2026-02-01', 80);
        $this->logEggs($user, '2026-02-28', 25);
        $this->logEggs($user, '2026-06-01', 30);

        $response = $this->actingAs($user)->get(route('app.eggs.v2'))
            ->assertSeeInOrder(['dv2-stepper__count', 'June goal', '30 of 100 eggs', '70 eggs to go', 'type="submit"'], false);
        $this->assertSame(['month' => 'June', 'eggs' => 30, 'target' => 100, 'percent' => 30.0, 'remaining' => 70], $response->viewData('goal'));
        $this->assertSame(1200, $response->viewData('year')['goal']);
        $this->assertSame(135, $response->viewData('year')['eggs']);

        $response = $this->actingAs($user)->get(route('app.eggs.v2', ['day' => '2026-02-01']))
            ->assertSee('February goal');
        $this->assertSame(['month' => 'February', 'eggs' => 105, 'target' => 100, 'percent' => 100, 'remaining' => 0], $response->viewData('goal'));

        // Browsing the calendar alone leaves the entry date unchanged.
        $response = $this->actingAs($user)->get(route('app.eggs.v2', ['view' => '2025-12']));
        $this->assertSame(30, $response->viewData('goal')['eggs']);

        // An earlier year's day doesn't count towards it
        $this->actingAs($user)->get(route('app.eggs.v2', ['day' => '2025-12-30']))->assertDontSee('ev2-progress', false);
    }

    public function test_monthly_goal_rounds_to_whole_eggs_and_never_divides_by_zero(): void
    {
        $user = User::factory()->create(['yearly_egg_goal' => 100, 'locale' => 'sr']);

        $this->actingAs($user)->get(route('app.eggs.v2'))
            ->assertSee('Cilj za jun')
            ->assertSee('0 od 8 jaja');

        $user->update(['yearly_egg_goal' => 1]);
        $this->actingAs($user)->get(route('app.eggs.v2'))
            ->assertViewHas('goal', fn (array $goal): bool => $goal['target'] === 1);
    }

    public function test_every_view_has_the_same_row_between_the_facts_and_the_days(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-16', 8);

        $this->actingAs($user)->get(route('app.eggs.v2', ['view' => '7']))
            ->assertSeeInOrder(['id="ev2-view"', 'ev2-facts', 'ev2-calendar__move', '11 Jun – 17 Jun'], false)
            ->assertDontSee('ev2-month-previous', false);
        $this->actingAs($user)->get(route('app.eggs.v2', ['view' => '2026-06']))
            ->assertSeeInOrder(['id="ev2-view"', 'ev2-facts', 'ev2-calendar__move', 'ev2-month-previous'], false);
    }

    public function test_the_year_stays_below_the_calendar_in_every_view(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-15', 5);
        $this->logEggs($user, '2026-06-16', 10);

        foreach (['7', '30', '2026-06'] as $view) {
            $this->actingAs($user)->get(route('app.eggs.v2', ['view' => $view]))
                ->assertSeeInOrder(['class="ev2-main"', 'ev2-calendar__foot', 'ev2-row', 'ev2-year-title'], false);
        }
    }

    public function test_seven_days_are_bars_measured_against_the_best_day(): void
    {
        $user = User::factory()->create(['locale' => 'sr']);
        $this->logEggs($user, '2026-06-15', 5);
        $this->logEggs($user, '2026-06-16', 10);

        $this->actingAs($user)->get(route('app.eggs.v2', ['view' => '7']))
            ->assertSeeInOrder(['Vaša jaja', 'ev2-facts', 'Jaja', '15', 'Dnevno', '7,5', 'Najbolji dan', '10', 'height: 50%', 'height: 100%', 'ev2-calendar__foot', 'Manje', 'Više'], false);
        $this->actingAs($user)->get(route('app.eggs.v2', ['view' => '2026-06']))
            ->assertDontSee('height: 50%', false);
    }

    public function test_figures_compare_months_and_show_lay_rate_and_money_saved(): void
    {
        $user = User::factory()->premium()->create(['egg_price' => 0.50]);
        FlockBatch::factory()->active()->create(['user_id' => $user->id, 'hens_count' => 11, 'brooding_count' => 1, 'actual_laying_start_date' => '2026-01-01']);
        FlockBatch::factory()->active()->create(['user_id' => $user->id, 'hens_count' => 20, 'brooding_count' => 0, 'actual_laying_start_date' => null]);
        $this->logEggs($user, '2025-12-31', 100);
        $this->logEggs($user, '2026-05-01', 4);
        $this->logEggs($user, '2026-05-02', 4);
        $this->logEggs($user, '2026-06-16', 5);
        $this->logEggs($user, '2026-06-17', 7);

        // The same while an earlier year is on the calendar
        foreach (['7', '2025-12'] as $view) {
            $response = $this->actingAs($user)->get(route('app.eggs.v2', ['view' => $view]))
                ->assertSeeInOrder(['ev2-day', 'ev2-figures', 'Eggs this month', '12', '+50%', '8 last month to the 17th', 'Eggs in 2026', '20', '5 a day', '60%', '$10.00', 'ev2-calendar', 'ev2-year-title'], false);
            $figures = $response->viewData('figures');

            $this->assertSame(['previous' => 8, 'current' => 12, 'percent' => 50, 'comparedTo' => '17th'], $figures['months']);
            $this->assertSame(['label' => '2026', 'eggs' => 20, 'average' => 5.0], $figures['year']);
            $this->assertSame(['rate' => 60, 'hens' => 10], $figures['lay']);
            $this->assertSame(10.0, $figures['saved']);
        }
    }

    public function test_eggs_are_compared_with_the_same_days_of_last_month(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-05-05', 10);
        $this->logEggs($user, '2026-05-28', 90);
        $this->logEggs($user, '2026-06-01', 5);

        foreach (['05' => [10, null], '27' => [10, -50], '28' => [100, -95]] as $day => [$previous, $percent]) {
            $this->travelTo('2026-06-'.$day.' 12:00:00');
            $months = $this->actingAs($user)->get(route('app.eggs.v2'))->assertOk()->viewData('figures')['months'];

            $this->assertSame([$previous, 5, $percent], [$months['previous'], $months['current'], $months['percent']]);
        }
    }

    public function test_the_month_menu_reaches_every_month_with_eggs(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2023-11-30', 3);
        $this->logEggs($user, '2025-02-01', 4);
        $this->logEggs($user, '2025-02-09', 4);
        $this->logEggs($user, '2026-06-01', 5);
        $this->logEggs(User::factory()->create(), '2024-04-01', 9);

        $months = fn (array $query = []): array => collect($this->actingAs($user)->get(route('app.eggs.v2', $query))->assertOk()->viewData('months'))->map->format('Y-m')->all();

        // The last 12 months are always there, then only those with eggs
        $this->assertSame(['2025-07', '2025-02', '2023-11'], array_slice($months(), 11));
        $this->assertSame(['2025-07', '2025-02', '2024-08', '2023-11'], array_slice($months(['view' => '2024-08']), 11));

        $this->actingAs($user)->get(route('app.eggs.v2', ['view' => '2023-11']))
            ->assertSeeInOrder(['<optgroup label="2026">', '<optgroup label="2025">', '<optgroup label="2023">', '<option value="2023-11" selected>November 2023'], false);
    }

    public function test_lay_rate_needs_laying_hens(): void
    {
        $premium = User::factory()->premium()->create();
        $this->logEggs($premium, '2026-06-16', 5);
        $this->actingAs($premium)->get(route('app.eggs.v2'))
            ->assertSee(__('eggs_v2.figures.lay_setup'))
            ->assertViewHas('figures', fn (array $figures): bool => $figures['lay']['rate'] === null && $figures['months']['percent'] === null);

        $free = User::factory()->create();
        $this->logEggs($free, '2026-06-16', 5);
        $this->actingAs($free)->get(route('app.eggs.v2'))
            ->assertSee(__('eggs_v2.figures.saved'))
            ->assertDontSee(__('eggs_v2.figures.lay_rate'));
    }

    public function test_goal_progress_needs_a_goal(): void
    {
        $user = User::factory()->create(['yearly_egg_goal' => null]);
        $this->logEggs($user, '2026-06-16', 8);

        $this->actingAs($user)->get(route('app.eggs.v2'))
            ->assertDontSee('ev2-progress', false)
            ->assertSee(__('dashboard_v2.compare.set_goal'));
    }

    public function test_sizes_and_colours_are_hidden_when_none_were_recorded(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-02', 6);

        $this->actingAs($user)->get(route('app.eggs.v2'))->assertDontSee('ev2-mix-title', false);
    }

    public function test_unusable_addresses_fall_back_to_today(): void
    {
        $user = User::factory()->create();

        foreach (['day' => '2026-06-18', 'view' => '2026-07'] as $key => $value) {
            $response = $this->actingAs($user)->get(route('app.eggs.v2', [$key => $value]))->assertOk();
            $this->assertTrue($response->viewData('day')['isToday']);
            $this->assertSame('7', $response->viewData('calendar')['view']);
        }

        $this->actingAs($user)->get(route('app.eggs.v2', ['day' => '2026-02-31', 'view' => 'soon']))->assertOk();
        $this->actingAs($user)->get(route('app.eggs.v2').'?day[]=1&view[]=2')->assertOk();
    }

    public function test_calendar_requests_return_only_the_board(): void
    {
        $user = User::factory()->create();
        foreach (['eggs-v2', 'div#eggs-v2'] as $target) {
            $headers = ['HX-Request' => 'true', 'HX-Target' => $target];

            $this->actingAs($user)->get(route('app.eggs.v2', ['day' => '2026-06-03']), $headers)
                ->assertOk()->assertViewIs('eggs.v2.board')->assertSee('Wednesday, 3 June');
            $this->actingAs($user)->get(route('app.eggs.v2'), [...$headers, 'HX-History-Restore-Request' => 'true'])
                ->assertViewIs('eggs.v2.index');
        }
    }

    public function test_saving_a_day_sets_its_total(): void
    {
        $user = User::factory()->create();
        $payload = ['date' => '2026-05-03', 'count' => 9, 'view' => '2026-05'];

        $this->actingAs($user)->post(route('app.eggs.v2.day'), $payload)
            ->assertRedirect(route('app.eggs.v2', ['view' => '2026-05', 'day' => '2026-05-03']));
        $this->actingAs($user)->post(route('app.eggs.v2.day'), [...$payload, 'count' => 7], ['HX-Request' => 'true'])
            ->assertOk()->assertViewIs('eggs.v2.board')->assertSee('7 eggs');

        $this->assertSame([7], $user->eggEntries()->pluck('count')->all());
    }

    public function test_day_total_cannot_go_below_described_eggs(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-16', 4, ['color' => 'blue']);

        $this->actingAs($user)->post(route('app.eggs.v2.day'), ['date' => '2026-06-16', 'count' => 2], ['HX-Request' => 'true'])
            ->assertUnprocessable()
            ->assertHeader('HX-Retarget', '#dv2-logger-errors')
            ->assertSee(trans_choice('eggs_v2.day.below_detailed', 4));
    }

    public function test_page_has_its_own_illustration(): void
    {
        $this->actingAs(User::factory()->create())->get(route('app.eggs.v2'))
            ->assertOk()
            ->assertSee('images/hen-on-eggs.webp', false)
            ->assertSee('ev2-day__hen', false)
            ->assertDontSee('ev2-figures', false);
    }

    public function test_quick_numbers_sit_around_the_usual_count(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('app.eggs.v2'))->assertDontSee('dv2-quick', false);

        $this->logEggs($user, '2026-06-16', 24);

        $this->actingAs($user)->get(route('app.eggs.v2'))
            ->assertSeeInOrder(['dv2-quick', 'set(22)', 'set(24)', 'set(26)'], false)
            ->assertDontSee('set(27)', false);
        $this->actingAs($user)->get(route('app.dashboard.v2'))->assertSee('set(24)', false);
    }

    public function test_size_and_colour_are_offered_before_the_day_is_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('app.eggs.v2'))
            ->assertSee(__('eggs_v2.groups.add'))
            ->assertSee('id="ev2-day-notes"', false);

        $this->logEggs($user, '2026-06-17', 8);

        $this->actingAs($user)->get(route('app.eggs.v2'))
            ->assertSee(__('eggs_v2.groups.add'))
            ->assertDontSee('id="ev2-day-notes"', false);
    }

    public function test_a_day_can_be_saved_with_its_size_colour_and_note(): void
    {
        $user = User::factory()->create();
        $payload = ['date' => '2026-06-16', 'count' => 8, 'size' => 'large', 'color' => 'blue', 'notes' => 'First ones'];

        // Sent twice, as a replayed offline save would be
        $this->actingAs($user)->post(route('app.eggs.v2.day'), $payload)->assertRedirect();
        $this->actingAs($user)->post(route('app.eggs.v2.day'), $payload)->assertRedirect();

        $this->assertSame(
            [['count' => 8, 'size' => 'large', 'color' => 'blue', 'notes' => 'First ones']],
            $user->eggEntries()->get()->map->only(['count', 'size', 'color', 'notes'])->all(),
        );
    }

    public function test_a_note_saved_with_a_day_is_not_repeated(): void
    {
        $user = User::factory()->create();

        foreach ([1, 2] as $attempt) {
            $this->actingAs($user)->post(route('app.eggs.v2.day'), ['date' => '2026-06-16', 'count' => 8, 'notes' => 'Thin shells'])->assertRedirect();
        }

        $this->assertSame([8], $user->eggEntries()->where('notes', 'Thin shells')->pluck('count')->all());
        $this->assertSame(1, $user->eggEntries()->count());
    }

    public function test_details_saved_with_a_day_only_reach_eggs_without_any(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-16', 3, ['color' => 'brown']);

        $this->actingAs($user)->post(route('app.eggs.v2.day'), ['date' => '2026-06-16', 'count' => 8, 'color' => 'blue'])->assertRedirect();

        $this->assertSame(['brown' => 3, 'blue' => 5], $user->eggEntries()->orderBy('id')->pluck('count', 'color')->all());
    }

    public function test_a_day_without_eggs_keeps_its_note_but_no_size_or_colour(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('app.eggs.v2.day'), ['date' => '2026-06-16', 'count' => 0, 'color' => 'blue', 'notes' => 'Moulting'])->assertRedirect();

        $entry = $user->eggEntries()->sole();
        $this->assertSame([0, null, 'Moulting'], [$entry->count, $entry->color, $entry->notes]);
    }

    public function test_an_unknown_colour_is_rejected_when_saving_a_day(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('app.eggs.v2.day'), ['date' => '2026-06-16', 'count' => 8, 'color' => 'purple'], ['HX-Request' => 'true'])
            ->assertUnprocessable()
            ->assertHeader('HX-Retarget', '#dv2-logger-errors');

        $this->assertSame(0, $user->eggEntries()->count());
    }

    public function test_describing_counted_eggs_keeps_the_total(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-16', 8);

        $this->describe($user, ['count' => 3, 'color' => 'blue', 'already_counted' => 1])->assertOk();

        $this->assertSame([5, 3], $user->eggEntries()->orderBy('id')->pluck('count')->all());

        $this->describe($user, ['count' => 5, 'size' => 'large', 'already_counted' => 1])->assertOk();

        $this->assertSame([3, 5], $user->eggEntries()->orderBy('id')->pluck('count')->all());
    }

    public function test_describing_new_eggs_adds_to_the_total(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-16', 8);

        $this->describe($user, ['count' => 3, 'notes' => 'Thin shells'])->assertOk()->assertSee('11 eggs')->assertSee('Thin shells');
    }

    public function test_describing_eggs_keeps_entries_that_carry_a_note(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-16', 2, ['notes' => 'Rainy day']);

        $this->describe($user, ['count' => 2, 'size' => 'small', 'already_counted' => 1])->assertOk();

        $this->assertDatabaseHas('egg_entries', ['user_id' => $user->id, 'notes' => 'Rainy day', 'count' => 0]);
    }

    public function test_describing_eggs_needs_a_size_colour_or_note(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-16', 8);

        $this->describe($user, ['count' => 3])
            ->assertUnprocessable()
            ->assertHeader('HX-Retarget', '#ev2-group-errors')
            ->assertSee(__('eggs_v2.groups.nothing_chosen'));
        $this->describe($user, ['count' => 3, 'color' => 'purple'])->assertUnprocessable();

        $this->assertDatabaseCount('egg_entries', 1);
    }

    public function test_described_eggs_can_be_changed_and_deleted(): void
    {
        $user = User::factory()->create();
        $entry = $this->logEggs($user, '2026-06-16', 4, ['color' => 'blue', 'notes' => 'First ones']);

        $this->actingAs($user)->put(route('app.eggs.v2.groups.update', $entry), ['count' => 5, 'color' => 'green', 'size' => '', 'notes' => ''])
            ->assertRedirect(route('app.eggs.v2', ['day' => '2026-06-16']));
        $this->assertDatabaseHas('egg_entries', ['id' => $entry->id, 'count' => 5, 'color' => 'green', 'size' => null, 'notes' => null]);

        $this->actingAs($user)->delete(route('app.eggs.v2.groups.destroy', $entry), [], ['HX-Request' => 'true'])
            ->assertOk()->assertViewIs('eggs.v2.board');
        $this->assertModelMissing($entry);
    }

    public function test_other_peoples_eggs_cannot_be_changed(): void
    {
        $entry = $this->logEggs(User::factory()->create(), '2026-06-16', 4, ['color' => 'blue']);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->put(route('app.eggs.v2.groups.update', $entry), ['count' => 1])->assertForbidden();
        $this->actingAs($stranger)->delete(route('app.eggs.v2.groups.destroy', $entry))->assertForbidden();

        $this->assertDatabaseHas('egg_entries', ['id' => $entry->id, 'count' => 4]);
    }

    public function test_filling_a_month_leaves_logged_days_and_today_alone(): void
    {
        $user = User::factory()->create();
        $this->logEggs($user, '2026-06-10', 9);

        $this->actingAs($user)->post(route('app.eggs.v2.fill'), ['month' => '2026-06', 'count' => 6], ['HX-Request' => 'true'])
            ->assertOk()->assertViewIs('eggs.v2.board');

        $this->assertSame(16, $user->eggEntries()->count());
        $this->assertSame(9, (int) $user->eggEntries()->whereDate('date', '2026-06-10')->sum('count'));
        $this->assertFalse($user->eggEntries()->whereDate('date', '>=', '2026-06-17')->exists());
    }

    public function test_months_ahead_cannot_be_filled(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('app.eggs.v2.fill'), ['month' => '2026-07', 'count' => 6], ['HX-Request' => 'true'])
            ->assertUnprocessable()
            ->assertHeader('HX-Retarget', '#ev2-fill-errors');

        $this->assertDatabaseEmpty('egg_entries');
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function logEggs(User $user, string $date, int $count, array $details = []): EggEntry
    {
        return EggEntry::factory()->create([
            'user_id' => $user->id, 'date' => $date, 'count' => $count,
            'size' => null, 'color' => null, 'notes' => null, ...$details,
        ]);
    }

    /**
     * @param  array<string, mixed>  $group
     */
    private function describe(User $user, array $group): TestResponse
    {
        return $this->actingAs($user)->post(route('app.eggs.v2.groups.store'), ['date' => '2026-06-16', ...$group], ['HX-Request' => 'true']);
    }
}
