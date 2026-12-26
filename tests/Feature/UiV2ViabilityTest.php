<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class UiV2ViabilityTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_index_has_the_panel_every_choice_and_every_result(): void
    {
        $response = $this->v2(User::factory()->premium()->create())->get(route('app.viability.index'))->assertOk();

        $response->assertSee('cute-chickens-discussing.webp', false)
            ->assertSee('v2-motion-rock', false)
            ->assertSee(__('viability.hero.notice'))
            ->assertSee(__('viability.hero.notice_short'))
            ->assertSee(__('ui_v2.viability.intro'))
            ->assertSee(__('ui_v2.viability.intro_more'))
            ->assertSee(__('ui_v2.viability.no_birds'))
            ->assertSee(__('viability.sections.starting_investment.reminder_body'))
            ->assertSee('viabilityCalculator(', false)
            ->assertSee('id="bird-count"', false)
            ->assertSee('id="egg-price"', false)
            ->assertSee('id="vv2-custom-amount"', false)
            ->assertSee('class="vv2-bar"', false)
            ->assertDontSee('viability__', false);

        foreach (['startingCostOptions', 'acquisitionOptions', 'feedOptions', 'productionOptions'] as $group) {
            foreach (__('viability.js.'.$group) as $option) {
                $response->assertSee($option['title'])->assertSee($option['description']);

                foreach ($option['details'] as $detail) {
                    $response->assertSee($detail);
                }
            }
        }

        foreach (['monthly_egg_production', 'monthly_egg_value', 'monthly_feed_cost', 'monthly_profit'] as $metric) {
            $response->assertSee(__('viability.metrics.'.$metric));
        }

        foreach (['starting_investment', 'acquisition', 'parameters', 'feeding', 'production', 'analysis', 'timeline', 'annual_summary', 'payback', 'assessment'] as $section) {
            $response->assertSee(__('viability.sections.'.$section.'.title'));
        }
    }

    public function test_htmx_results_use_the_v2_fragment(): void
    {
        $user = User::factory()->premium()->create();
        $url = fn (float $price): string => route('app.viability.index', ['birds' => 8, 'laying_rate' => 0.7, 'price_per_dozen' => $price, 'monthly_feed_cost' => 28, 'cost_per_bird' => 20, 'sell_as' => 'dozen']);

        $this->v2($user)->get($url(3), ['HX-Request' => 'true'])->assertOk()
            ->assertSee('vv2-server', false)
            ->assertSee(__('viability.results.profitable'))
            ->assertSee(__('viability.results.break_even_title'))
            ->assertDontSee(__('viability.results.not_viable_title'))
            ->assertDontSee('app-layout', false);

        $this->v2($user)->get($url(1), ['HX-Request' => 'true'])->assertOk()
            ->assertSee(__('viability.results.loss'))
            ->assertSee(__('viability.results.not_viable_title'));
    }

    public function test_public_costs_page_uses_the_v2_calculator(): void
    {
        $this->withCookie('chickencare_ui', 'v2')->get(route('costs'))->assertOk()
            ->assertSee('id="vv2-answers"', false)
            ->assertDontSee('viability__', false);

        $this->withCookie('chickencare_ui', 'v1')->get(route('costs'))->assertOk()
            ->assertSee('viability__hero', false)
            ->assertDontSee('vv2', false);
    }

    private function v2(User $user): static
    {
        return $this->actingAs($user)->withCookie('chickencare_ui', 'v2');
    }
}
