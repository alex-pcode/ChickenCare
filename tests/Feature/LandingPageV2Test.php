<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class LandingPageV2Test extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_see_the_app_then_the_problems_then_the_calculator(): void
    {
        $response = $this->get(route('landing.v2'));

        $response->assertOk();
        $response->assertSee('landingV2(', false);
        $response->assertSeeInOrder([
            'images/v2/app-dashboard.webp',
            'Numbers drift in your head',
            'id="features"',
            'aria-label="Number of hens"',
            'id="pricing"',
        ], false);
        $response->assertSee(route('register'), false);
        $response->assertSee(route('login'), false);
        $response->assertSee(route('costs'), false);
    }

    public function test_the_film_is_in_the_visitors_language(): void
    {
        $this->get(route('landing.v2'))
            ->assertOk()
            ->assertSeeInOrder(['images/v2/app-dashboard.webp', 'ChickenCare in one minute', 'videos/film-en-square.mp4', 'videos/film-en.mp4', 'Numbers drift in your head'], false)
            ->assertDontSee('videos/film-sr', false);

        $this->withSession(['locale' => 'sr'])
            ->get(route('landing.v2'))
            ->assertOk()
            ->assertSeeInOrder(['ChickenCare za jedan minut', 'videos/film-sr-square.mp4', 'videos/film-sr.mp4'], false)
            ->assertDontSee('videos/film-en', false);

        foreach (['en', 'sr'] as $locale) {
            foreach (['', '-square'] as $shape) {
                $this->assertFileExists(public_path("videos/film-{$locale}{$shape}.mp4"));
                $this->assertFileExists(public_path("videos/film-{$locale}{$shape}.webp"));
            }
        }
    }

    public function test_the_whole_homepage_is_in_serbian(): void
    {
        $response = $this->withSession(['locale' => 'sr'])->get(route('landing.v2'));

        $response->assertOk()
            ->assertSee('<html lang="sr">', false)
            ->assertSeeInOrder(['Saznajte koliko vas kokoške', 'Brojke blede u glavi', 'Vaš jedini posao', 'Kuda odlazi novac', 'Za porodičnu trpezu', 'Henrijeta', 'Koliko košta vaše jaje?', 'Tri veličine jaja', 'Dosta nagađanja.', 'Privatnost'])
            ->assertSee('Vaše kokoške su jeftinije od prodavnice.')
            ->assertDontSee('landing.', false);

        foreach (Arr::flatten(Arr::except(__('landing', locale: 'en'), ['js'])) as $english) {
            if (strlen($english) > 12) {
                $response->assertDontSee($english);
            }
        }
    }

    public function test_both_languages_have_the_same_homepage_texts(): void
    {
        $keys = fn (string $locale): array => array_keys(Arr::dot(Arr::except(__('landing', locale: $locale), ['js.hens', 'js.hens_get', 'js.eggs_today'])));

        $this->assertSame($keys('en'), $keys('sr'));
    }

    public function test_the_language_link_switches_the_homepage_and_is_remembered(): void
    {
        $address = route('landing.v2');
        $cookie = config('app.locale_cookie');

        $this->get($address)->assertSee('href="'.$address.'?lang=sr" lang="sr"', false)->assertSee('images/flags/sr.svg')->assertCookieMissing($cookie);

        $this->get($address.'?lang=sr')
            ->assertOk()
            ->assertCookie($cookie, 'sr')
            ->assertSee('Saznajte koliko vas kokoške')
            ->assertSee('href="'.$address.'?lang=en" lang="en"', false)
            ->assertSee('images/flags/en.svg');

        // Still Serbian on the way to an account
        $this->get(route('register'))->assertSee('<html lang="sr">', false);

        $this->get($address.'?lang=en')->assertCookie($cookie, 'en')->assertSee('Know what your chickens');
    }

    public function test_a_signed_in_visitors_choice_holds_on_the_public_pages_only(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user)->withCookie(config('app.locale_cookie'), 'sr');

        foreach (['landing', 'landing.v2', 'costs', 'privacy'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('<html lang="sr">', false);
        }

        $this->get(route('app.dashboard'))->assertOk()->assertSee('<html lang="en"', false);
    }

    public function test_the_costs_page_has_the_language_switch_and_is_in_serbian(): void
    {
        $address = route('costs');
        $this->withCookie('chickencare_ui', 'v2');

        $this->get($address)->assertOk()->assertSee('href="'.$address.'?lang=sr" lang="sr"', false);

        $this->get($address.'?lang=sr')
            ->assertOk()
            ->assertSee('href="'.$address.'?lang=en" lang="en"', false)
            ->assertSee('Kalkulator za kokoške: da li se isplati držati ih?')
            ->assertSee('koliko vas jato zaista košta')
            ->assertSee('ChickenCare računa umesto vas.');
    }

    public function test_the_public_pages_have_a_theme_switch(): void
    {
        $this->withCookie('chickencare_ui', 'v2');

        foreach (['landing.v2' => 'lv2-nav__theme', 'costs' => 'pv2-nav__theme', 'privacy' => 'pv2-nav__theme'] as $page => $class) {
            $this->get(route($page))->assertOk()->assertSee('class="'.$class.'"', false)->assertSee('Dark theme');
        }
    }

    public function test_an_unknown_language_is_ignored(): void
    {
        foreach (['?lang=de', '?lang[]=sr'] as $query) {
            $this->get(route('landing.v2').$query)
                ->assertOk()
                ->assertCookieMissing(config('app.locale_cookie'))
                ->assertSee('<html lang="en">', false);
        }
    }

    public function test_authenticated_users_see_the_dashboard_link_instead_of_login(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('landing.v2'));

        $response->assertOk();
        $response->assertSee(route('app.dashboard'), false);
        $response->assertDontSee('>Log in<', false);
    }

    public function test_fixed_address_is_hidden_from_search_engines_and_v1_is_unchanged(): void
    {
        $this->get(route('landing.v2'))->assertHeader('X-Robots-Tag', 'noindex');

        $this->get(route('landing'))
            ->assertOk()
            ->assertViewIs('welcome')
            ->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_homepage_is_the_new_one_when_v2_is_on(): void
    {
        config(['app.ui_version' => 'v2']);

        $this->get(route('landing'))
            ->assertOk()
            ->assertViewIs('landing.v2')
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertSee('href="'.route('landing').'" class="lv2-brand"', false);

        $this->withCookie('chickencare_ui', 'v1')->get(route('landing'))
            ->assertOk()
            ->assertViewIs('welcome');
    }
}
