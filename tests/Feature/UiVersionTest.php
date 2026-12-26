<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UiVersionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_v1_is_the_default(): void
    {
        $this->get('/login')->assertOk()->assertCookieMissing('chickencare_ui');

        $this->assertUiVersion('v1');
    }

    public function test_query_turns_v2_on_and_remembers_it(): void
    {
        $this->get('/login?ui=v2')
            ->assertOk()
            ->assertCookie('chickencare_ui', 'v2')
            ->assertHeader('Clear-Site-Data', '"cache"');

        $this->assertUiVersion('v2');
    }

    public function test_cookie_keeps_v2_on_without_clearing_caches_again(): void
    {
        $this->withCookie('chickencare_ui', 'v2')->get('/login')
            ->assertOk()
            ->assertHeaderMissing('Clear-Site-Data');

        $this->assertUiVersion('v2');
    }

    public function test_cookie_applies_to_htmx_updates(): void
    {
        $this->actingAs(User::factory()->premium()->create())
            ->withCookie('chickencare_ui', 'v2')
            ->get(route('app.expenses.index'), ['HX-Request' => 'true'])
            ->assertOk();

        $this->assertUiVersion('v2');
    }

    public function test_query_turns_v2_off_again(): void
    {
        $this->withCookie('chickencare_ui', 'v2')->get('/login?ui=v1')
            ->assertOk()
            ->assertCookie('chickencare_ui', 'v1');

        $this->assertUiVersion('v1');
    }

    public function test_choice_survives_the_redirect_to_login(): void
    {
        $this->get('/app?ui=v2')
            ->assertRedirect('/login')
            ->assertCookie('chickencare_ui', 'v2');
    }

    public function test_default_can_be_switched_and_a_personal_choice_still_wins(): void
    {
        config(['app.ui_version' => 'v2']);

        $this->get('/login')->assertOk();
        $this->assertUiVersion('v2');

        $this->withCookie('chickencare_ui', 'v1')->get('/login')->assertOk();
        $this->assertUiVersion('v1');
    }

    #[DataProvider('unknownVersions')]
    public function test_unknown_versions_are_ignored(string $query): void
    {
        $this->get('/login?'.$query)->assertOk()->assertCookieMissing('chickencare_ui');

        $this->assertUiVersion('v1');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unknownVersions(): array
    {
        return [
            'other name' => ['ui=v3'],
            'path' => ['ui=../v2'],
            'array' => ['ui[]=v2'],
        ];
    }

    private function assertUiVersion(string $version): void
    {
        $paths = View::getFinder()->getPaths();

        $this->assertSame($version, View::shared('uiVersion'));
        $this->assertSame($version === 'v2', in_array(resource_path('views/v2'), $paths, true));
        $this->assertSame(resource_path($version === 'v2' ? 'views/v2' : 'views'), $paths[0]);
    }
}
