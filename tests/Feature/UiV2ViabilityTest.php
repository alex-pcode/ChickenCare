<?php

namespace Tests\Feature;

use App\Models\EggEntry;
use App\Models\FlockBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class UiV2ViabilityTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_costs_page_asks_one_question_at_a_time_and_holds_the_result(): void
    {
        $response = $this->withCookie('chickencare_ui', 'v2')->get(route('costs'))->assertOk();

        $response->assertSee('viabilityV2(', false)
            ->assertSee('id="vv2-stage"', false)
            ->assertSee('hen-thinking.webp', false)
            ->assertSee('hen-happy.webp', false)
            ->assertSee('hen-shrug.webp', false)
            ->assertSee('id="bird-count"', false)
            ->assertSee('id="egg-price"', false)
            ->assertSee('id="vv2-custom-amount"', false)
            ->assertSee('id="vv2-ask-result"', false)
            ->assertSee('class="vv2-numbers"', false)
            ->assertSee(__('ui_v2.viability.suggested'))
            ->assertDontSee('viability__', false);

        foreach (__('ui_v2.viability.question') as $step => $question) {
            $response->assertSee('id="vv2-ask-'.$step.'"', false)->assertSee($question);
        }

        foreach (['startingCostOptions', 'acquisitionOptions', 'feedOptions', 'productionOptions'] as $group) {
            foreach (__('viability.js.'.$group) as $option) {
                $response->assertSee('value="'.$option['id'].'"', false);
            }
        }

        // Every choice says when it is the right one
        foreach (Arr::flatten(__('ui_v2.viability.when')) as $when) {
            $response->assertSee($when);
        }

        foreach (__('ui_v2.viability.hint') as $hint) {
            $response->assertSee($hint);
        }

        foreach (['pay', 'get', 'once', 'monthly', 'budget', 'eggs', 'first', 'worth', 'next_years', 'what_if', 'what_if_text', 'not_counted', 'good_part', 'keep_in_mind'] as $label) {
            $response->assertSee(__('ui_v2.viability.expect.'.$label));
        }

        foreach (['saved', 'raised', 'saw'] as $joy) {
            $response->assertSee("lifetime-{$joy}.webp", false);
        }

        foreach (__('ui_v2.viability.expect.not_counted_items') as $title => $text) {
            $response->assertSee($title)->assertSee($text);
        }

        foreach (['setup', 'setup_hint', 'next', 'back', 'skip', 'left', 'numbers', 'one_egg', 'first_year', 'after_year'] as $label) {
            $response->assertSee(__('ui_v2.viability.'.$label));
        }
    }

    public function test_viability_page_starts_from_the_flock_in_the_records(): void
    {
        $user = User::factory()->premium()->create();
        FlockBatch::factory()->for($user)->create([
            'hens_count' => 7, 'brooding_count' => 0, 'current_count' => 7, 'age_at_acquisition' => 'adult',
            'expected_laying_start_date' => null, 'actual_laying_start_date' => null,
        ]);

        foreach (range(0, 9) as $daysAgo) {
            EggEntry::factory()->for($user)->create(['date' => today()->subDays($daysAgo)->toDateString(), 'count' => 5]);
        }

        $response = $this->v2($user)->get(route('app.viability.index'))->assertOk()
            ->assertViewHas('flock', fn (array $flock): bool => $flock['hens'] === 7 && $flock['eggsPerHen'] === 5.0)
            ->assertSee('viabilityGrowth(', false)
            ->assertDontSee('viabilityV2(', false)
            ->assertSee(__('ui_v2.growth.title'))
            ->assertSeeInOrder(['vv2-stepper', 'id="bird-count"', 'vv2-nav', 'vv2-flock', 'vv2-flock__value', 'vv2-answers'], false)
            ->assertSee(__('ui_v2.growth.flock_now'))
            ->assertSee(__('ui_v2.growth.laying_yours'))
            ->assertDontSee(__('ui_v2.growth.feed_yours'))
            ->assertDontSee(__('ui_v2.growth.unknown.title'))
            ->assertSee('id="vv2-ask-result"', false);

        foreach (__('ui_v2.growth.question') as $step => $question) {
            $response->assertSee('id="vv2-ask-'.$step.'"', false)->assertSee($question);
        }

        foreach ([...__('ui_v2.growth.start'), ...__('ui_v2.growth.room')] as $option) {
            $response->assertSee($option['title'])->assertSee($option['when']);
        }
    }

    public function test_viability_page_without_a_flock_points_to_the_batches_and_the_calculator(): void
    {
        $this->v2(User::factory()->premium()->create())->get(route('app.viability.index'))->assertOk()
            ->assertSee(__('ui_v2.growth.unknown.title'))
            ->assertSee('href="'.route('app.batches.index').'"', false)
            ->assertSee('href="'.route('costs').'"', false);
    }

    public function test_the_growth_wording_covers_the_same_keys_in_every_language(): void
    {
        $forms = ['words.hens', 'words.chicks', 'words.flock_hens'];
        $keys = fn (string $locale): array => array_keys(Arr::dot(Arr::except(__('ui_v2.growth', [], $locale), $forms)));

        $this->assertSame($keys('en'), $keys('sr'));
    }

    public function test_the_wording_covers_the_same_keys_in_every_language(): void
    {
        $forms = ['hens', 'chicks', 'saved_birds', 'months', 'years'];
        $keys = fn (string $locale): array => array_keys(Arr::dot(Arr::except(__('ui_v2.viability', [], $locale), [...$forms, 'expect.not_counted_items'])));

        $this->assertSame($keys('en'), $keys('sr'));

        foreach ($forms as $form) {
            $this->assertSame(['one', 'other'], array_keys(__('ui_v2.viability.'.$form, [], 'en')));
            $this->assertSame(['one', 'few', 'other'], array_keys(__('ui_v2.viability.'.$form, [], 'sr')));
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

    public function test_the_first_question_gives_the_eggs_a_week_and_a_day(): void
    {
        $this->withCookie('chickencare_ui', 'v2');

        $this->get(route('costs').'?lang=sr')->assertOk()->assertSee('To je oko :eggs (:day dnevno).', false);
        $this->get(route('costs').'?lang=en')->assertOk()->assertSee('about :eggs (:day a day).', false);
    }

    public function test_public_costs_page_uses_the_v2_calculator(): void
    {
        $this->withCookie('chickencare_ui', 'v2')->get(route('costs'))->assertOk()
            ->assertSee('id="vv2-stage"', false)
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
