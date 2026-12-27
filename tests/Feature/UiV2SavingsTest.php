<?php

namespace Tests\Feature;

use App\Models\EggEntry;
use App\Models\Expense;
use App\Models\FlockBatch;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UiV2SavingsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const HTMX = ['HX-Request' => 'true'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-17 12:00:00');
    }

    public function test_index_has_the_panel_the_price_form_and_every_section(): void
    {
        $user = User::factory()->premium()->hobby()->withEggPrice(0.50)->create();
        $this->eggs($user, 24, '2026-06-02');
        $this->expense($user, 5, '2026-06-03');

        $response = $this->v2($user)->get(route('app.savings.index'))->assertOk();

        $response->assertSee('cute-chicken-pecking-a-calculator.webp', false)
            ->assertSee('v2-motion-entrance', false)
            ->assertSee(__('savings.hero.title'))
            ->assertSee(__('savings.hero.title_short'))
            ->assertSee(__('savings.hero.detail_short'))
            ->assertSee(__('savings.hero.detail'))
            ->assertSee(__('ui_v2.savings.egg_price'))
            ->assertSee(__('ui_v2.savings.apply'))
            ->assertSee('hx-patch="'.route('app.savings.preferences.update').'"', false)
            ->assertSee('name="egg_price"', false)
            ->assertSee('id="savings-financial-summary"', false)
            ->assertSee('data-refresh', false)
            ->assertSee('name="period"', false)
            ->assertSee('hx-target="#savings-financial-summary"', false)
            ->assertSee('hx-push-url="true"', false);

        foreach (['month', 'year', 'custom', 'all'] as $period) {
            $response->assertSee(__('savings.periods.'.$period));
        }

        foreach (['gone', 'given', 'eaten', 'saw', 'saved', 'raised'] as $card) {
            $response->assertSee(__('savings.lifetime.cards.'.$card.'.title'))
                ->assertSee(__('savings.lifetime.cards.'.$card.'.label'))
                ->assertSee('images/v2/lifetime-'.$card.'.webp', false);

            $this->assertFileExists(public_path('images/v2/lifetime-'.$card.'.webp'));
        }
    }

    #[DataProvider('names')]
    public function test_the_page_and_menus_are_named_after_the_goal(string $ui, string $goal, string $locale, string $name, string $title): void
    {
        $user = User::factory()->premium()->create(['chicken_goal' => $goal, 'locale' => $locale]);

        $html = $this->actingAs($user)->withCookie('chickencare_ui', $ui)
            ->get(route('app.savings.index'))->assertOk()
            ->assertSee($title)
            ->assertSee($ui === 'v2' ? 'class="sv2"' : 'class="savings"', false)
            ->getContent();

        foreach (['sidebar-savings-name', 'dock-savings-name'] as $id) {
            $this->assertMatchesRegularExpression('/<span\s+id="'.$id.'"\s*>'.$name.'<\/span>/', $html);
        }

        $other = $goal === 'business' ? 'savings.hero.detail' : 'savings.business_hero.detail';
        $this->assertStringNotContainsString(e(__($other, [], $locale)), $html);
    }

    /**
     * @return array<string, array{string, string, string, string, string}>
     */
    public static function names(): array
    {
        return [
            'business in English' => ['v2', 'business', 'en', 'Profit', 'Your profit'],
            'business in Serbian' => ['v2', 'business', 'sr', 'Zarada', 'Vaša zarada'],
            'hobby in English' => ['v2', 'hobby', 'en', 'Savings', 'Savings Calculator'],
            'hobby in Serbian' => ['v2', 'hobby', 'sr', 'Ušteda', 'Kalkulator uštede'],
            'business in the old design' => ['v1', 'business', 'en', 'Profit', 'Your profit'],
        ];
    }

    public function test_hobby_summary_and_analysis_figures(): void
    {
        $user = User::factory()->premium()->hobby()->withEggPrice(0.50)->create();
        $this->eggs($user, 24, '2026-06-02');
        $this->expense($user, 5, '2026-06-03');

        $this->v2($user)->get(route('app.savings.index'))->assertOk()
            ->assertSee(__('savings.summary.financial_summary'))
            ->assertSee(__('savings.summary.cards.saved.title'))
            ->assertSee(__('savings.summary.cards.net_savings.positive'))
            ->assertSee('sv2-net--good', false)
            ->assertSee('$12.00') // 24 eggs at $0.50
            ->assertSee('$7.00') // less $5 spent
            ->assertSee(__('savings.analysis.cost'))
            ->assertSee('$0.208') // cost per egg
            ->assertSee('$0.292') // profit per egg
            ->assertSee(__('savings.analysis.metrics.unit_eggs'))
            ->assertDontSee(__('savings.analysis.metrics.including_startup'));
    }

    public function test_business_loss_is_worded_and_signed(): void
    {
        $user = User::factory()->premium()->business()->withEggPrice(0.10)->create();
        $this->eggs($user, 10, '2026-06-02');
        $this->expense($user, 20, '2026-06-03');
        Sale::factory()->create(['user_id' => $user->id, 'sale_date' => '2026-06-04', 'total_amount' => 4]);

        $this->v2($user)->get(route('app.savings.index'))->assertOk()
            ->assertSee(__('savings.summary.business_performance'))
            ->assertSee(__('savings.summary.cards.earned.title'))
            ->assertSee(__('savings.summary.cards.net_profit.title'))
            ->assertSee(__('savings.summary.cards.net_profit.negative'))
            ->assertSee('sv2-net--bad', false)
            ->assertSee('−$16.00')
            ->assertSee('−$1.900')
            ->assertSee(__('savings.analysis.profitability'));
    }

    public function test_empty_account_shows_the_analysis_messages(): void
    {
        $user = User::factory()->premium()->create();

        $this->v2($user)->get(route('app.savings.index'))->assertOk()
            ->assertSee(__('savings.analysis.empty.no_egg_production'))
            ->assertSee(__('savings.analysis.empty.insufficient_break_even'))
            ->assertSee('$0.00');
    }

    public function test_period_change_returns_the_v2_summary_fragment(): void
    {
        $user = User::factory()->premium()->create();
        $this->eggs($user, 30, '2026-02-02');
        $this->expense($user, 9, '2026-02-03');

        $this->v2($user)
            ->get(route('app.savings.index', ['period' => 'year']), self::HTMX)
            ->assertOk()
            ->assertViewIs('savings.partials.financial-summary')
            ->assertSee('sv2-summary', false)
            ->assertSee('sv2-analysis', false)
            ->assertSee('$9.00')
            ->assertDontSee('name="egg_price"', false)
            ->assertDontSee(__('savings.lifetime.title'));
    }

    public function test_custom_period_has_both_dates(): void
    {
        $user = User::factory()->premium()->create();

        $this->v2($user)
            ->get(route('app.savings.index', ['period' => 'custom', 'from' => '2026-03-01', 'to' => '2026-04-01']), self::HTMX)
            ->assertOk()
            ->assertSee(__('ui_v2.savings.from'))
            ->assertSee(__('ui_v2.savings.to'))
            ->assertSee('value="2026-03-01"', false)
            ->assertSee('value="2026-04-01"', false)
            ->assertSee('id="from"', false)
            ->assertSee('id="to"', false);
    }

    public function test_all_time_marks_the_figures_as_including_startup(): void
    {
        $user = User::factory()->premium()->create();
        $this->eggs($user, 30, '2025-02-02');
        $this->expense($user, 9, '2025-02-03');

        $this->v2($user)
            ->get(route('app.savings.index', ['period' => 'all']), self::HTMX)
            ->assertOk()
            ->assertSee(__('savings.analysis.metrics.cost_per_egg').__('savings.analysis.metrics.including_startup'));
    }

    public function test_lifetime_impact_counts(): void
    {
        $user = User::factory()->premium()->create();
        $this->eggs($user, 1000, '2026-06-01');
        $this->eggs($user, 500, '2026-06-10');
        FlockBatch::factory()->create(['user_id' => $user->id, 'initial_count' => 1234]);

        $this->v2($user)->get(route('app.savings.index'))->assertOk()
            ->assertSee('300') // omelettes
            ->assertSee('1,234');
    }

    public function test_saving_the_egg_price_updates_the_figures_the_page_fetches_again(): void
    {
        $user = User::factory()->premium()->hobby()->withEggPrice(0.50)->create();
        $this->eggs($user, 24, '2026-02-02');

        $this->v2($user)
            ->patch(route('app.savings.preferences.update'), ['egg_price' => 1.25], self::HTMX)
            ->assertOk()
            ->assertViewIs('savings.partials.financial-summary')
            ->assertSee('sv2-summary', false);

        $this->v2($user->refresh())
            ->get(route('app.savings.index', ['period' => 'year']))
            ->assertOk()
            ->assertSee('$30.00');
    }

    public function test_rejected_price_and_period_return_messages_the_page_can_list(): void
    {
        $user = User::factory()->premium()->create();

        $this->v2($user)
            ->patch(route('app.savings.preferences.update'), ['egg_price' => -1], self::HTMX)
            ->assertStatus(422)
            ->assertSee('class="form-error"', false);

        $this->v2($user)
            ->get(route('app.savings.index', ['period' => 'custom', 'from' => '2026-05-01', 'to' => '2026-04-01']), self::HTMX)
            ->assertStatus(422)
            ->assertSee('class="form-error"', false);
    }

    private function v2(User $user): static
    {
        return $this->actingAs($user)->withCookie('chickencare_ui', 'v2');
    }

    private function eggs(User $user, int $count, string $date): void
    {
        EggEntry::factory()->create(['user_id' => $user->id, 'date' => $date, 'count' => $count]);
    }

    private function expense(User $user, float $amount, string $date): void
    {
        Expense::factory()->create(['user_id' => $user->id, 'amount' => $amount, 'date' => $date]);
    }
}
