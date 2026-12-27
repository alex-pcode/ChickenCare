<?php

namespace Tests\Feature;

use App\Models\DeathRecord;
use App\Models\FlockBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class UiV2BatchesTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const HTMX = ['HX-Request' => 'true'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-17 12:00:00');
    }

    public function test_index_has_the_panel_the_filters_and_every_column(): void
    {
        $user = User::factory()->premium()->create();
        $batch = FlockBatch::factory()->for($user)->create([
            'batch_name' => 'Spring Layers', 'breed' => 'Sussex', 'type' => 'hens', 'current_count' => 11, 'initial_count' => 14,
            'acquisition_date' => '2026-03-02', 'actual_laying_start_date' => '2026-05-04', 'source' => 'Hatchery',
        ]);
        FlockBatch::factory()->for($user)->create(['type' => 'mixed', 'actual_laying_start_date' => null]);

        $response = $this->v2($user)->get(route('app.batches.index'))->assertOk();

        $response->assertSee('flock-batches-icon.webp', false)
            ->assertSee('v2-motion-entrance', false)
            ->assertSee(__('batches.hero.title'))
            ->assertSee(__('batches.hero.title_short'))
            ->assertSee(__('batches.hero.detail'))
            ->assertSee(__('batches.hero.detail_short'))
            ->assertSee('href="'.route('app.batches.create').'"', false)
            ->assertSee(__('batches.table.hint'));

        foreach (['active', 'archived', 'all'] as $filter) {
            $response->assertSee(__('batches.filters.'.$filter))
                ->assertSee('href="'.route('app.batches.index', ['filter' => $filter]).'"', false);
        }

        foreach (['batch_name', 'current_count', 'status', 'initial_count', 'acquisition_date', 'source', 'laying_since'] as $column) {
            $response->assertSee(__('batches.table.columns.'.$column));
        }

        $response->assertSee('id="batches-list-region"', false)
            ->assertSee('hx-trigger="flock:changed from:body"', false)
            ->assertSee('id="batch-row-'.$batch->id.'"', false)
            ->assertSee('href="'.route('app.batches.show', $batch).'"', false)
            ->assertSee(__('batches.table.aria.view_details', ['batch' => 'Spring Layers']))
            ->assertSee('Sussex')
            ->assertSee('02. Mar 2026.')
            ->assertSee('04. May 2026.')
            ->assertSee('Hatchery')
            ->assertSee(__('batches.table.status.laying'))
            ->assertSee(__('batches.table.status.not_laying'))
            ->assertSee(__('batches.table.not_set'))
            ->assertSee('hx-get="'.route('app.batches.laying-date-modal', $batch).'"', false)
            ->assertSee('aria-sort="descending"', false)
            ->assertDontSee('batches-hero', false);
    }

    public function test_the_panel_totals_every_active_batch_of_the_user(): void
    {
        $user = User::factory()->premium()->create();
        $counts = ['hens_count' => 3, 'brooding_count' => 1, 'roosters_count' => 2, 'chicks_count' => 4, 'current_count' => 10];
        // More than one page of the list
        FlockBatch::factory()->for($user)->count(12)->create($counts);
        FlockBatch::factory()->for($user)->create(['is_active' => false] + $counts);
        FlockBatch::factory()->create($counts);

        foreach ([[], ['filter' => 'archived']] as $query) {
            $response = $this->v2($user)->get(route('app.batches.index', $query))->assertOk();

            $response->assertViewHas('activeTotals', fn (object $totals): bool => array_map('intval', (array) $totals) === [
                'batches' => 12, 'birds' => 120, 'hens' => 36, 'brooding' => 12, 'roosters' => 24, 'chicks' => 48,
            ])->assertSeeInOrder(['id="bl2-facts"', __('ui_v2.batches.active_batches'), '12', __('ui_v2.batches.birds'), '120', '36', '12', '24', '48'], false);
        }

        $this->v2($user)->get(route('app.batches.index'), self::HTMX)->assertViewMissing('activeTotals');
    }

    public function test_the_panel_figures_have_their_pictures(): void
    {
        $user = User::factory()->premium()->create();
        FlockBatch::factory()->for($user)->create();

        $response = $this->v2($user)->get(route('app.batches.index'))->assertOk();

        foreach (['batches', 'birds', 'hens', 'brooding', 'roosters', 'chicks'] as $icon) {
            $response->assertSee('images/v2/stat-'.$icon.'.webp', false);
            $this->assertFileExists(public_path('images/v2/stat-'.$icon.'.webp'));
        }
    }

    public function test_an_account_without_batches_has_no_figures(): void
    {
        $this->v2(User::factory()->premium()->create())->get(route('app.batches.index'))
            ->assertOk()
            ->assertDontSee('v2-panel__facts', false);
    }

    public function test_sorting_paging_and_filters_return_the_v2_table(): void
    {
        $user = User::factory()->premium()->create();
        FlockBatch::factory()->for($user)->count(12)->create();

        $this->v2($user)->get(route('app.batches.index', ['sort' => 'batch_name', 'dir' => 'asc']), self::HTMX)
            ->assertOk()
            ->assertSee('v2-table', false)
            ->assertSee('aria-sort="ascending"', false)
            ->assertSee('v2-pagination', false)
            ->assertDontSee('v2-panel', false);

        $this->v2($user)->get(route('app.batches.index', ['filter' => 'archived']))
            ->assertSee(__('batches.table.empty_title'))
            ->assertSee(__('batches.table.empty_action'));
    }

    public function test_create_has_every_field(): void
    {
        $response = $this->v2(User::factory()->premium()->create())->get(route('app.batches.create'))->assertOk();

        foreach (['batch_name', 'breed', 'hens_count', 'brooding_count', 'roosters_count', 'chicks_count', 'age_at_acquisition', 'acquisition_date', 'actual_laying_start_date', 'source', 'cost', 'notes'] as $field) {
            $response->assertSee('name="'.$field.'"', false);
        }

        $response->assertSee('hx-post="'.route('app.batches.store').'"', false)
            ->assertSee('id="add-batch-form-container"', false)
            ->assertSee(__('batches.age.adult'))
            ->assertSee(__('ui_v2.batches.composition_empty'))
            ->assertSee(__('ui_v2.batches.errors_heading'));
    }

    public function test_a_rejected_new_batch_comes_back_as_json(): void
    {
        $this->v2(User::factory()->premium()->create())
            ->post(route('app.batches.store'), [], self::HTMX + ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['batch_name', 'breed']);
    }

    public function test_edit_keeps_the_current_values_and_saves(): void
    {
        $user = User::factory()->premium()->create();
        $batch = FlockBatch::factory()->for($user)->create([
            'type' => 'mixed', 'age_at_acquisition' => 'juvenile', 'cost' => 12.5, 'batch_name' => 'Old name',
        ]);

        $response = $this->v2($user)->get(route('app.batches.edit', $batch))->assertOk();

        foreach (['batch_name', 'breed', 'type', 'age_at_acquisition', 'initial_count', 'current_count', 'hens_count', 'roosters_count', 'chicks_count', 'brooding_count', 'acquisition_date', 'expected_laying_start_date', 'actual_laying_start_date', 'source', 'cost', 'notes'] as $field) {
            $response->assertSee('name="'.$field.'"', false);
        }

        $response->assertSee('value="juvenile" selected', false)
            ->assertSee('value="mixed" selected', false)
            ->assertSee('action="'.route('app.batches.update', $batch).'"', false);

        $this->v2($user)->put(route('app.batches.update', $batch), [
            'batch_name' => 'New name', 'breed' => 'Sussex', 'type' => 'mixed', 'age_at_acquisition' => 'juvenile',
            'current_count' => 4, 'hens_count' => 3, 'roosters_count' => 1, 'chicks_count' => 0, 'brooding_count' => 0,
            'acquisition_date' => '2026-03-01', 'source' => 'Farm', 'cost' => 12.5,
        ])->assertRedirect(route('app.batches.show', $batch));

        $this->assertSame('New name', $batch->fresh()->batch_name);
    }

    public function test_the_batch_page_has_every_figure_detail_and_form(): void
    {
        $user = User::factory()->premium()->create();
        $batch = FlockBatch::factory()->for($user)->create([
            'batch_name' => 'Spring Layers', 'breed' => 'Sussex', 'type' => 'mixed', 'source' => 'Hatchery', 'notes' => 'Green rings',
            'hens_count' => 27, 'brooding_count' => 1, 'roosters_count' => 2, 'chicks_count' => 0, 'current_count' => 28,
            'initial_count' => 30, 'cost' => 240, 'age_at_acquisition' => 'juvenile', 'acquisition_date' => '2026-03-14', 'actual_laying_start_date' => '2026-06-02',
        ]);
        $batch->batchEvents()->create(['user_id' => $user->id, 'date' => '2026-05-01', 'type' => 'vaccination', 'description' => 'Spring jabs', 'affected_count' => 28, 'notes' => 'All calm']);

        $response = $this->v2($user)->get(route('app.batches.show', $batch))->assertOk();

        $response->assertSee('v2-panel--lead', false)
            ->assertSee('aria-label="'.__('batches.actions.back_to_batches').'"', false)
            ->assertSeeInOrder(['id="bv2-facts"', __('ui_v2.batches.birds_now'), '28', __('ui_v2.batches.laying_active'), __('ui_v2.batches.male_birds'), __('ui_v2.batches.currently_brooding'), __('ui_v2.batches.no_chicks'), '13 weeks', 'Since 14. Mar 2026.', '$240.00', '$8.00 per bird'], false)
            ->assertSee(__('batches.age.juvenile'))
            ->assertSee('Hatchery')
            ->assertSee('30 birds')
            ->assertSee("Laying since 02.\u{a0}Jun\u{a0}2026.", false)
            ->assertSee('Green rings')
            ->assertSee('Spring jabs')
            ->assertSee('28 birds affected')
            ->assertSee('All calm')
            ->assertSee('hx-get="'.route('app.batches.composition-modal', $batch).'"', false)
            ->assertSee('hx-get="'.route('app.batches.laying-date-modal', $batch).'"', false)
            ->assertSee('hx-post="'.route('app.batches.events.store', $batch).'"', false)
            ->assertSee('hx-post="'.route('app.batches.deaths.store', $batch).'"', false)
            ->assertSee('hx-get="'.route('app.batches.deaths.index', $batch).'"', false)
            ->assertSee('max="28"', false)
            ->assertDontSee('batches__detail', false);
    }

    public function test_a_free_batch_that_is_not_laying_and_has_no_birds_left(): void
    {
        $user = User::factory()->premium()->create();
        $batch = FlockBatch::factory()->for($user)->create(['cost' => 0, 'actual_laying_start_date' => null, 'current_count' => 0, 'notes' => null]);

        $this->v2($user)->get(route('app.batches.show', $batch))
            ->assertOk()
            ->assertSee(__('ui_v2.batches.free'))
            ->assertSee(__('ui_v2.batches.no_cost'))
            ->assertSee(__('ui_v2.batches.not_laying_yet'))
            ->assertSee(__('ui_v2.batches.timeline_empty'))
            ->assertSee('class="v2-btn v2-btn--violet bv2-submit" disabled', false)
            ->assertDontSee('bv2-details__notes', false);
    }

    public function test_the_laying_date_is_edited_once_it_is_set(): void
    {
        $user = User::factory()->premium()->create(['locale' => 'sr']);

        foreach ([[null, 'Upiši datum nošenja'], ['2026-03-01', 'Uredi datum nošenja']] as [$date, $label]) {
            $batch = FlockBatch::factory()->for($user)->create(['actual_laying_start_date' => $date]);

            $this->v2($user)->get(route('app.batches.show', $batch))->assertOk()
                ->assertSee('<span id="bv2-laying-label" data-refresh>'.$label.'</span>', false)
                ->assertSee('Grupe');
        }

        $this->v2($user)->get(route('app.batches.laying-date-modal', $batch), self::HTMX)->assertSee('Uredi datum nošenja');
    }

    public function test_the_timeline_runs_from_the_oldest_event_to_the_newest(): void
    {
        $user = User::factory()->premium()->create();
        $batch = FlockBatch::factory()->for($user)->create();

        foreach (['Moved house' => '2026-05-10', 'Arrived' => '2026-01-04', 'First jabs' => '2026-05-10', 'First egg' => '2026-06-01', 'Added later' => '2026-03-02'] as $description => $date) {
            $batch->batchEvents()->create(['user_id' => $user->id, 'date' => $date, 'type' => 'other', 'description' => $description]);
        }

        $this->v2($user)->get(route('app.batches.show', $batch))->assertOk()
            // Two on one day stay in the order they were added
            ->assertSeeInOrder(['id="batch-timeline-events" data-refresh', 'Arrived', 'Added later', 'Moved house', 'First jabs', 'First egg'], false)
            ->assertSee('hx-swap="beforeend"', false);
    }

    public function test_the_batch_dialogs_history_and_saves_come_back_in_v2(): void
    {
        $user = User::factory()->premium()->create();
        $batch = FlockBatch::factory()->for($user)->create(['type' => 'roosters', 'current_count' => 20]);

        $this->v2($user)->get(route('app.batches.composition-modal', $batch), self::HTMX)
            ->assertSee('v2-dialog', false)
            ->assertSee('hx-patch="'.route('app.batches.composition', $batch).'"', false);
        $this->v2($user)->get(route('app.batches.laying-date-modal', $batch), self::HTMX)
            ->assertSee('v2-dialog', false)
            ->assertSee(__('ui_v2.batches.laying_unusual', ['type' => 'roosters']));

        $this->v2($user)->get(route('app.batches.deaths.index', $batch), self::HTMX)
            ->assertSee(__('ui_v2.batches.history_empty_title'));
        DeathRecord::factory()->count(11)->create(['batch_id' => $batch->id, 'user_id' => $user->id, 'cause' => 'predator', 'count' => 1]);
        $this->v2($user)->get(route('app.batches.deaths.index', ['batch' => $batch, 'sort' => 'count', 'dir' => 'asc']), self::HTMX)
            ->assertSee(__('ui_v2.batches.causes.predator'))
            ->assertSee('aria-sort="ascending"', false)
            ->assertSee('v2-pagination', false)
            ->assertDontSee('hx-push-url', false);

        $this->v2($user)
            ->post(route('app.batches.deaths.store', $batch), ['date' => '2026-06-01', 'count' => 2, 'cause' => 'age', 'description' => 'Old hen'], self::HTMX)
            ->assertOk()
            ->assertSee('id="deaths-form-region"', false)
            ->assertSee(__('batches.messages.loss_logged'))
            ->assertSee('max="18"', false);

        $this->v2($user)
            ->post(route('app.batches.events.store', $batch), ['date' => '2026-06-01', 'type' => 'relocation', 'description' => 'New run'], self::HTMX)
            ->assertOk()
            ->assertSee('v2-timeline__item', false)
            ->assertSee(__('ui_v2.batches.event_types.relocation'));

        // The page reads these lines into its error banner
        $this->v2($user)
            ->post(route('app.batches.events.store', $batch), [], self::HTMX)
            ->assertStatus(422)
            ->assertSee('class="form-error"', false);
    }

    private function v2(User $user): static
    {
        return $this->actingAs($user)->withCookie('chickencare_ui', 'v2');
    }
}
