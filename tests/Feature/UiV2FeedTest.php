<?php

namespace Tests\Feature;

use App\Enums\FeedType;
use App\Models\FeedInventory;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class UiV2FeedTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const HTMX = ['HX-Request' => 'true'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-17 12:00:00');
    }

    public function test_index_has_the_panel_the_form_the_analysis_and_the_records(): void
    {
        $user = User::factory()->premium()->create();
        $this->feed($user, ['brand' => 'Layer Pellets', 'opened_date' => '2026-06-14']);

        $response = $this->v2($user)->get(route('app.feed.index'))->assertOk();

        // Panel
        $response->assertSee('cute-chicken-having-dinner.webp', false)
            ->assertSee('v2-motion-bob', false)
            ->assertSee(__('feed.hero.image_alt'))
            ->assertSee(trans_choice('feed.hero.status.days_ago_title', 3, ['days' => 3]))
            ->assertSee(trans_choice('feed.hero.status.days_ago_short', 3, ['days' => 3]))
            ->assertSee(__('feed.hero.status.days_ago_detail', ['date' => 'Jun 14, 2026']))
            ->assertDontSee('xf2-late', false);

        // Form
        foreach (['title', 'subtitle', 'submit', 'fields.brand', 'fields.feed_type', 'fields.quantity', 'fields.unit', 'fields.total_cost', 'fields.opened_date', 'fields.batch_number', 'placeholders.brand', 'placeholders.batch_number'] as $key) {
            $response->assertSee(__('feed.form.'.$key));
        }

        foreach (FeedType::cases() as $type) {
            $response->assertSee('value="'.$type->value.'"', false);
        }

        $response->assertSee('hx-post="'.route('app.feed.store').'"', false)
            ->assertSee('hx-target="#feed-entries-body"', false)
            ->assertSee('hx-swap="afterbegin"', false)
            ->assertSee('data-offline-queue="feed"', false)
            ->assertSee(__('ui_v2.feed.added'))
            ->assertSee(__('ui_v2.feed.errors_heading'));

        // Analysis
        foreach (['calculator.title', 'calculator.subtitle', 'calculator.empty_title', 'calculator.empty_description', 'stats.monthly_cost_per_bird', 'stats.total_purchased', 'stats.depleted_cost', 'stats.feed_cycles', 'charts.title', 'charts.subtitle'] as $key) {
            $response->assertSee(__('feed.'.$key));
        }

        $response->assertSee('feed\/stats', false)
            ->assertSee('x-on:feed:changed.window="fetchStats()"', false)
            ->assertSee('x-ref="mobileChart"', false)
            ->assertSee('x-ref="desktopChart"', false)
            ->assertSee(__('savings.periods.all'));

        // Records
        $response->assertSee(__('feed.records.heading'))
            ->assertSee('id="feed-records"', false)
            ->assertSee('id="feed-records-table"', false)
            ->assertSee('id="feed-entries-body"', false)
            ->assertSee('Layer Pellets')
            ->assertSee('aria-sort="descending"', false)
            ->assertSee(__('feed.records.columns.actions'))
            ->assertSee('id="xf2-hero-title"', false)
            ->assertSee('id="xf2-hero-status"', false);

        $response->assertDontSee('app-layout__content--narrow', false);
    }

    public function test_an_old_purchase_is_marked(): void
    {
        $user = User::factory()->premium()->create();
        $this->feed($user, ['opened_date' => '2026-06-01']);

        $this->v2($user)->get(route('app.feed.index'))->assertOk()
            ->assertSee('xf2-late', false);
    }

    public function test_rows_show_duration_and_only_active_ones_can_be_depleted(): void
    {
        $user = User::factory()->premium()->create();
        $active = $this->feed($user, ['opened_date' => '2026-06-10']);
        $done = $this->feed($user, ['opened_date' => '2026-06-01', 'depleted_date' => '2026-06-05']);

        $this->v2($user)->get(route('app.feed.show-row', $active), self::HTMX)->assertOk()
            ->assertSee('id="feed-'.$active->id.'"', false)
            ->assertSee(__('feed.status.active'))
            ->assertSee('hx-patch="'.route('app.feed.deplete', $active).'"', false)
            ->assertSee('hx-get="'.route('app.feed.edit-form', $active).'"', false)
            ->assertSee('hx-get="'.route('app.feed.delete-confirm', $active).'"', false)
            ->assertSee('hx-target="#modal-container"', false)
            ->assertSee('v2-cell--main', false);

        $this->v2($user)->get(route('app.feed.show-row', $done), self::HTMX)->assertOk()
            ->assertSee(trans_choice('feed.status.days', 4, ['count' => 4]))
            ->assertSee('xf2-depleted', false)
            ->assertDontSee('hx-patch', false);
    }

    public function test_edit_form_and_delete_dialog_keep_their_htmx_contract(): void
    {
        $user = User::factory()->premium()->create();
        $feed = $this->feed($user, ['brand' => 'Scratch Mix', 'quantity' => 25, 'unit' => 'kg', 'total_cost' => 31.5]);

        $response = $this->v2($user)->get(route('app.feed.edit-form', $feed), self::HTMX)->assertOk()
            ->assertSee('v2-row--editing', false)
            ->assertSee('data-refresh-keep', false)
            ->assertSee('hx-put="'.route('app.feed.update', $feed).'"', false)
            ->assertSee('hx-include="closest tr"', false)
            ->assertSee('hx-get="'.route('app.feed.show-row', $feed).'"', false);

        foreach (['brand', 'feed_type', 'quantity', 'unit', 'total_cost'] as $field) {
            $response->assertSee('name="'.$field.'"', false);
        }

        $this->v2($user)->get(route('app.feed.delete-confirm', $feed), self::HTMX)->assertOk()
            ->assertSee('v2-dialog', false)
            ->assertSee(__('feed.delete_modal.title'))
            ->assertSee('Scratch Mix')
            ->assertSee('$31.50')
            ->assertSee(__('ui.confirm_dialog.cancel'))
            ->assertSee('hx-delete="'.route('app.feed.destroy', $feed).'"', false)
            ->assertSee('hx-target="#feed-'.$feed->id.'"', false);
    }

    public function test_saving_updating_and_depleting_return_v2_rows(): void
    {
        $user = User::factory()->premium()->create();
        $data = ['brand' => 'Grit', 'feed_type' => 'Both', 'quantity' => '5', 'unit' => 'kg', 'total_cost' => '4.50'];

        $this->v2($user)->post(route('app.feed.store'), $data + ['opened_date' => '2026-06-17'], self::HTMX)->assertOk()
            ->assertHeader('HX-Trigger', 'feed:changed')
            ->assertSee('v2-cell--main', false);

        $feed = $user->feedInventory()->sole();

        $this->v2($user)->put(route('app.feed.update', $feed), ['total_cost' => '6.00'] + $data, self::HTMX)->assertOk()
            ->assertSee('v2-cell--main', false)
            ->assertSee('$6.00');

        $this->v2($user)->patch(route('app.feed.deplete', $feed), [], self::HTMX)->assertOk()
            ->assertHeader('HX-Trigger', 'feed:changed')
            ->assertSee('xf2-depleted', false);
    }

    public function test_records_fragment_sorts_and_paginates(): void
    {
        $user = User::factory()->premium()->create();

        foreach (range(1, 7) as $day) {
            $this->feed($user, ['total_cost' => $day, 'opened_date' => '2026-06-0'.$day]);
        }

        $response = $this->v2($user)->get(route('app.feed.index', ['sort' => 'total_cost', 'dir' => 'asc']), self::HTMX)
            ->assertOk()
            ->assertViewIs('feed.partials.records-table')
            ->assertSee('v2-table', false)
            ->assertSee('aria-sort="ascending"', false)
            ->assertSee('v2-pagination', false)
            ->assertDontSee('xf2-top', false);

        $this->assertMatchesRegularExpression('/hx-get="[^"]*sort=total_cost[^"]*page=2/', $response->getContent());
    }

    public function test_a_page_left_empty_by_a_delete_loads_the_last_one(): void
    {
        $user = User::factory()->premium()->create();

        foreach (range(1, 5) as $day) {
            $this->feed($user);
        }

        $this->v2($user)->get(route('app.feed.index', ['page' => 2]), self::HTMX)->assertOk()
            ->assertSee('hx-trigger="load"', false)
            ->assertSee('id="feed-entries-body"', false)
            ->assertDontSee(__('feed.records.filtered_empty_title'));
    }

    public function test_empty_account_keeps_the_add_target_and_does_not_say_below(): void
    {
        $this->v2(User::factory()->premium()->create())->get(route('app.feed.index'))->assertOk()
            ->assertSee('id="feed-entries-body"', false)
            ->assertSee(__('feed.hero.status.none_yet_title'))
            ->assertSee(__('ui_v2.feed.none_yet_detail'))
            ->assertDontSee(__('feed.hero.status.none_yet_detail'))
            ->assertSee(__('feed.records.empty_title'));
    }

    public function test_v1_is_unchanged_when_v2_is_off(): void
    {
        $this->actingAs(User::factory()->premium()->create())->get(route('app.feed.index'))->assertOk()
            ->assertSee('feed-hero', false)
            ->assertSee(__('feed.hero.status.none_yet_detail'))
            ->assertDontSee('xf2', false)
            ->assertDontSee('data-refresh', false);
    }

    public function test_page_is_translated_to_serbian(): void
    {
        $user = User::factory()->premium()->create();

        $this->v2($user)->withSession(['locale' => 'sr'])->get(route('app.feed.index'), ['Accept-Language' => 'sr'])->assertOk()
            ->assertSee(trans('feed.form.title', [], 'sr'))
            ->assertSee(trans('ui_v2.feed.none_yet_detail', [], 'sr'))
            ->assertSee(trans('ui_v2.feed.added', [], 'sr'));
    }

    public function test_other_users_feed_stays_private(): void
    {
        $user = User::factory()->premium()->create();
        $other = $this->feed(User::factory()->premium()->create(), ['brand' => 'Someone elses feed']);

        $this->v2($user)->get(route('app.feed.index'))->assertOk()->assertDontSee('Someone elses feed');
        $this->v2($user)->get(route('app.feed.show-row', $other))->assertForbidden();
        $this->v2($user)->get(route('app.feed.edit-form', $other))->assertForbidden();
        $this->v2($user)->get(route('app.feed.delete-confirm', $other))->assertForbidden();
    }

    private function v2(User $user): static
    {
        return $this->actingAs($user)->withCookie('chickencare_ui', 'v2');
    }

    /** @param array<string, mixed> $attributes */
    private function feed(User $user, array $attributes = []): FeedInventory
    {
        return FeedInventory::factory()->create($attributes + ['user_id' => $user->id, 'opened_date' => '2026-06-16', 'depleted_date' => null]);
    }
}
