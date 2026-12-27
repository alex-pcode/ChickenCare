<?php

namespace Tests\Feature;

use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UiV2ShellTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_v2_off_leaves_the_old_shell(): void
    {
        $response = $this->page(User::factory()->premium()->create(), 'v1')
            ->assertSee('<div class="app-layout">', false)
            ->assertSee('<div id="modal-container" aria-live="polite"></div>', false)
            ->assertSee('<meta name="theme-color" content="#4a7c59">', false)
            ->assertDontSee('ui-v2', false)
            ->assertDontSee('data-ui=', false);

        $this->assertContains(route('app.dashboard'), $this->hrefs($response, 'sidebar__link'));
        $this->assertContains(route('app.eggs.index'), $this->hrefs($response, 'mobile-dock__item'));
        $this->assertNotContains(route('app.dashboard.v2'), $this->hrefs($response, 'sidebar__link'));
    }

    public function test_v2_preloads_real_pages(): void
    {
        $response = $this->page(User::factory()->premium()->create(), 'v2');

        preg_match("/data-warm-routes='([^']*)'/", (string) $response->getContent(), $match);

        $this->assertSame([
            route('app.dashboard.v2'),
            route('app.eggs.v2'),
            route('app.account.index'),
            route('app.crm.index'),
            route('app.crm.reports'),
            route('app.expenses.index'),
            route('app.flock.index'),
            route('app.batches.index'),
            route('app.feed.index'),
            route('app.savings.index'),
            route('app.viability.index'),
        ], json_decode($match[1] ?? '', true));
    }

    public function test_v2_marks_everything_the_new_styles_apply_to(): void
    {
        $this->page(User::factory()->premium()->create(), 'v2')
            ->assertSee('<div class="app-layout ui-v2" data-ui="v2">', false)
            ->assertSee('<div id="modal-container" class="ui-v2" aria-live="polite"></div>', false)
            ->assertSee('<div class="ui-v2 ui-v2-portal">', false)
            ->assertSee('<div class="fp-skeleton ui-v2" id="fp-skeleton"', false)
            ->assertSee('<div class="mobile-dock-sheet ui-v2" x-data="{ moreOpen: false }"', false)
            ->assertSee('<meta name="theme-color" content="#4F46E5">', false)
            ->assertSee('@keyframes shimmer', false)
            ->assertSee('.ui-v2 .fp-skeleton__sidebar', false)
            ->assertSee('class="confirm-dialog ui-v2"', false)
            ->assertSee('id="skeleton-template-page-shell"', false)
            ->assertSee('<meta name="csrf-token"', false)
            ->assertSee('hx-boost:inherited="true"', false);
    }

    #[DataProvider('tiers')]
    public function test_menu_is_the_same_in_both_versions(bool $premium): void
    {
        $factory = User::factory();
        $user = ($premium ? $factory->premium() : $factory)->create();

        $old = $this->page($user, 'v1');
        $new = $this->page($user, 'v2');

        foreach (['sidebar__link', 'sidebar__section-label', 'mobile-dock__item', 'mobile-dock-sheet__item'] as $class) {
            $this->assertSame($this->texts($old, $class), $this->texts($new, $class), $class);
        }

        $this->assertCount($premium ? 10 : 3, $this->texts($new, 'sidebar__link'));
    }

    public function test_every_menu_link_has_its_picture(): void
    {
        $response = $this->page(User::factory()->premium()->create(), 'v2');

        foreach (['dashboard', 'eggs', 'account', 'flock', 'batches', 'crm', 'expenses', 'feed', 'savings', 'viability'] as $icon) {
            $path = 'images/v2/nav-'.$icon.'.webp';

            // Once in the sidebar, once in the dock or its sheet
            $this->assertSame(2, substr_count((string) $response->getContent(), $path), $path);
            $this->assertFileExists(public_path($path));
        }
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function tiers(): array
    {
        return ['free' => [false], 'premium' => [true]];
    }

    public function test_only_dashboard_and_eggs_links_change(): void
    {
        $user = User::factory()->premium()->create();
        $old = $this->page($user, 'v1');
        $new = $this->page($user, 'v2');

        $swaps = [
            route('app.dashboard') => route('app.dashboard.v2'),
            route('app.eggs.index') => route('app.eggs.v2'),
        ];

        foreach (['sidebar__link', 'mobile-dock__item', 'mobile-dock-sheet__item'] as $class) {
            $this->assertSame(
                array_map(fn (string $href): string => $swaps[$href] ?? $href, $this->hrefs($old, $class)),
                $this->hrefs($new, $class),
                $class,
            );
        }

        preg_match("/data-warm-routes='([^']+)'/", $new->getContent(), $matches);
        $warm = json_decode(html_entity_decode($matches[1], ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR);

        $this->assertContains(route('app.dashboard.v2'), $warm);
        $this->assertContains(route('app.eggs.v2'), $warm);
        $this->assertNotContains(route('app.eggs.index'), $warm);
    }

    #[DataProvider('dashboardAndEggsRoutes')]
    public function test_menu_link_stays_active_on_old_and_new_urls(string $route, string $link): void
    {
        $response = $this->page(User::factory()->create(), 'v2', $route);

        $this->assertSame([route($link)], $this->hrefs($response, 'sidebar__link--active'));
        $this->assertSame([route($link)], $this->hrefs($response, 'mobile-dock__item--active'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function dashboardAndEggsRoutes(): array
    {
        return [
            'old dashboard' => ['app.dashboard', 'app.dashboard.v2'],
            'new dashboard' => ['app.dashboard.v2', 'app.dashboard.v2'],
            'old eggs' => ['app.eggs.index', 'app.eggs.v2'],
            'new eggs' => ['app.eggs.v2', 'app.eggs.v2'],
        ];
    }

    public function test_serbian_menu_is_the_same_in_both_versions(): void
    {
        $user = User::factory()->premium()->create(['locale' => 'sr']);
        $new = $this->page($user, 'v2')->assertSee('<html lang="sr">', false);

        $this->assertSame($this->texts($this->page($user, 'v1'), 'sidebar__link'), $this->texts($new, 'sidebar__link'));
        $this->assertStringContainsString('Kontrolna tabla', $this->texts($new, 'sidebar__link')[0]);
    }

    private function page(User $user, string $version, string $route = 'app.account.index'): TestResponse
    {
        return $this->actingAs($user)
            ->withCookie('chickencare_ui', $version)
            ->get(route($route))
            ->assertOk();
    }

    /**
     * The words only: v1 has emoji where v2 has pictures.
     *
     * @return array<int, string>
     */
    private function texts(TestResponse $response, string $class): array
    {
        return array_map(
            fn (\DOMElement $node): string => trim(preg_replace('/[^\p{L}\p{N}\p{P}]+/u', ' ', $node->textContent)),
            $this->elements($response, $class),
        );
    }

    /**
     * @return array<int, string>
     */
    private function hrefs(TestResponse $response, string $class): array
    {
        return array_values(array_filter(array_map(
            fn (\DOMElement $node): string => $node->getAttribute('href'),
            $this->elements($response, $class),
        )));
    }

    /**
     * Elements carrying the class, including those inside <template> teleports.
     *
     * @return array<int, \DOMElement>
     */
    private function elements(TestResponse $response, string $class): array
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8">'.$response->getContent());

        return iterator_to_array((new DOMXPath($document))->query(
            "//*[contains(concat(' ', normalize-space(@class), ' '), ' {$class} ')]",
        ), false);
    }
}
