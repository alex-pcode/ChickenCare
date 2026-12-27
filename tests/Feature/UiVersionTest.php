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

    /**
     * phpunit.xml keeps v1 on for the tests of the old pages. These run as the app ships.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.ui_version' => 'v2']);
    }

    public function test_v2_is_the_shipped_default(): void
    {
        $this->assertStringContainsString("env('APP_UI_VERSION', 'v2')", file_get_contents(config_path('app.php')));
        $this->assertStringContainsString('APP_UI_VERSION=v2', file_get_contents(base_path('.env.example')));
    }

    public function test_v2_shows_without_a_personal_choice(): void
    {
        $this->get('/login')->assertOk()->assertCookieMissing('chickencare_ui');

        $this->assertUiVersion('v2');
    }

    public function test_v2_shows_when_the_setting_is_not_a_known_version(): void
    {
        config(['app.ui_version' => 'v3']);

        $this->get('/login')->assertOk();

        $this->assertUiVersion('v2');
    }

    public function test_v1_cannot_be_opened_where_it_is_not_available(): void
    {
        config(['app.ui_v1_available' => false]);

        $this->get('/login?ui=v1')->assertOk()->assertCookieMissing('chickencare_ui');
        $this->assertUiVersion('v2');

        $this->withCookie('chickencare_ui', 'v1')->get('/login')->assertOk();
        $this->assertUiVersion('v2');

        config(['app.ui_version' => 'v1']);
        $this->get('/login')->assertOk();
        $this->assertUiVersion('v2');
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
        config(['app.ui_version' => 'v1']);

        $this->get('/login')->assertOk();
        $this->assertUiVersion('v1');

        $this->withCookie('chickencare_ui', 'v2')->get('/login')->assertOk();
        $this->assertUiVersion('v2');
    }

    public function test_signing_in_opens_the_v2_dashboard(): void
    {
        $user = User::factory()->create();

        $this->withCookie('chickencare_ui', 'v2')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('app.dashboard', absolute: false));

        $this->withCookie('chickencare_ui', 'v2')->get(route('app.dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.v2.index')
            ->assertViewHas('playWelcomeAnimation', true);
    }

    public function test_importing_past_eggs_opens_the_v2_eggs_page(): void
    {
        $this->actingAs(User::factory()->create())->withCookie('chickencare_ui', 'v2');

        $this->post(route('app.eggs.backfill'), [
            'start_date' => now()->subDays(3)->toDateString(),
            'end_date' => now()->toDateString(),
            'average' => 10,
        ], ['HX-Request' => 'true'])->assertHeader('HX-Redirect', route('app.eggs.index'));

        $this->flushHeaders()->get(route('app.eggs.index'))
            ->assertOk()
            ->assertViewIs('eggs.v2.index');
    }

    public function test_premium_warning_still_shows_on_the_v2_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->withCookie('chickencare_ui', 'v2')
            ->followingRedirects()
            ->get(route('app.expenses.index'))
            ->assertOk()
            ->assertViewIs('dashboard.v2.index')
            ->assertSee(__('premium.redirect_warning'));
    }

    public function test_old_dashboard_and_eggs_stay_when_v2_is_off(): void
    {
        $this->actingAs(User::factory()->create())->withCookie('chickencare_ui', 'v1');

        $this->get(route('app.dashboard'))->assertOk()->assertViewIs('dashboard.index');
        $this->get(route('app.eggs.index'))->assertOk()->assertViewIs('eggs.index');
    }

    #[DataProvider('unknownVersions')]
    public function test_unknown_versions_are_ignored(string $query): void
    {
        $this->get('/login?'.$query)->assertOk()->assertCookieMissing('chickencare_ui');

        $this->assertUiVersion('v2');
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
