<?php

namespace Tests\Feature;

use App\Http\Middleware\SetDynamicResponseCacheHeaders;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

/**
 * Characterizes SetDynamicResponseCacheHeaders: what it does today, not what it should do.
 */
class BoostedNavigationCacheTest extends TestCase
{
    use RefreshDatabase;

    private const BOOSTED = ['HX-Request' => 'true', 'HX-Boosted' => 'true'];

    /** Symfony sorts the directives, so these are the exact header values. */
    private const BRIEF = 'max-age=5, private';

    private const NO_STORE = 'no-store, private';

    public function test_boosted_get_navigation_is_briefly_cacheable(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/app', self::BOOSTED);

        $response->assertOk();
        $this->assertSame(self::BRIEF, $response->headers->get('Cache-Control'));
        $this->assertContains('HX-Request', $response->baseResponse->getVary());
    }

    public function test_direct_navigation_stays_no_store(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/app');

        $response->assertOk();
        $this->assertSame(self::NO_STORE, $response->headers->get('Cache-Control'));
        $this->assertNotContains('HX-Request', $response->baseResponse->getVary());
    }

    public function test_non_boosted_htmx_partial_stays_no_store(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/app', [
            'HX-Request' => 'true',
        ]);

        $response->assertOk();
        $this->assertSame(self::NO_STORE, $response->headers->get('Cache-Control'));
        $this->assertNotContains('HX-Request', $response->baseResponse->getVary());
    }

    public function test_history_restore_request_stays_no_store(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/app', [
            'HX-Request' => 'true',
            'HX-History-Restore-Request' => 'true',
        ]);

        $response->assertOk();
        $this->assertSame(self::NO_STORE, $response->headers->get('Cache-Control'));
    }

    public function test_boosted_post_stays_no_store(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('app.eggs.store'), [
            'date' => now()->toDateString(),
            'count' => 3,
        ], self::BOOSTED);

        $response->assertSuccessful();
        $this->assertDatabaseHas('egg_entries', ['user_id' => $user->id, 'count' => 3]);
        $this->assertSame(self::NO_STORE, $response->headers->get('Cache-Control'));
        $this->assertNotContains('HX-Request', $response->baseResponse->getVary());
    }

    /**
     * Only the method and HX-Boosted are looked at, not the status.
     */
    public function test_boosted_redirect_to_login_is_briefly_cacheable_too(): void
    {
        $response = $this->get('/app', self::BOOSTED);

        $response->assertRedirect(route('login'));
        $this->assertSame(self::BRIEF, $response->headers->get('Cache-Control'));
    }

    /**
     * @return array<string, array{string, array<string, string>}>
     */
    public static function requestKinds(): array
    {
        return [
            'boosted get' => ['GET', self::BOOSTED],
            'direct get' => ['GET', []],
            'boosted post' => ['POST', self::BOOSTED],
        ];
    }

    /**
     * @param  array<string, string>  $headers
     */
    #[DataProvider('requestKinds')]
    public function test_validators_from_upstream_are_removed(string $method, array $headers): void
    {
        $response = $this->handle($method, $headers, new Response('page', 200, [
            'ETag' => '"abc"',
            'Last-Modified' => 'Sat, 26 Dec 2026 10:00:00 GMT',
        ]));

        $this->assertFalse($response->headers->has('ETag'));
        $this->assertFalse($response->headers->has('Last-Modified'));
    }

    public function test_boosted_get_appends_to_an_existing_vary(): void
    {
        $response = $this->handle('GET', self::BOOSTED, new Response('page', 200, ['Vary' => 'Accept-Encoding']));

        $this->assertSame(['Accept-Encoding', 'HX-Request'], $response->getVary());
    }

    public function test_no_store_responses_keep_their_vary_as_it_was(): void
    {
        $response = $this->handle('GET', [], new Response('page', 200, ['Vary' => 'Accept-Encoding']));

        $this->assertSame(['Accept-Encoding'], $response->getVary());
    }

    public function test_an_upstream_cache_control_is_replaced(): void
    {
        $response = $this->handle('GET', [], new Response('page', 200, ['Cache-Control' => 'public, max-age=600']));

        $this->assertSame(self::NO_STORE, $response->headers->get('Cache-Control'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function skippedResponses(): array
    {
        return [
            'binary file' => ['binary'],
            'streamed' => ['streamed'],
        ];
    }

    #[DataProvider('skippedResponses')]
    public function test_file_and_streamed_responses_are_left_untouched(string $type): void
    {
        $original = $type === 'binary'
            ? new BinaryFileResponse(public_path('favicon.ico'))
            : new StreamedResponse(fn () => null);
        $original->headers->set('Cache-Control', 'public, max-age=600');
        $original->headers->set('ETag', '"abc"');
        $original->headers->set('Last-Modified', 'Sat, 26 Dec 2026 10:00:00 GMT');
        $before = $original->headers->all();

        $response = $this->handle('GET', self::BOOSTED, $original);

        $this->assertSame($original, $response);
        $this->assertSame($before, $response->headers->all());
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function handle(string $method, array $headers, Response $response): Response
    {
        $request = Request::create('/app', $method);
        $request->headers->add($headers);

        return (new SetDynamicResponseCacheHeaders)->handle($request, fn () => $response);
    }
}
