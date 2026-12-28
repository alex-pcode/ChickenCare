<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\EggEntry;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class UiV2CrmTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const HTMX = ['HX-Request' => 'true'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-17 12:00:00');
    }

    public function test_crm_page_has_the_panel_the_tabs_and_the_sale_form(): void
    {
        $user = User::factory()->premium()->create();
        $customer = $this->customer($user, 'Green Bakery');
        $this->sale($user, $customer, ['sale_date' => '2026-05-10']);
        $this->sale($user, $customer, ['sale_date' => '2026-06-02']);
        $this->sale($user, $customer, ['sale_date' => '2026-06-03']);

        $response = $this->v2($user)->get(route('app.crm.index'))->assertOk();

        $response->assertSee('cute-chicken-business.webp', false)
            ->assertSee('v2-motion-entrance', false)
            ->assertSee(__('crm.hero.strong_month_title'))
            ->assertSee('2 sales recorded in June.')
            ->assertSee('v2-panel__facts', false)
            ->assertSeeInOrder([__('ui_v2.crm.hero_this_month'), 'Last month to the 17th', __('ui_v2.crm.hero_customers')])
            // The full-width panel, then the tabs, then the part they swap
            ->assertSeeInOrder(['crmv2-hero-title', 'crmv2-hero-figures', 'crmv2-nav', 'id="crm-tab-content"'], false)
            ->assertSee(__('crm.tabs.quick_sale'))
            ->assertSee(__('crm.tabs.customers'))
            ->assertSee('href="'.route('app.crm.reports').'"', false)
            ->assertSee('id="crm-tab-content"', false)
            ->assertSee('data-loading-skeleton="crm-tab"', false)
            ->assertSee(__('crm.quick_sale.form.title'))
            ->assertSee('Green Bakery')
            ->assertSee('v2:refresh', false)
            // Without this hx-boost also submits the form and reloads the page
            ->assertSee('hx-boost="false" x-on:submit.prevent="submitSale"', false);

        foreach (['qs-customer', 'qs-date', 'qs-eggs', 'qs-price-per-egg', 'qs-notes', 'crmv2-hero-title', 'crmv2-hero-status', 'crmv2-hero-figures'] as $id) {
            $response->assertSee('id="'.$id.'"', false);
        }

        $response->assertDontSee('app-layout__content--narrow', false)
            ->assertDontSee('crm-page__hero', false);
    }

    public function test_quick_sale_tab_fragment_and_the_empty_customer_list(): void
    {
        $user = User::factory()->premium()->create();

        $this->v2($user)->get(route('app.crm.index', ['tab' => 'quick-sale']), self::HTMX + ['HX-Target' => 'crm-tab-content'])
            ->assertOk()
            ->assertViewIs('crm.partials.tab-quick-sale')
            ->assertSee('crmv2-quick', false)
            ->assertSee(__('crm.quick_sale.form.placeholders.customer_empty'))
            ->assertSee('disabled="disabled"', false)
            ->assertDontSee('crmv2-grid', false);
    }

    public function test_sales_are_compared_with_the_same_days_of_last_month(): void
    {
        $user = User::factory()->premium()->create();
        $sell = fn (int $count, string $date) => Sale::factory()->count($count)->create(['user_id' => $user->id, 'customer_id' => null, 'sale_date' => $date]);
        $sell(19, '2026-05-02');
        $sell(1, '2026-05-05');
        $sell(30, '2026-05-28');
        $sell(2, '2026-06-01');

        // The 5th: 2 against 20 is a drop, but far too soon to say so
        $this->travelTo('2026-06-05 12:00:00');
        $this->v2($user)->get(route('app.crm.index'))->assertOk()
            ->assertSee('2 sales so far this month')
            ->assertSee(__('crm.hero.early_detail'))
            ->assertSee('Last month to the 5th')
            ->assertViewHas('heroStats', fn (array $stats): bool => $stats['lastMonthSales'] === 20)
            ->assertDontSee(__('crm.hero.down_month_title'))
            ->assertDontSee('v2-change', false);

        // The 27th: 19 against 20, the 30 sold later in May left out
        $sell(17, '2026-06-20');
        $this->travelTo('2026-06-27 12:00:00');
        $this->v2($user)->get(route('app.crm.index'))
            ->assertSee('19 sales so far this month')
            ->assertSee(__('crm.hero.steady_detail'))
            ->assertSee('5%');

        // The 28th: that day counts, so 19 against 50
        $this->travelTo('2026-06-28 12:00:00');
        $this->v2($user)->get(route('app.crm.index'))
            ->assertSee(__('crm.hero.down_month_title'))
            ->assertSee('19 sales recorded — fewer than by the 28th last month.')
            ->assertViewHas('heroStats', fn (array $stats): bool => $stats['lastMonthSales'] === 50);
    }

    public function test_the_sales_count_follows_serbian_grammar(): void
    {
        app()->setLocale('sr');

        foreach ([1 => '1 prodaja evidentirana', 5 => '5 prodaja evidentirano', 12 => '12 prodaja evidentirano', 21 => '21 prodaja evidentirana', 34 => '34 prodaje evidentirane'] as $count => $words) {
            $this->assertSame($words.' — manje nego prošlog meseca do 27.', trans_choice('crm.hero.down_month_detail', $count, ['day' => '27.']));
        }
    }

    public function test_all_sales_can_be_narrowed_to_a_year_or_a_month(): void
    {
        $user = User::factory()->premium()->create();
        $old = $this->sale($user, null, ['sale_date' => '2024-12-31']);
        $spring = $this->sale($user, null, ['sale_date' => '2025-03-31']);
        Sale::factory()->count(16)->create(['user_id' => $user->id, 'customer_id' => null, 'sale_date' => '2026-06-05']);

        $this->v2($user)->get(route('app.sales.index', ['period' => '2025']))->assertOk()
            ->assertSee('<option value="2025" selected>All of 2025</option>', false)
            ->assertSee('id="sale-'.$spring->id.'"', false)
            ->assertDontSee('id="sale-'.$old->id.'"', false);

        // From the menu only the list comes back, and the period goes along to page 2
        $this->v2($user)->get(route('app.sales.index', ['period' => '2026-06']), self::HTMX)->assertOk()
            ->assertViewIs('sales.partials.table')
            ->assertSee('period=2026-06&amp;page=2', false);
        $this->v2($user)->get(route('app.sales.index', ['period' => '']), self::HTMX)->assertViewIs('sales.partials.table')->assertSee('page=2', false);

        $this->v2($user)->get(route('app.sales.index', ['period' => '2025-05']))
            ->assertSee(__('ui_v2.crm.sales_none_in_period'))
            ->assertDontSee(__('ui_v2.crm.sales_empty_title'));
    }

    public function test_new_sales_are_marked_paid_unless_unticked(): void
    {
        $user = User::factory()->premium()->create();

        $this->v2($user)->get(route('app.crm.index'))
            ->assertOk()
            ->assertSee('id="qs-paid" x-model="paid"', false)
            ->assertSee('paid: true,', false)
            ->assertSee('paid: this.paid,', false)
            ->assertSee('href="'.route('app.sales.index').'"', false);
    }

    public function test_sales_tab_lists_what_is_still_to_be_paid_longest_waiting_first(): void
    {
        $user = User::factory()->premium()->create();
        $bakery = $this->customer($user, 'Green Bakery');
        $recent = $this->sale($user, $bakery, ['sale_date' => '2026-06-02', 'dozen_count' => 2, 'individual_count' => 3, 'total_amount' => 9.5, 'paid' => false]);
        $old = $this->sale($user, null, ['sale_date' => '2025-10-05', 'total_amount' => 4, 'paid' => false]);
        $paid = $this->sale($user, $bakery, ['total_amount' => 7, 'paid' => true]);
        $free = $this->sale($user, $bakery, ['total_amount' => 0, 'paid' => false]);
        $foreign = $this->sale(User::factory()->premium()->create(), null, ['total_amount' => 5, 'paid' => false]);

        $response = $this->v2($user)->get(route('app.crm.index'))
            ->assertOk()
            ->assertSee('id="crm-owed" class="crmv2-owed" data-refresh', false)
            ->assertSee('$13.50 · 2 sales')
            ->assertSeeInOrder(['id="crm-owed-'.$old->id.'"', __('ui_v2.crm.walk_in'), 'id="crm-owed-'.$recent->id.'"', 'Green Bakery', '27 eggs', '$9.50'], false)
            ->assertSee(__('ui_v2.crm.mark_paid'));

        // The address on the button itself, tapped twice
        $this->assertSame(1, preg_match('/id="crm-owed-'.$old->id.'".*?hx-patch="([^"]+)"/s', $response->getContent(), $button));

        foreach (range(1, 2) as $tap) {
            $this->v2($user)->withHeaders(self::HTMX)->patch(html_entity_decode($button[1]))->assertOk();
            $this->assertTrue($old->fresh()->paid);
        }

        foreach ([$paid, $free, $foreign] as $sale) {
            $response->assertDontSee('id="crm-owed-'.$sale->id.'"', false);
        }
    }

    public function test_the_unpaid_list_is_left_out_when_everything_is_paid(): void
    {
        $user = User::factory()->premium()->create();
        $this->sale($user, null, ['total_amount' => 7, 'paid' => true]);

        $this->v2($user)->get(route('app.crm.index'))
            ->assertOk()
            ->assertSee('id="crm-owed"', false)
            ->assertDontSee('crm-owed-title', false);
    }

    public function test_a_long_unpaid_list_shows_twenty_and_counts_the_rest(): void
    {
        $user = User::factory()->premium()->create();
        Sale::factory()->count(23)->create(['user_id' => $user->id, 'customer_id' => null, 'sale_date' => '2026-06-05', 'total_amount' => 2, 'paid' => false]);

        $response = $this->v2($user)->get(route('app.crm.index'))
            ->assertOk()
            ->assertSee('$46.00 · 23 sales')
            ->assertSee(__('ui_v2.crm.owed_more', ['count' => 3]));

        $this->assertSame(20, substr_count($response->getContent(), '<tr id="crm-owed-'));
    }

    public function test_customers_tab_and_table_fragments(): void
    {
        $user = User::factory()->premium()->create();
        $customer = $this->customer($user, 'Ana Markovic', '065 901');
        $notes = 'Deliver on Saturdays before noon. Call the customer before leaving the farm.';
        $customer->update(['notes' => $notes]);
        $this->customer($user, 'Inactive Ivan', null, false);

        $this->v2($user)->get(route('app.crm.index', ['tab' => 'customers']), self::HTMX + ['HX-Target' => 'crm-tab-content'])
            ->assertOk()
            ->assertViewIs('crm.partials.tab-customers')
            ->assertSee(__('crm.customers.add'))
            ->assertSee('id="cf-name"', false)
            ->assertSee('id="cf-phone"', false)
            ->assertSee('id="cf-notes"', false)
            ->assertSee('hx-boost="false" x-on:submit.prevent="submitCustomer"', false)
            ->assertSee('id="crm-customers-table"', false)
            ->assertSee('id="crm-customer-'.$customer->id.'"', false)
            ->assertSeeInOrder(['Ana Markovic', __('crm.customers.table.phone'), '065 901', '<summary>', __('crm.customers.table.notes'), '</summary>', $notes], false)
            ->assertSee('openEditForm(', false)
            ->assertSee('armDelete('.$customer->id.')', false)
            ->assertDontSee('Inactive Ivan');

        $this->v2($user)->get(route('app.crm.index', ['tab' => 'customers', 'sort' => 'name', 'dir' => 'asc']), self::HTMX + ['HX-Target' => 'crm-customers-table'])
            ->assertOk()
            ->assertViewIs('crm.partials.customers-table')
            ->assertSee('aria-sort="ascending"', false)
            ->assertSee('data-refresh-src="'.e(route('app.crm.index', ['tab' => 'customers', 'sort' => 'name', 'dir' => 'asc'])).'"', false)
            ->assertSee('065 901');
    }

    public function test_customers_tab_empty_state(): void
    {
        $this->v2(User::factory()->premium()->create())->get(route('app.crm.index', ['tab' => 'customers']))
            ->assertOk()
            ->assertSee(__('crm.customers.empty_title'))
            ->assertSee(__('crm.hero.no_sales_title'));
    }

    public function test_reports_overview_page_and_its_hooks(): void
    {
        $user = User::factory()->premium()->create();
        $customer = $this->customer($user, 'Green Bakery');
        $this->sale($user, $customer, ['sale_date' => '2026-05-10']);
        $this->sale($user, $customer, ['sale_date' => '2026-06-02']);

        $response = $this->v2($user)->get(route('app.crm.reports'))->assertOk();

        foreach (['crm-reports-content', 'crm-reports-overview-wrapper', 'crm-period', 'crm-from', 'crm-to', 'crm-revenue-trend', 'crm-pipeline-chart', 'crm-paid-free-pie'] as $id) {
            $response->assertSee('id="'.$id.'"', false);
        }

        $this->assertSame(1, substr_count($response->getContent(), 'class="crmr-nav"'));

        $response->assertSee('data-v2-chart=', false)
            ->assertSeeInOrder(['id="crm-reports-content"', 'crmr-panel', 'crmr-nav', 'crmr-charts'], false)
            ->assertSee('hx-trigger="crm:changed from:body"', false)
            // htmx names the target itself: it must be the one the controller answers with a fragment
            ->assertSee('hx-target="#crm-reports-content"', false)
            ->assertDontSee('hx-target="this"', false)
            ->assertSee('href="'.route('app.crm.index', ['tab' => 'quick-sale']).'"', false)
            ->assertSee('href="'.route('app.crm.index', ['tab' => 'customers']).'"', false)
            ->assertSee('hx-get="'.e(route('app.crm.reports', ['view' => 'customer', 'partial' => 1])).'"', false)
            ->assertSee(__('crm.reports.revenue_overview'))
            ->assertSee(__('crm.reports.sales_history'))
            ->assertSee('Green Bakery')
            ->assertSee(__('crm.reports.all_customers_active'))
            ->assertDontSee('crm-page__back-link', false)
            ->assertDontSee('app-layout__content--narrow', false);
    }

    public function test_reports_fragments_and_custom_period(): void
    {
        $user = User::factory()->premium()->create();
        $customer = $this->customer($user, 'Green Bakery');
        $this->sale($user, $customer, ['sale_date' => '2026-02-10', 'notes' => 'February order']);
        $this->sale($user, $customer, ['sale_date' => '2026-06-02', 'notes' => 'June order']);
        $headers = self::HTMX + ['HX-Target' => 'crm-reports-content'];

        $this->v2($user)->get(route('app.crm.reports', ['view' => 'overview', 'period' => 'custom', 'from' => '2026-06-01', 'to' => '2026-06-17']), $headers)
            ->assertOk()
            ->assertViewIs('crm.partials.tab-reports-overview')
            ->assertSee('custom: true', false)
            ->assertSee('value="2026-06-01"', false)
            ->assertSee('June order')
            ->assertDontSee('February order')
            // The tabs come with each report, under its panel
            ->assertSeeInOrder(['crmr-panel', 'crmr-nav', 'crmv2-tabs', 'id="crmr-view-overview"', 'aria-current="true"', 'id="crmr-view-customer"', 'June order'], false);

        $this->v2($user)->get(route('app.crm.reports', ['view' => 'customer']), $headers)
            ->assertOk()
            ->assertViewIs('crm.partials.tab-reports-customer')
            ->assertSee('id="crm-customer-select"', false)
            ->assertSee('name="customer_id"', false)
            ->assertSee('hx-get="'.route('app.crm.reports', ['view' => 'customer']).'" hx-trigger="change"', false)
            ->assertSee(__('crm.reports.select_customer_title'))
            ->assertSeeInOrder(['crmr-panel', 'crmr-nav', 'id="crmr-view-overview"', 'id="crmr-view-customer"', 'aria-current="true"'], false);

        $chosen = $this->v2($user)->get(route('app.crm.reports', ['view' => 'customer', 'customer_id' => $customer->id]), $headers)
            ->assertOk()
            ->assertSeeInOrder(['crmr-panel', 'Green Bakery', 'crmr-nav', 'id="crmr-view-customer"', 'aria-current="true"'], false);
        $this->assertSame(1, substr_count($chosen->getContent(), 'class="crmr-nav"'));
    }

    public function test_production_figures_say_which_months_they_add_up(): void
    {
        $user = User::factory()->premium()->create();
        $customer = $this->customer($user, 'Green Bakery');
        foreach (['2025-12-10' => 1000, '2026-02-10' => 300, '2026-06-10' => 50] as $date => $eggs) {
            EggEntry::factory()->for($user)->create(['date' => $date, 'count' => $eggs]);
            $this->sale($user, $customer, ['sale_date' => $date]);
        }

        $periods = [
            [['period' => 'all'], 350, 'last 6 months'],
            [['period' => 'year'], 350, 'this year'],
            [['period' => 'month'], 50, 'this month'],
            [['period' => 'custom', 'from' => '2026-02-01', 'to' => '2026-02-28'], 300, 'in this period'],
        ];

        foreach (['v2', 'v1'] as $version) {
            foreach ($periods as [$query, $produced, $label]) {
                $this->actingAs($user)->withCookie('chickencare_ui', $version)
                    ->get(route('app.crm.reports', $query))
                    ->assertOk()
                    ->assertViewHas('productionPeriod', $label)
                    ->assertSeeTextInOrder([__('crm.reports.production_vs_sales'), __('crm.reports.produced'), (string) $produced, $label, __('crm.reports.sold'), $label]);
            }
        }
    }

    public function test_reports_per_customer_states(): void
    {
        $user = User::factory()->premium()->create();
        $customer = $this->customer($user, 'Green Bakery', '065 901');
        $quiet = $this->customer($user, 'No Sales Nina');
        $this->sale($user, $customer, ['sale_date' => '2026-05-10']);
        $this->sale($user, $customer, ['sale_date' => '2026-06-02', 'notes' => 'At the gate']);
        $foreign = $this->customer(User::factory()->premium()->create(), 'Someone Else');

        $report = fn (int $id) => $this->v2($user)->get(route('app.crm.reports', ['view' => 'customer', 'customer_id' => $id]))->assertOk();

        $report($customer->id)
            ->assertSee('065 901')
            ->assertSee('At the gate')
            ->assertSee(__('crm.reports.last_purchase'))
            ->assertSee('id="crm-customer-trend"', false)
            ->assertSee('id="crm-customer-donut"', false)
            ->assertSee(__('crm.reports.totals'));

        $report($quiet->id)
            ->assertSee(__('crm.reports.no_transactions_yet'))
            ->assertDontSee('id="crm-customer-trend"', false)
            ->assertDontSee('id="crm-customer-donut"', false);

        $report($foreign->id)
            ->assertSee(__('crm.reports.customer_not_found'))
            ->assertDontSee('Someone Else');
    }

    public function test_reports_empty_account(): void
    {
        $this->v2(User::factory()->premium()->create())->get(route('app.crm.reports'))
            ->assertOk()
            ->assertSee(__('crm.reports.empty_title'))
            ->assertSee('id="crm-period"', false)
            ->assertDontSee('data-v2-chart=', false);
    }

    public function test_reports_are_v1_when_v2_is_off(): void
    {
        $this->actingAs(User::factory()->premium()->create())->get(route('app.crm.reports'))
            ->assertOk()
            ->assertSee('crm-page__back-link', false)
            ->assertDontSee('crmr-nav', false);
    }

    public function test_v1_is_unchanged_when_v2_is_off(): void
    {
        $this->actingAs(User::factory()->premium()->create())->get(route('app.crm.index'))->assertOk()
            ->assertSee('crm-page__hero', false)
            ->assertDontSee('crmv2', false);
    }

    public function test_pages_are_translated_to_serbian(): void
    {
        $user = User::factory()->premium()->create(['locale' => 'sr']);

        $this->v2($user)->get(route('app.crm.index'))->assertOk()
            ->assertSeeInOrder(['crmv2-hero-figures', 'Ovog meseca', 'Prošlog meseca']);

        $this->v2($user)->get(route('app.sales.index'))->assertOk()
            ->assertSee(trans('ui_v2.crm.record_sale', [], 'sr'))
            ->assertSee(trans('ui_v2.crm.sales_empty_title', [], 'sr'));

        $this->v2($user)->get(route('app.customers.index'))->assertOk()
            ->assertSee(trans('ui_v2.crm.add_customer', [], 'sr'));
    }

    public function test_other_users_rows_stay_private(): void
    {
        $user = User::factory()->premium()->create();
        $other = User::factory()->premium()->create();
        $customer = $this->customer($other, 'Someone Else');
        $sale = $this->sale($other, $customer);

        $this->v2($user)->get(route('app.customers.index'))->assertOk()->assertDontSee('Someone Else');
        $this->v2($user)->get(route('app.sales.show-row', $sale))->assertForbidden();
        $this->v2($user)->get(route('app.sales.edit-form', $sale))->assertForbidden();
        $this->v2($user)->get(route('app.customers.edit-form', $customer))->assertForbidden();
    }

    private function v2(User $user): static
    {
        return $this->actingAs($user)->withCookie('chickencare_ui', 'v2');
    }

    private function customer(User $user, string $name, ?string $phone = null, bool $active = true): Customer
    {
        return Customer::factory()->create(['user_id' => $user->id, 'name' => $name, 'phone' => $phone, 'is_active' => $active]);
    }

    private function sale(User $user, ?Customer $customer, array $attributes = []): Sale
    {
        return Sale::factory()->create(array_merge(
            ['user_id' => $user->id, 'customer_id' => $customer?->id, 'sale_date' => '2026-06-05'],
            $attributes,
        ));
    }
}
