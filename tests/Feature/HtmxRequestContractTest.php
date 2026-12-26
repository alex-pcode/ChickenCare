<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HtmxRequestContractTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_request_macros_agree_with_the_trait(): void
    {
        $request = new Request;

        $this->assertFalse($request->htmxTargetIs('foo'));
        $this->assertFalse($request->isHistoryRestore());

        $request->headers->set('HX-Target', 'div#foo');
        $request->headers->set('HX-History-Restore-Request', 'true');

        $this->assertTrue($request->htmxTargetIs('foo'));
        $this->assertFalse($request->htmxTargetIs('fo'));
        $this->assertTrue($request->isHistoryRestore());
    }

    /**
     * Every address that answers htmx with a fragment, in both interface versions.
     *
     * @return array<string, array{string, string, array<string, mixed>, string, string, 5?: array<string, string>}>
     */
    public static function fragmentEndpoints(): array
    {
        $endpoints = [
            'account' => ['app.account.index', [], 'account.partials.tab-profile', 'account.index'],
            'customers' => ['app.customers.index', [], 'customers.partials.table', 'customers.index'],
            'expenses' => ['app.expenses.index', ['sort' => 'amount'], 'expenses.partials.records-table', 'expenses.index'],
            'feed' => ['app.feed.index', [], 'feed.partials.records-table', 'feed.index'],
            'batches' => ['app.batches.index', [], 'batches.partials.batches-table', 'batches.index'],
            'sales reports' => ['app.sales.reports', [], 'sales.partials.report-results', 'sales.reports'],
            'savings' => ['app.savings.index', [], 'savings.partials.financial-summary', 'savings.index'],
            'sales' => ['app.sales.index', ['page' => 1], 'sales.partials.table', 'sales.index'],
            'viability' => ['app.viability.index', ['birds' => 10], 'viability.partials.results', 'viability.index'],
        ];

        $cases = [];

        foreach (['v1', 'v2'] as $version) {
            foreach ($endpoints as $name => $endpoint) {
                $cases["{$name} {$version}"] = [$version, ...$endpoint];
            }
        }

        // v2 hands /app/eggs to its own controller, which picks the fragment by target.
        $cases['eggs v1'] = ['v1', 'app.eggs.index', ['page' => 1], 'eggs.partials.table', 'eggs.index'];

        foreach (['htmx 2' => 'eggs-v2', 'htmx 4' => 'div#eggs-v2'] as $format => $target) {
            $cases["eggs v2 {$format}"] = ['v2', 'app.eggs.index', [], 'eggs.v2.board', 'eggs.v2.index', ['HX-Target' => $target]];
        }

        return $cases;
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, string>  $extraHeaders
     */
    #[DataProvider('fragmentEndpoints')]
    public function test_back_gets_the_full_page_and_other_htmx_requests_the_fragment(
        string $version,
        string $route,
        array $query,
        string $fragment,
        string $page,
        array $extraHeaders = [],
    ): void {
        config(['app.ui_version' => $version]);
        $this->actingAs(User::factory()->premium()->create());
        $headers = ['HX-Request' => 'true', ...$extraHeaders];
        $url = route($route, $query);

        $this->get($url, $headers)
            ->assertOk()
            ->assertViewIs($fragment)
            ->assertDontSee('<html', false);

        $this->get($url, [...$headers, 'HX-History-Restore-Request' => 'true'])
            ->assertOk()
            ->assertViewIs($page)
            ->assertSee('<html', false);
    }
}
