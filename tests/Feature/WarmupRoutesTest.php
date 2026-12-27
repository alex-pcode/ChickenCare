<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Characterizes app:warmup-routes. Every outgoing request is faked: nothing is warmed for real.
 */
class WarmupRoutesTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const PATHS = [
        '/app',
        '/app/eggs',
        '/app/account',
        '/app/crm',
        '/app/crm/reports',
        '/app/flock',
        '/app/batches',
        '/app/expenses',
        '/app/feed',
        '/app/savings',
        '/app/viability',
    ];

    private const HEADERS = ['HX-Request' => 'true', 'HX-Boosted' => 'true'];

    public function test_command_sends_a_boosted_get_to_each_of_the_eleven_paths(): void
    {
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response('ok')]);

        $this->artisan('app:warmup-routes', ['--base' => 'http://warmup.test/'])->assertSuccessful();

        $sent = Http::recorded()->map(fn (array $pair): Request => $pair[0]);

        $this->assertSame(
            array_map(fn (string $path): string => 'http://warmup.test'.$path, self::PATHS),
            $sent->map(fn (Request $request): string => $request->url())->all(),
        );

        foreach ($sent as $request) {
            $this->assertSame('GET', $request->method());
            $this->assertTrue($request->hasHeader('HX-Request', 'true'));
            $this->assertTrue($request->hasHeader('HX-Boosted', 'true'));
            $this->assertFalse($request->hasHeader('Cookie'));
        }
    }

    public function test_command_uses_the_app_url_when_no_base_is_given(): void
    {
        config(['app.url' => 'https://farm.test']);
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response('ok')]);

        $this->artisan('app:warmup-routes')->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://farm.test/app');
    }

    public function test_command_fails_without_an_exception_when_the_site_is_unreachable(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->artisan('app:warmup-routes', ['--base' => 'http://down.test'])
            ->expectsOutputToContain('Could not reach http://down.test')
            ->assertFailed();
    }

    public function test_command_is_not_scheduled(): void
    {
        $this->artisan('schedule:list')->doesntExpectOutputToContain('app:warmup-routes');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function warmedPaths(): array
    {
        $cases = [];

        foreach (['v1', 'v2'] as $version) {
            foreach (self::PATHS as $path) {
                $cases["{$path} {$version}"] = [$path, $version];
            }
        }

        return $cases;
    }

    #[DataProvider('warmedPaths')]
    public function test_warmed_path_is_a_full_page_for_a_premium_user(string $path, string $version): void
    {
        $response = $this->actingAs(User::factory()->premium()->create())
            ->withCookie('chickencare_ui', $version)
            ->get($path, self::HEADERS);

        $response->assertOk();
        $response->assertSee('<html', false);
    }

    /**
     * The command signs in as nobody, so this is the answer it really gets.
     */
    #[DataProvider('warmedPaths')]
    public function test_warmed_path_sends_a_guest_to_login(string $path, string $version): void
    {
        $this->withCookie('chickencare_ui', $version)
            ->get($path, self::HEADERS)
            ->assertRedirect(route('login'));
    }
}
