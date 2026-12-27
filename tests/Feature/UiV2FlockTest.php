<?php

namespace Tests\Feature;

use App\Models\FlockBatch;
use App\Models\FlockEvent;
use App\Models\FlockProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class UiV2FlockTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const HTMX = ['HX-Request' => 'true'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-17 12:00:00');
    }

    public function test_index_has_the_panel_the_figures_the_form_and_the_timeline(): void
    {
        $user = User::factory()->premium()->create();
        $profile = FlockProfile::factory()->for($user)->create();
        FlockBatch::factory()->for($user)->create([
            'hens_count' => 12, 'brooding_count' => 2, 'roosters_count' => 1, 'chicks_count' => 0,
            'current_count' => 13, 'actual_laying_start_date' => '2026-04-01',
        ]);
        $event = FlockEvent::factory()->for($profile)->create([
            'type' => 'recount', 'date' => '2026-06-10', 'description' => 'Counted at dusk', 'affected_birds' => 14, 'notes' => 'One was hiding',
        ]);

        $response = $this->v2($user)->get(route('app.flock.index'))->assertOk();

        $response->assertSee('chickens-on-a-farm.webp', false)
            ->assertSee('v2-motion-entrance', false)
            ->assertSee(__('flock.hero.image_alt'))
            ->assertSee(__('flock.hero.status.up_to_date_title'))
            ->assertSee(__('flock.hero.status.up_to_date_short', ['count' => 14]))
            ->assertSee(__('flock.hero.status.up_to_date_detail', ['count' => 14, 'birds' => __('flock.hero.status.birds'), 'date' => '10. Jun 2026']))
            ->assertSee(__('flock.hero.comparison.recount_label'))
            ->assertSee(__('flock.hero.comparison.system_label'))
            ->assertSee(__('flock.overview.manage_batches'));

        foreach (['laying', 'not_laying', 'brooding', 'roosters', 'chicks'] as $card) {
            $response->assertSee(__('flock.overview.cards.'.$card));
        }

        foreach (['laying', 'not-laying', 'brooding', 'roosters', 'chicks', 'recount', 'system'] as $icon) {
            $response->assertSee('images/v2/stat-'.$icon.'.webp', false);
            $this->assertFileExists(public_path('images/v2/stat-'.$icon.'.webp'));
        }

        // One band across the panel: the figures, then the last count against the system's
        $response->assertSeeInOrder(['v2-panel__facts fv2-facts', __('flock.overview.cards.chicks'), 'stat-recount.webp', __('flock.hero.comparison.recount_label'), '10. Jun 2026.', 'stat-system.webp', __('flock.hero.comparison.system_label'), 'v2-change'], false)
            ->assertDontSee('v2-panel__band', false);

        $response->assertSee(trans_choice('flock.overview.labels.laying_batches', 1, ['count' => 1]))
            ->assertSee('id="flock-overview-container"', false)
            ->assertSee('id="event-form-container"', false)
            ->assertSee('hx-post="'.route('app.flock.events.store', [$profile]).'"', false)
            ->assertSee('hx-target="#events-timeline"', false)
            ->assertSee('id="events-timeline"', false)
            ->assertSee('id="event-'.$event->id.'"', false)
            ->assertSee('10. Jun 2026.')
            ->assertSee('Counted at dusk')
            ->assertSee('One was hiding')
            ->assertSee(trans_choice('flock.timeline.affected_birds', 14, ['count' => 14]))
            ->assertSee('hx-get="'.route('app.flock.events.edit', [$profile, $event]).'"', false)
            ->assertSee('hx-delete="'.route('app.flock.events.destroy', [$profile, $event]).'"', false)
            ->assertSee('hx-confirm="'.__('flock.timeline.actions.delete_confirm').'"', false)
            ->assertDontSee('flock-hero', false)
            ->assertDontSee('app-layout__content--narrow', false);
    }

    public function test_recount_status_follows_its_age(): void
    {
        $user = User::factory()->premium()->create();
        $profile = FlockProfile::factory()->for($user)->create();

        $this->v2($user)->get(route('app.flock.index'))->assertSee(__('flock.hero.status.no_recount_title'));

        $event = FlockEvent::factory()->for($profile)->recount()->create(['date' => '2026-05-01']);
        $this->v2($user)->get(route('app.flock.index'))->assertSee(__('flock.hero.status.due_soon_title'));

        $event->update(['date' => '2026-01-01']);
        $this->v2($user)->get(route('app.flock.index'))->assertSee(__('flock.hero.status.overdue_title'));
    }

    public function test_without_batches_it_shows_the_notice_or_the_promo(): void
    {
        $user = User::factory()->premium()->create();
        $profile = FlockProfile::factory()->for($user)->create(['hens' => 3, 'roosters' => 1, 'chicks' => 2]);

        $this->v2($user)->get(route('app.flock.index'))
            ->assertSee(__('ui_v2.flock.migration_notice', ['count' => 6]))
            ->assertSee(__('ui_v2.flock.start_batches'))
            ->assertSee(__('flock.timeline.empty_title'))
            ->assertDontSee(__('flock.overview.manage_batches'));

        $profile->update(['hens' => 0, 'roosters' => 0, 'chicks' => 0]);

        $this->v2($user->fresh())->get(route('app.flock.index'))
            ->assertSee(__('ui_v2.flock.promo_title'))
            ->assertSee(__('ui_v2.flock.view_manager'))
            ->assertSee(__('ui_v2.flock.promo_benefits')[0]);
    }

    public function test_the_fragments_come_back_in_v2(): void
    {
        $user = User::factory()->premium()->create();
        $profile = FlockProfile::factory()->for($user)->create();

        $this->v2($user)
            ->post(route('app.flock.events.store', [$profile]), ['type' => 'other', 'date' => '2026-06-01', 'description' => 'New straw'], self::HTMX)
            ->assertOk()
            ->assertSee('v2-timeline', false)
            ->assertSee('New straw');

        $event = $profile->flockEvents()->firstOrFail();

        $this->v2($user)->get(route('app.flock.events.edit', [$profile, $event]), self::HTMX)
            ->assertSee('v2-card', false)
            ->assertSee('hx-put="'.route('app.flock.events.update', [$profile, $event]).'"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee(__('flock.form.submit.cancel'))
            ->assertSee('value="New straw"', false);

        $this->v2($user)->get(route('app.flock.events.create', [$profile]), self::HTMX)
            ->assertSee('v2-card', false)
            ->assertDontSee(__('flock.form.submit.cancel'));

        $this->v2($user)
            ->put(route('app.flock.events.update', [$profile, $event]), ['type' => 'broody', 'date' => '2026-06-02', 'description' => 'One hen sitting'], self::HTMX)
            ->assertSee('v2-timeline', false)
            ->assertSee('One hen sitting');
    }

    public function test_a_rejected_event_comes_back_as_error_lines(): void
    {
        $user = User::factory()->premium()->create();
        $profile = FlockProfile::factory()->for($user)->create();

        $this->v2($user)
            ->post(route('app.flock.events.store', [$profile]), ['type' => 'other', 'date' => '2026-06-01'], self::HTMX)
            ->assertStatus(422)
            // The page reads these lines into its error banner
            ->assertSee('class="form-error"', false);
    }

    private function v2(User $user): static
    {
        return $this->actingAs($user)->withCookie('chickencare_ui', 'v2');
    }
}
