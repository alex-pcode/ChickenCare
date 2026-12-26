<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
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

    public function test_authenticated_users_see_the_dashboard_link_instead_of_login(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('landing.v2'));

        $response->assertOk();
        $response->assertSee(route('app.dashboard'), false);
        $response->assertDontSee('>Log in<', false);
    }

    public function test_preview_is_hidden_from_search_engines_and_v1_is_unchanged(): void
    {
        $this->get(route('landing.v2'))->assertHeader('X-Robots-Tag', 'noindex');

        $this->get(route('landing'))
            ->assertOk()
            ->assertViewIs('welcome')
            ->assertHeaderMissing('X-Robots-Tag');
    }
}
