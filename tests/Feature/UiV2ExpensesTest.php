<?php

namespace Tests\Feature;

use App\Enums\ExpenseCategory;
use App\Models\EggEntry;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class UiV2ExpensesTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const HTMX = ['HX-Request' => 'true'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-17 12:00:00');
    }

    public function test_spending_is_compared_with_the_same_days_of_last_month(): void
    {
        $user = User::factory()->premium()->create();
        $this->expense($user, 'Feed', 40, '2026-05-05');
        $this->expense($user, 'Feed', 100, '2026-05-28');
        $this->expense($user, 'Feed', 10, '2026-06-01');

        $this->travelTo('2026-06-05 12:00:00');
        $this->v2($user)->get(route('app.expenses.index'))->assertOk()
            ->assertSee(__('expenses.hero.status.steady_title'))
            ->assertSee('$10.00 spent so far this month.')
            ->assertSee('Last month to the 5th')
            ->assertViewHas('stats', fn (array $stats): bool => $stats['monthOverMonth']['previousMonthTotal'] === 40.0)
            ->assertDontSee(__('expenses.hero.status.down_title'));

        $this->expense($user, 'Feed', 50, '2026-06-20');
        $this->travelTo('2026-06-27 12:00:00');
        $this->v2($user)->get(route('app.expenses.index'))
            ->assertSee(__('expenses.hero.status.up_title'))
            ->assertSee('$60.00 spent this month — more than by the 27th last month.');

        $this->travelTo('2026-06-28 12:00:00');
        $this->v2($user)->get(route('app.expenses.index'))
            ->assertSee(__('expenses.hero.status.down_title'))
            ->assertViewHas('stats', fn (array $stats): bool => $stats['monthOverMonth']['previousMonthTotal'] === 140.0);
    }

    public function test_records_can_be_narrowed_to_a_year_or_a_month(): void
    {
        $user = User::factory()->premium()->create();
        $this->expense($user, 'Feed', 30, '2024-12-31', 'Old straw');
        $this->expense($user, 'Feed', 30, '2025-03-01', 'Spring feed');
        $this->expense($user, 'Feed', 30, '2025-08-01', 'Summer feed');
        $this->expense($user, 'Feed', 30, '2026-06-02', 'New feed');
        $records = fn (array $query) => $this->v2($user)->get(route('app.expenses.index', $query), self::HTMX)->assertOk();

        $this->v2($user)->get(route('app.expenses.index', ['period' => '2025']))->assertOk()
            ->assertSee('id="records-period"', false)
            ->assertSee('hx-include="#records-sort, #records-dir"', false)
            ->assertSee('<option value="2025" selected>All of 2025</option>', false)
            ->assertSeeInOrder(['value="2026-06"', 'value="2025-08"', 'value="2025-03"', 'value="2024-12"'], false)
            ->assertViewHas('expenses', fn ($expenses): bool => $expenses->pluck('description')->all() === ['Summer feed', 'Spring feed']);

        $records(['period' => '2025-03'])->assertSee('Spring feed')->assertDontSee('Summer feed')->assertSee('period=2025-03', false);
        $records(['period' => '2025', 'sort' => 'date', 'dir' => 'asc'])->assertSeeInOrder(['Spring feed', 'Summer feed']);
        $records(['period' => ''])->assertSee('Old straw')->assertSee('New feed');

        // Emptied while it was chosen: the menu stays, to get back
        $this->v2($user)->get(route('app.expenses.index', ['period' => '2025-05']))
            ->assertSee('<option value="2025-05" selected>', false)
            ->assertSee(__('expenses.records.filtered_empty_title'));
    }

    public function test_the_period_stays_on_the_next_pages(): void
    {
        $user = User::factory()->premium()->create();
        foreach (range(1, 7) as $day) {
            $this->expense($user, 'Feed', $day, '2025-03-0'.$day);
        }

        // One month of records: nothing to choose
        $this->v2($user)->get(route('app.expenses.index'))->assertDontSee('id="records-period"', false);
        $this->v2($user)->get(route('app.expenses.index', ['period' => '2025-03']), self::HTMX)
            ->assertSee('period=2025-03&amp;sort=date&amp;dir=desc&amp;page=2', false);
    }

    public function test_spending_with_nothing_to_compare_is_not_called_up_or_down(): void
    {
        $user = User::factory()->premium()->create();
        $this->expense($user, 'Feed', 20, '2026-06-02');

        $this->v2($user)->get(route('app.expenses.index'))->assertOk()
            ->assertSee(__('expenses.hero.status.steady_title'))
            ->assertDontSee(__('expenses.hero.status.down_title'))
            ->assertDontSee(__('expenses.hero.status.up_title'));
    }

    public function test_index_has_the_panel_the_form_and_every_region(): void
    {
        $user = User::factory()->premium()->create();
        $this->expense($user, 'Feed', 30, '2026-05-10');
        $this->expense($user, 'Feed', 20, '2026-06-02');

        $response = $this->v2($user)->get(route('app.expenses.index'))->assertOk();

        // Panel
        $response->assertSee('chicken-coin.webp', false)
            ->assertSee('v2-motion-wobble', false)
            ->assertSee(__('expenses.hero.image_alt'))
            ->assertSee(__('expenses.hero.status.down_title'))
            ->assertSee(__('expenses.hero.status.down_short', ['amount' => '20.00']))
            ->assertSee('$20.00 spent this month — less than by the 17th last month.')
            ->assertSee(__('ui_v2.expenses.all_time'))
            ->assertSee('Last month to the 17th')
            ->assertSee(__('expenses.hero.comparison.this_month'))
            ->assertSee('$30.00');

        // Form
        foreach (['title', 'subtitle', 'submit', 'fields.date', 'fields.category', 'fields.amount', 'fields.description', 'placeholders.description'] as $key) {
            $response->assertSee(__('expenses.form.'.$key));
        }

        foreach (ExpenseCategory::cases() as $category) {
            $response->assertSee('value="'.$category->value.'"', false);
        }

        $response->assertSee('hx-post="'.route('app.expenses.store').'"', false)
            ->assertSeeInOrder(['xv2-submit', 'class="xv2-cat"', 'aria-selected="true"'], false)
            ->assertSee('hx-target="#expense-entries-body"', false)
            ->assertSee('hx-swap="afterbegin"', false)
            ->assertSee('data-offline-queue="expenses"', false)
            ->assertSee(__('ui_v2.expenses.added'))
            ->assertSee(__('ui_v2.expenses.errors_heading'));

        // Summary, drill-down, trend, cost per egg
        $response->assertSee(__('expenses.summary.title'))
            ->assertSee(__('expenses.summary.subtitle'))
            ->assertSee('$50.00')
            ->assertSee(__('expenses.summary.percentage_of_total', ['percentage' => '100.0']))
            ->assertSee(trans_choice('expenses.summary.transactions', 2, ['count' => 2]))
            ->assertSee('id="category-items-panel"', false)
            ->assertSee(__('expenses.category_items.title', ['category' => __('expenses.categories.feed')]))
            ->assertSee(__('expenses.charts.monthly_trend.title'))
            ->assertSee('id="expense-monthly-trend"', false)
            ->assertSee('data-v2-chart=', false)
            ->assertSee('id="cost-per-egg-card"', false)
            ->assertSee(__('expenses.stats.cost_per_egg'));

        // Records
        $response->assertSee(__('expenses.records.heading'))
            ->assertSee('id="records-table"', false)
            ->assertSee('id="expense-entries-body"', false)
            ->assertSee('hx-target="#records-table"', false)
            ->assertSee('aria-sort="descending"', false)
            ->assertSee(__('expenses.records.columns.actions'));

        foreach (['id="xv2-hero-title"', 'id="xv2-hero-status"', 'id="xv2-hero-figures"', 'id="xv2-categories"', 'id="xv2-trend"', 'id="expense-records"'] as $region) {
            $response->assertSee($region, false);
        }

        // The full width, like dashboard and eggs
        $response->assertDontSee('app-layout__content--narrow', false);
    }

    public function test_row_edit_form_and_delete_dialog_are_v2_with_their_htmx_contract(): void
    {
        $user = User::factory()->premium()->create();
        $expense = $this->expense($user, 'Feed', 30, '2026-06-10', 'Layer pellets');

        $this->v2($user)->get(route('app.expenses.show-row', $expense), self::HTMX)->assertOk()
            ->assertSee('id="expense-'.$expense->id.'"', false)
            ->assertSeeInOrder(['xv2-record', 'xv2-date', 'xv2-category', 'v2-cell--main', 'Layer pellets', 'v2-cell--num', '$30.00', 'v2-cell--actions'], false)
            ->assertSee('hx-get="'.route('app.expenses.edit-form', $expense).'"', false)
            ->assertSee('hx-get="'.route('app.expenses.delete-confirm', $expense).'"', false)
            ->assertSee('hx-target="#modal-container"', false)
            ->assertSee('2026-06-10');

        $this->v2($user)->get(route('app.expenses.edit-form', $expense), self::HTMX)->assertOk()
            ->assertSee('v2-row--editing', false)
            ->assertSee('data-refresh-keep', false)
            ->assertSee('name="date"', false)
            ->assertSee('name="category"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="amount"', false)
            ->assertSee('hx-put="'.route('app.expenses.update', $expense).'"', false)
            ->assertSee('hx-include="closest tr"', false)
            ->assertSee('hx-get="'.route('app.expenses.show-row', $expense).'"', false);

        $this->v2($user)->get(route('app.expenses.delete-confirm', $expense), self::HTMX)->assertOk()
            ->assertSee('v2-dialog', false)
            ->assertSee(__('expenses.delete_modal.title'))
            ->assertSee('Layer pellets')
            ->assertSee('$30.00')
            ->assertSee(__('ui.confirm_dialog.cancel'))
            ->assertSee('hx-delete="'.route('app.expenses.destroy', $expense).'"', false)
            ->assertSee('hx-target="#expense-'.$expense->id.'"', false)
            ->assertSee('hx-swap="outerHTML swap:500ms"', false);
    }

    public function test_saving_returns_v2_rows(): void
    {
        $user = User::factory()->premium()->create();
        $data = ['date' => '2026-06-17', 'category' => 'Feed', 'description' => 'Grit', 'amount' => '4.50'];

        $this->v2($user)->post(route('app.expenses.store'), $data, self::HTMX)->assertOk()
            ->assertHeader('HX-Trigger', 'expenses:changed')
            ->assertSee('v2-cell--main', false);

        $expense = $user->expenses()->sole();

        $this->v2($user)->put(route('app.expenses.update', $expense), ['amount' => '6.00'] + $data, self::HTMX)->assertOk()
            ->assertSee('v2-cell--main', false)
            ->assertSee('$6.00');
    }

    public function test_records_fragment_sorts_and_paginates(): void
    {
        $user = User::factory()->premium()->create();

        foreach (range(1, 7) as $day) {
            $this->expense($user, 'Feed', $day, '2026-06-0'.$day);
        }

        $response = $this->v2($user)->get(route('app.expenses.index', ['sort' => 'amount', 'dir' => 'asc']), self::HTMX)
            ->assertOk()
            ->assertViewIs('expenses.partials.records-table')
            ->assertSee('v2-table', false)
            ->assertSee('aria-sort="ascending"', false)
            ->assertSee('v2-pagination', false)
            ->assertDontSee('xv2-top', false);

        $this->assertMatchesRegularExpression('/hx-get="[^"]*sort=amount[^"]*page=2/', $response->getContent());
    }

    public function test_a_page_left_empty_by_a_delete_loads_the_last_one(): void
    {
        $user = User::factory()->premium()->create();

        foreach (range(1, 5) as $day) {
            $this->expense($user, 'Feed', $day, '2026-06-0'.$day);
        }

        $this->v2($user)->get(route('app.expenses.index', ['page' => 2]), self::HTMX)->assertOk()
            ->assertSee('hx-trigger="load"', false)
            ->assertDontSee(__('expenses.records.filtered_empty_title'));

        $this->v2($user)->get(route('app.expenses.category-items', ['category' => 'Feed', 'page' => 2]), self::HTMX)->assertOk()
            ->assertSee('hx-trigger="load"', false);
    }

    public function test_category_items_fragment(): void
    {
        $user = User::factory()->premium()->create();
        $this->expense($user, 'Veterinary', 12, '2026-06-01', 'Worming');

        $this->v2($user)->get(route('app.expenses.category-items', ['category' => 'Veterinary']), self::HTMX)->assertOk()
            ->assertSee('data-category="Veterinary"', false)
            ->assertSee('data-refresh-src=', false)
            ->assertSee('xv2-items', false)
            ->assertSee('Worming')
            ->assertSee(trans_choice('expenses.category_items.subtitle', 1, ['count' => 1]));

        $this->v2($user)->get(route('app.expenses.category-items', ['category' => 'Birds']), self::HTMX)->assertOk()
            ->assertSee(__('expenses.category_items.empty'));
    }

    public function test_cost_per_egg_fragment_remembers_its_window(): void
    {
        $user = User::factory()->premium()->create();
        $this->expense($user, 'Feed', 30, '2026-06-01');
        EggEntry::factory()->create(['user_id' => $user->id, 'date' => '2026-06-01', 'count' => 100]);

        $this->v2($user)->get(route('app.expenses.cost-per-egg', ['window' => 3]), self::HTMX)->assertOk()
            ->assertSee('id="cost-per-egg-card"', false)
            ->assertSee('data-refresh-src="'.route('app.expenses.cost-per-egg', ['window' => 3]).'"', false)
            ->assertSee('v2-segmented', false)
            ->assertSee(__('expenses.stats.empty.not_enough_history', ['window' => '3M']));
    }

    public function test_empty_account_keeps_the_add_target_and_does_not_say_below(): void
    {
        $response = $this->v2(User::factory()->premium()->create())->get(route('app.expenses.index'))->assertOk();

        $response->assertSee('id="expense-entries-body"', false)
            ->assertSee(__('expenses.hero.status.no_expenses_title'))
            ->assertSee(__('ui_v2.expenses.no_expenses_detail'))
            ->assertDontSee(__('expenses.hero.status.no_expenses_detail'))
            ->assertSee(__('expenses.records.empty_title'))
            ->assertSee(__('expenses.summary.empty_title'))
            ->assertSee(__('expenses.category_items.empty_selection'))
            ->assertSee(__('expenses.stats.empty.no_eggs_last_range', ['months' => 24]));
    }

    public function test_v1_is_unchanged_when_v2_is_off(): void
    {
        $this->actingAs(User::factory()->premium()->create())->get(route('app.expenses.index'))->assertOk()
            ->assertSee('expenses-hero', false)
            ->assertSee(__('expenses.hero.status.no_expenses_detail'))
            ->assertDontSee('xv2', false)
            ->assertDontSee('data-refresh', false);
    }

    public function test_page_is_translated_to_serbian(): void
    {
        $user = User::factory()->premium()->create();

        $this->v2($user)->withSession(['locale' => 'sr'])->get(route('app.expenses.index'), ['Accept-Language' => 'sr'])->assertOk()
            ->assertSee(trans('expenses.form.title', [], 'sr'))
            ->assertSee(trans('ui_v2.expenses.no_expenses_detail', [], 'sr'))
            ->assertSee(trans('ui_v2.expenses.added', [], 'sr'));
    }

    public function test_other_users_expenses_stay_private(): void
    {
        $user = User::factory()->premium()->create();
        $other = $this->expense(User::factory()->premium()->create(), 'Feed', 99, '2026-06-05', 'Someone elses feed');

        $this->v2($user)->get(route('app.expenses.index'))->assertOk()->assertDontSee('Someone elses feed');
        $this->v2($user)->get(route('app.expenses.category-items', ['category' => 'Feed']))->assertOk()->assertDontSee('Someone elses feed');
        $this->v2($user)->get(route('app.expenses.show-row', $other))->assertForbidden();
        $this->v2($user)->get(route('app.expenses.edit-form', $other))->assertForbidden();
        $this->v2($user)->get(route('app.expenses.delete-confirm', $other))->assertForbidden();
    }

    private function v2(User $user): static
    {
        return $this->actingAs($user)->withCookie('chickencare_ui', 'v2');
    }

    private function expense(User $user, string $category, float $amount, string $date, string $description = 'Item'): Expense
    {
        return Expense::factory()->create([
            'user_id' => $user->id,
            'category' => $category,
            'amount' => $amount,
            'date' => $date,
            'description' => $description,
        ]);
    }
}
