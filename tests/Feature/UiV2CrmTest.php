<?php

namespace Tests\Feature;

use App\Models\Customer;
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

        $response = $this->v2($user)->get(route('app.crm.index'))->assertOk();

        $response->assertSee('cute-chicken-business.webp', false)
            ->assertSee('v2-motion-entrance', false)
            ->assertSee(__('crm.hero.strong_month_title'))
            ->assertSee(__('crm.hero.strong_month_detail', ['count' => 1, 'sales' => 'sale', 'month' => 'June']))
            ->assertSee(__('crm.hero.comparison_title'))
            ->assertSee(__('crm.hero.last_month'))
            ->assertSee(__('crm.hero.this_month'))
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

    public function test_customers_tab_and_table_fragments(): void
    {
        $user = User::factory()->premium()->create();
        $customer = $this->customer($user, 'Ana Markovic', '065 901');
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

    public function test_reports_keep_the_old_content_until_approved(): void
    {
        $this->v2(User::factory()->premium()->create())->get(route('app.crm.reports'))
            ->assertOk()
            ->assertSee('data-ui="v2"', false)
            ->assertSee('crm-reports-content', false)
            ->assertSee('href="'.route('app.crm.index').'"', false);
    }

    public function test_sales_page_and_its_fragments(): void
    {
        $user = User::factory()->premium()->create();
        $customer = $this->customer($user, 'Green Bakery');
        $sale = $this->sale($user, $customer, ['sale_date' => '2026-06-10', 'total_amount' => 12.5, 'paid' => false]);

        $this->v2($user)->get(route('app.sales.index'))->assertOk()
            ->assertSee(__('ui_v2.crm.record_sale'))
            ->assertSee('hx-post="'.route('app.sales.store').'"', false)
            ->assertSee('hx-target="#sales-body"', false)
            ->assertSee('hx-swap="afterbegin"', false)
            ->assertSee('name="paid"', false)
            ->assertSee('id="sales-table-container"', false)
            ->assertSee('id="sales-body"', false)
            ->assertSee('$12.50')
            ->assertSee('Green Bakery');

        $this->v2($user)->get(route('app.sales.show-row', $sale), self::HTMX)->assertOk()
            ->assertSee('id="sale-'.$sale->id.'"', false)
            ->assertSee('hx-patch="'.route('app.sales.toggle-payment', $sale).'"', false)
            ->assertSee('hx-delete="'.route('app.sales.destroy', $sale).'"', false)
            ->assertSee('hx-confirm="'.__('ui_v2.crm.delete_sale_title').'"', false)
            ->assertSee(__('ui_v2.crm.unpaid'));

        $this->v2($user)->get(route('app.sales.edit-form', $sale), self::HTMX)->assertOk()
            ->assertSee('v2-row--editing', false)
            ->assertSee('data-refresh-keep', false)
            ->assertSee('hx-put="'.route('app.sales.update', $sale).'"', false)
            ->assertSee('hx-include="closest tr"', false)
            ->assertSee('name="individual_count"', false)
            ->assertSee('name="customer_id"', false);

        $this->v2($user)->patch(route('app.sales.toggle-payment', $sale), [], self::HTMX)->assertOk()
            ->assertHeader('HX-Trigger', 'crm:changed')
            ->assertSee('v2-badge--up', false);
    }

    public function test_sales_pages_are_fetched_by_htmx(): void
    {
        $user = User::factory()->premium()->create();
        $customer = $this->customer($user, 'Green Bakery');

        foreach (range(1, 16) as $day) {
            $this->sale($user, $customer, ['sale_date' => '2026-05-'.str_pad((string) $day, 2, '0', STR_PAD_LEFT)]);
        }

        $this->v2($user)->get(route('app.sales.index', ['page' => 2]), self::HTMX)->assertOk()
            ->assertViewIs('sales.partials.table')
            ->assertSee('v2-pagination', false)
            ->assertSee('hx-target="#sales-table-container"', false);

        $this->v2($user)->get(route('app.sales.index', ['page' => 3]), self::HTMX)->assertOk()
            ->assertSee('hx-trigger="load"', false);
    }

    public function test_empty_sales_and_customers_pages_keep_the_add_targets(): void
    {
        $user = User::factory()->premium()->create();

        $this->v2($user)->get(route('app.sales.index'))->assertOk()
            ->assertSee('id="sales-body"', false)
            ->assertSee(__('ui_v2.crm.sales_empty_title'));

        $this->v2($user)->get(route('app.customers.index'))->assertOk()
            ->assertSee('id="customers-body"', false)
            ->assertSee(__('ui_v2.crm.customers_empty_title'));
    }

    public function test_sales_report_and_its_results_fragment(): void
    {
        $user = User::factory()->premium()->create();
        $customer = $this->customer($user, 'Green Bakery');
        $this->sale($user, $customer, ['sale_date' => '2026-06-02', 'total_amount' => 10, 'paid' => true]);
        $this->sale($user, null, ['sale_date' => '2026-06-15', 'total_amount' => 4, 'paid' => false]);

        $this->v2($user)->get(route('app.sales.reports'))->assertOk()
            ->assertSee('hx-target="#report-content"', false)
            ->assertSee('name="from"', false)
            ->assertSee('name="to"', false)
            ->assertSee(__('ui_v2.crm.total_revenue'))
            ->assertSee('$14.00')
            ->assertSee('$7.00')
            ->assertSee(__('ui_v2.crm.by_customer'))
            ->assertSee(__('ui_v2.crm.weekly'))
            ->assertSee(__('ui_v2.crm.walk_in'));

        $this->v2($user)->get(route('app.sales.reports', ['from' => '2025-01-01', 'to' => '2025-01-31']), self::HTMX)->assertOk()
            ->assertViewIs('sales.partials.report-results')
            ->assertSee(__('ui_v2.crm.report_empty_title'));
    }

    public function test_customers_page_and_its_fragments(): void
    {
        $user = User::factory()->premium()->create();
        $customer = $this->customer($user, 'Ana Markovic');

        $this->v2($user)->get(route('app.customers.index'))->assertOk()
            ->assertSee('hx-post="'.route('app.customers.store').'"', false)
            ->assertSee('hx-target="#customers-body"', false)
            ->assertSee('id="customer-search"', false)
            ->assertSee('hx-include="#customer-search"', false)
            ->assertSee(__('ui_v2.crm.status_inactive'))
            ->assertSee('id="customer-'.$customer->id.'"', false)
            ->assertSee('hx-confirm="'.__('ui_v2.crm.deactivate_title').'"', false);

        $this->v2($user)->get(route('app.customers.index', ['status' => 'all', 'search' => 'Ana']), self::HTMX)->assertOk()
            ->assertViewIs('customers.partials.table')
            ->assertSee('Ana Markovic');

        $this->v2($user)->get(route('app.customers.edit-form', $customer), self::HTMX)->assertOk()
            ->assertSee('v2-row--editing', false)
            ->assertSee('hx-put="'.route('app.customers.update', $customer).'"', false)
            ->assertSee('name="notes"', false);

        $this->v2($user)->post(route('app.customers.store'), ['name' => 'New One'], self::HTMX)->assertOk()
            ->assertHeader('HX-Trigger', 'crm:changed')
            ->assertSee('v2-cell--main', false);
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
