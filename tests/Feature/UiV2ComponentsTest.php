<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class UiV2ComponentsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app['view']->share('errors', new ViewErrorBag);
    }

    /**
     * @param  array<string, string>  $errors
     */
    private function shareErrors(array $errors): void
    {
        $bag = new ViewErrorBag;
        $bag->put('default', new MessageBag($errors));
        $this->app['view']->share('errors', $bag);
    }

    public function test_panel_renders_title_status_illustration_motion_action_and_facts(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-v2.panel title="Expenses" image="images/chicken-coin.webp" alt="Coin" motion="wobble" data-test="hero">
                Spending is down
                <x-slot:action><x-v2.button href="/add">Add</x-v2.button></x-slot:action>
                <x-slot:facts><x-v2.panel.fact label="This month" value="$12" href="#records" /></x-slot:facts>
                <x-slot:band><p>band content</p></x-slot:band>
            </x-v2.panel>
            BLADE);

        $this->assertStringContainsString('v2-motion-wobble', $html);
        $this->assertStringContainsString('images/chicken-coin.webp', $html);
        $this->assertStringContainsString('alt="Coin"', $html);
        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('Spending is down', $html);
        $this->assertStringContainsString('data-test="hero"', $html);
        $this->assertStringContainsString('v2-panel__action', $html);
        $this->assertStringContainsString('href="#records"', $html);
        $this->assertStringContainsString('This month', $html);
        $this->assertStringContainsString('band content', $html);
        $this->assertStringNotContainsString('v2-panel--plain', $html);
    }

    public function test_panel_without_motion_or_image(): void
    {
        $still = Blade::render('<x-v2.panel title="T" image="images/chicken-coin.webp" motion="none" />');
        $plain = Blade::render('<x-v2.panel title="T" />');

        $this->assertStringNotContainsString('v2-motion', $still);
        $this->assertStringContainsString('v2-panel--plain', $plain);
        $this->assertStringNotContainsString('<img', $plain);
    }

    public function test_button_renders_a_link_or_a_button_and_passes_attributes_through(): void
    {
        $link = Blade::render('<x-v2.button href="/x" variant="violet" hx-get="/y">Go</x-v2.button>');
        $button = Blade::render('<x-v2.button type="submit" variant="danger" size="small" @click="close()" hx-delete="/z">Go</x-v2.button>');

        $this->assertStringContainsString('<a href="/x"', $link);
        $this->assertStringContainsString('v2-btn--violet', $link);
        $this->assertStringContainsString('hx-get="/y"', $link);
        $this->assertStringContainsString('<button type="submit"', $button);
        $this->assertStringContainsString('v2-btn--danger', $button);
        $this->assertStringContainsString('v2-btn--small', $button);
        $this->assertStringContainsString('@click="close()"', $button);
        $this->assertStringContainsString('hx-delete="/z"', $button);
    }

    public function test_link_is_a_button_without_href(): void
    {
        $this->assertStringContainsString('<button type="button"', Blade::render('<x-v2.link>Edit</x-v2.link>'));
        $this->assertStringContainsString('<a href="#"', Blade::render('<x-v2.link href="#">Edit</x-v2.link>'));
    }

    public function test_submit_keeps_the_saving_and_saved_states(): void
    {
        $html = Blade::render('<x-v2.submit label="Add" data-test="go" />');

        $this->assertStringContainsString('type="submit"', $html);
        $this->assertStringContainsString('htmx:before:request', $html);
        $this->assertStringContainsString('htmx:finally:request', $html);
        $this->assertStringContainsString(__('ui.submit_button.saving'), $html);
        $this->assertStringContainsString(__('ui.submit_button.saved'), $html);
        $this->assertStringContainsString('data-test="go"', $html);
    }

    public function test_input_keeps_name_id_old_value_and_attributes(): void
    {
        $html = Blade::render('<x-v2.input name="amount" label="Amount" type="number" value="3" required step="0.01" x-model="amount" />');

        $this->assertStringContainsString('id="amount"', $html);
        $this->assertStringContainsString('name="amount"', $html);
        $this->assertStringContainsString('for="amount"', $html);
        $this->assertStringContainsString('value="3"', $html);
        $this->assertStringContainsString('required', $html);
        $this->assertStringContainsString('step="0.01"', $html);
        $this->assertStringContainsString('x-model="amount"', $html);
        $this->assertStringNotContainsString('aria-invalid', $html);

        $this->app['session.store']->flash('_old_input', ['amount' => '9']);
        $this->app['request']->setLaravelSession($this->app['session.store']);

        $this->assertStringContainsString('value="9"', Blade::render('<x-v2.input name="amount" value="3" />'));
    }

    public function test_input_without_a_name_takes_an_id(): void
    {
        $html = Blade::render('<x-v2.input id="cf-name" label="Name" x-model="form.name" />');

        $this->assertStringContainsString('id="cf-name"', $html);
        $this->assertStringContainsString('for="cf-name"', $html);
        $this->assertStringNotContainsString(' name=', $html);
    }

    public function test_every_field_shows_its_error(): void
    {
        $this->shareErrors(['field' => 'Something is wrong.']);

        foreach (['input', 'date', 'select', 'textarea'] as $component) {
            $html = Blade::render("<x-v2.{$component} name=\"field\" label=\"Field\" hint=\"A hint\" />");

            $this->assertStringContainsString('aria-invalid="true"', $html, $component);
            $this->assertStringContainsString('aria-describedby="field-hint field-error"', $html, $component);
            $this->assertMatchesRegularExpression('/id="field-error"\s+role="alert"/', $html, $component);
            $this->assertStringContainsString('Something is wrong.', $html, $component);
            $this->assertStringContainsString('v2-field--error', $html, $component);
        }
    }

    public function test_date_select_and_textarea_render_their_values(): void
    {
        $date = Blade::render('<x-v2.date name="date" value="2026-01-02" max="2026-01-03" />');
        $select = Blade::render('<x-v2.select name="category" :options="[\'Feed\' => \'Feed\', \'Birds\' => \'Birds\']" value="Birds" placeholder="" hx-get="/c" />');
        $textarea = Blade::render('<x-v2.textarea name="notes" value="Hello" rows="2" />');

        $this->assertStringContainsString('type="date"', $date);
        $this->assertStringContainsString('max="2026-01-03"', $date);
        $this->assertStringContainsString('value="2026-01-02"', $date);
        $this->assertMatchesRegularExpression('/value="Birds"\s+selected/', $select);
        $this->assertStringNotContainsString('<option value="">', $select);
        $this->assertStringContainsString('hx-get="/c"', $select);
        $this->assertStringContainsString('>Hello</textarea>', $textarea);
        $this->assertStringContainsString('rows="2"', $textarea);
    }

    public function test_form_card_puts_attributes_on_the_form_with_csrf_and_method(): void
    {
        $html = Blade::render('<x-v2.form-card title="Add" action="/save" method="PUT" hx-put="/save" hx-target="#list" data-offline-queue="expenses">x</x-v2.form-card>');

        $this->assertMatchesRegularExpression('/<form action="\/save" method="POST"[^>]*hx-put="\/save"[^>]*hx-target="#list"[^>]*data-offline-queue="expenses"/', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('name="_method" value="PUT"', $html);
    }

    public function test_figures_format_values(): void
    {
        $html = Blade::render('<x-v2.figures title="Money"><x-v2.figure label="Total" :value="1234.5" format="currency" /><x-v2.figure label="Birds" value="42" unit="hens" /><x-v2.figure label="Live"><span x-text="n"></span></x-v2.figure></x-v2.figures>');

        $this->assertStringContainsString('$1,234.50', $html);
        $this->assertStringContainsString('hens', $html);
        $this->assertStringContainsString('x-text="n"', $html);
        $this->assertStringContainsString('Money', $html);
    }

    private function comparison(int $before, int $after, bool $upIsGood): string
    {
        return Blade::render(
            '<x-v2.comparison title="T" :up-is-good="$upIsGood" :before="[\'value\' => $before, \'label\' => \'Last\']" :after="[\'value\' => $after, \'label\' => \'This\']" />',
            ['before' => $before, 'after' => $after, 'upIsGood' => $upIsGood],
        );
    }

    public function test_comparison_colours_the_change_by_whether_up_is_good(): void
    {
        $this->assertStringContainsString('v2-change--up', $this->comparison(10, 15, true));
        $this->assertStringContainsString('v2-change--down', $this->comparison(10, 15, false));
        $this->assertStringContainsString('v2-change--down', $this->comparison(10, 5, true));
        $this->assertStringContainsString('v2-change--up', $this->comparison(10, 5, false));
        $this->assertStringContainsString('+50%', $this->comparison(10, 15, false));
        $this->assertStringContainsString('−50%', $this->comparison(10, 5, true));
    }

    public function test_comparison_has_no_pill_without_a_change_or_a_base(): void
    {
        $this->assertStringNotContainsString('v2-change', $this->comparison(10, 10, true));
        $this->assertStringNotContainsString('v2-change', $this->comparison(0, 10, true));
    }

    public function test_comparison_empty_message_replaces_the_numbers(): void
    {
        $html = Blade::render('<x-v2.comparison title="T" empty="No eggs yet" id="cost-per-egg-card" />');

        $this->assertStringContainsString('No eggs yet', $html);
        $this->assertStringContainsString('id="cost-per-egg-card"', $html);
        $this->assertStringNotContainsString('<dl', $html);
    }

    public function test_progress_is_clamped_and_survives_a_zero_max(): void
    {
        $this->assertStringContainsString('width: 100%', Blade::render('<x-v2.progress label="Goal" :value="12" :max="10" />'));
        $this->assertStringContainsString('width: 0%', Blade::render('<x-v2.progress label="Goal" :value="12" :max="0" />'));
    }

    public function test_sortable_header_flips_the_direction_and_keeps_htmx_attributes(): void
    {
        $html = Blade::render('<x-v2.table.th column="date" sort="date" dir="asc" url="/app/expenses?category=Feed" hx-target="#records-table" hx-swap="outerHTML" hx-push-url="true">Date</x-v2.table.th>');

        $this->assertStringContainsString('aria-sort="ascending"', $html);
        $this->assertStringContainsString('category=Feed', $html);
        $this->assertStringContainsString('sort=date', $html);
        $this->assertStringContainsString('dir=desc', $html);
        $this->assertStringContainsString('hx-target="#records-table"', $html);
        $this->assertStringContainsString('hx-push-url="true"', $html);

        $other = Blade::render('<x-v2.table.th column="amount" sort="date" dir="asc" url="/app/expenses">Amount</x-v2.table.th>');

        $this->assertStringContainsString('aria-sort="none"', $other);
        $this->assertStringContainsString('dir=asc', $other);
    }

    public function test_table_and_cells(): void
    {
        $html = Blade::render('<x-v2.table body-id="expense-entries-body"><x-slot:head><x-v2.table.th>Date</x-v2.table.th></x-slot:head><tr><x-v2.table.td kind="num">5</x-v2.table.td></tr></x-v2.table>');

        $this->assertStringContainsString('<tbody  id="expense-entries-body"', $html);
        $this->assertStringContainsString('v2-cell--num', $html);
        $this->assertStringContainsString('<th scope="col"', $html);
    }

    public function test_pagination_uses_htmx_links_when_given_a_target(): void
    {
        $paginator = new LengthAwarePaginator([1], 30, 10, 2, ['path' => '/records']);

        $htmx = Blade::render('<x-v2.pagination :paginator="$paginator" target="#records-table" push-url :query="[\'sort\' => \'date\']" />', ['paginator' => $paginator]);
        $plain = Blade::render('<x-v2.pagination :paginator="$paginator" />', ['paginator' => $paginator]);

        $this->assertStringContainsString('hx-get="/records?sort=date&amp;page=3"', $htmx);
        $this->assertStringContainsString('hx-target="#records-table"', $htmx);
        $this->assertStringContainsString('hx-push-url="true"', $htmx);
        $this->assertStringContainsString('aria-current="page"', $htmx);
        $this->assertStringNotContainsString('hx-get', $plain);
        $this->assertStringContainsString('href="/records?sort=date&amp;page=3"', $plain);
    }

    public function test_dialog_clears_the_modal_container_and_listens_for_modal_close(): void
    {
        $html = Blade::render('<x-v2.dialog title="Edit" id="d1" size="lg"><p>body</p></x-v2.dialog>');

        $this->assertStringContainsString('role="dialog"', $html);
        $this->assertStringContainsString('aria-labelledby="d1-title"', $html);
        $this->assertStringContainsString("getElementById('modal-container').innerHTML = ''", $html);
        $this->assertStringContainsString('@keydown.escape.window="close()"', $html);
        $this->assertStringContainsString('@modal:close.window="close()"', $html);
        $this->assertStringContainsString('v2-dialog--lg', $html);
    }

    public function test_confirm_delete_keeps_the_htmx_delete(): void
    {
        $html = Blade::render('<x-v2.confirm-delete url="/expenses/1" target="#expense-1" message="Delete it?" data-test="yes" />');

        $this->assertStringContainsString('hx-delete="/expenses/1"', $html);
        $this->assertStringContainsString('hx-target="#expense-1"', $html);
        $this->assertStringContainsString('hx-swap="outerHTML swap:500ms"', $html);
        $this->assertStringContainsString('data-test="yes"', $html);
        $this->assertStringContainsString('Delete it?', $html);
        $this->assertStringContainsString('@click="close()"', $html);
    }

    public function test_confirm_opens_on_the_same_event_and_wraps_the_form_attributes(): void
    {
        $html = Blade::render('<x-v2.confirm id="reset" hx-post="/reset" hx-swap="none"><input type="hidden" name="_token"></x-v2.confirm>');

        $this->assertStringContainsString('x-on:open-reset.window="show()"', $html);
        $this->assertStringContainsString('class="ui-v2 ui-v2-portal"', $html);
        $this->assertStringContainsString('hx-post="/reset"', $html);
        $this->assertStringContainsString('name="_token"', $html);
    }

    public function test_tabs_mark_the_active_one(): void
    {
        $html = Blade::render('<x-v2.tabs label="Sections"><x-v2.tabs.tab active hx-get="/a">A</x-v2.tabs.tab><x-v2.tabs.tab hx-get="/b">B</x-v2.tabs.tab><x-v2.tabs.tab href="/reports">R</x-v2.tabs.tab></x-v2.tabs>');

        $this->assertStringContainsString('role="tablist"', $html);
        $this->assertSame(1, substr_count($html, 'aria-selected="true"'));
        $this->assertSame(1, substr_count($html, 'aria-selected="false"'));
        $this->assertStringContainsString('<a href="/reports"', $html);
    }

    public function test_empty_state_action_targets_the_body(): void
    {
        $html = Blade::render('<x-v2.empty title="Nothing" description="Yet" action="/add" action-label="Add one" />');

        $this->assertStringContainsString('Nothing', $html);
        $this->assertStringContainsString('hx-target="body"', $html);
        $this->assertStringContainsString('Add one', $html);
    }

    public function test_banner_roles_and_alpine_attributes(): void
    {
        $error = Blade::render('<x-v2.banner type="error" x-show="errors.length > 0" x-cloak>Oops</x-v2.banner>');

        $this->assertStringContainsString('role="alert"', $error);
        $this->assertStringContainsString('x-show="errors.length > 0"', $error);
        $this->assertStringContainsString('role="status"', Blade::render('<x-v2.banner>Saved</x-v2.banner>'));
    }

    public function test_badge_and_timeline(): void
    {
        $this->assertStringContainsString('v2-badge--down', Blade::render('<x-v2.badge tone="down">Unpaid</x-v2.badge>'));

        $html = Blade::render(<<<'BLADE'
            <x-v2.timeline :events="[['date' => '2026-03-01', 'description' => 'Added hens', 'type' => 'added']]">
                <x-v2.timeline.item date="Mar 2" title="Vaccinated" type="Health" id="event-2">
                    <x-slot:actions><x-v2.link>Edit</x-v2.link></x-slot:actions>
                </x-v2.timeline.item>
            </x-v2.timeline>
            BLADE);

        $this->assertStringContainsString('Mar 01, 2026', $html);
        $this->assertLessThan(strpos($html, 'Vaccinated'), strpos($html, 'Added hens'));
        $this->assertStringContainsString('id="event-2"', $html);
        $this->assertStringContainsString('v2-timeline__actions', $html);
    }

    public function test_the_v2_chart_override_draws_through_the_v2_helper(): void
    {
        $this->app['view']->getFinder()->setPaths([resource_path('views/v2'), ...config('view.paths')]);
        $this->app['view']->getFinder()->flush();

        $html = Blade::render('<x-ui.chart id="c" type="bar" />');

        $this->assertStringContainsString('window.v2Chart.create(ctx', $html);
    }

    /** `artisan view:cache` does not search views/v2, so a component that exists only there breaks the deploy */
    public function test_every_component_in_the_v2_views_overrides_a_shared_one(): void
    {
        $missing = [];

        foreach (File::allFiles(resource_path('views/v2/components')) as $file) {
            if (! File::exists(resource_path('views/components/'.$file->getRelativePathname()))) {
                $missing[] = str_replace('\\', '/', $file->getRelativePathname());
            }
        }

        $this->assertSame([], $missing, 'Put a new v2 component in resources/views/components/v2 and call it as <x-v2.*>.');
    }
}
