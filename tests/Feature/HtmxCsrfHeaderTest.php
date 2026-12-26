<?php

namespace Tests\Feature;

use App\Models\BatchEvent;
use App\Models\Customer;
use App\Models\DeathRecord;
use App\Models\FlockBatch;
use App\Models\FlockEvent;
use App\Models\FlockProfile;
use App\Models\Sale;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A delete button outside a form has no _token field, so the X-CSRF-TOKEN header set by
 * resources/js/htmx-csrf.js is all it sends. Laravel skips the check in tests, so these turn it on.
 *
 * No Sec-Fetch-Site header is sent: with "same-origin" Laravel accepts a request without a token.
 */
class HtmxCsrfHeaderTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'token-from-the-meta-tag';

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(PreventRequestForgery::class, fn (Application $app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
    }

    /**
     * @return array<string, array{Closure(User): array{0: string, 1: Closure(): bool}}> the URL to delete, and whether it was deleted
     */
    public static function bareDeleteButtons(): array
    {
        return [
            'batch event' => [function (User $user): array {
                $batch = FlockBatch::factory()->for($user)->create();
                $event = BatchEvent::factory()->for($user)->create(['batch_id' => $batch->id]);

                return [route('app.batches.events.destroy', [$batch, $event]), fn (): bool => BatchEvent::find($event->id) === null];
            }],
            'death record' => [function (User $user): array {
                $batch = FlockBatch::factory()->for($user)->create();
                $death = DeathRecord::factory()->for($user)->create(['batch_id' => $batch->id]);

                return [route('app.batches.deaths.destroy', [$batch, $death]), fn (): bool => DeathRecord::find($death->id) === null];
            }],
            'customer' => [function (User $user): array {
                $customer = Customer::factory()->for($user)->create();

                return [route('app.customers.destroy', $customer), fn (): bool => ! (bool) Customer::find($customer->id)?->is_active];
            }],
            'sale' => [function (User $user): array {
                $sale = Sale::factory()->for($user)->create();

                return [route('app.sales.destroy', $sale), fn (): bool => Sale::find($sale->id) === null];
            }],
            'flock event' => [function (User $user): array {
                $profile = FlockProfile::factory()->for($user)->create();
                $event = FlockEvent::factory()->create(['flock_profile_id' => $profile->id]);

                return [route('app.flock.events.destroy', [$profile, $event]), fn (): bool => FlockEvent::find($event->id) === null];
            }],
        ];
    }

    #[DataProvider('bareDeleteButtons')]
    public function test_a_delete_with_the_token_only_in_the_header_succeeds(Closure $make): void
    {
        $user = User::factory()->premium()->create();
        [$url, $deleted] = $make($user);

        $this->actingAs($user)
            ->withSession(['_token' => self::TOKEN])
            ->delete($url, [], ['HX-Request' => 'true', 'X-CSRF-TOKEN' => self::TOKEN])
            ->assertSuccessful();

        $this->assertTrue($deleted());
    }

    #[DataProvider('bareDeleteButtons')]
    public function test_the_same_delete_without_a_token_is_rejected(Closure $make): void
    {
        $user = User::factory()->premium()->create();
        [$url, $deleted] = $make($user);

        $this->actingAs($user)
            ->withSession(['_token' => self::TOKEN])
            ->delete($url, [], ['HX-Request' => 'true'])
            ->assertStatus(419);

        $this->assertFalse($deleted());
    }

    public function test_every_layout_carries_the_token_the_script_reads(): void
    {
        foreach (['layouts/app', 'layouts/guest', 'v2/layouts/app', 'v2/layouts/guest'] as $layout) {
            $this->assertStringContainsString(
                '<meta name="csrf-token" content="{{ csrf_token() }}">',
                File::get(resource_path("views/{$layout}.blade.php")),
                $layout,
            );
        }
    }
}
