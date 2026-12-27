<?php

namespace Tests\Feature;

use App\Models\EggEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * What a failed htmx request answers, and that every form has a place for the messages of a
 * rejected save. The policy itself is in resources/js/app.js and htmx-adapter.js: errors stay out
 * of the page, except a 422 whose form names an error area with hx-status:422.
 */
class HtmxErrorPolicyTest extends TestCase
{
    use RefreshDatabase;

    private const HTMX = ['HX-Request' => 'true'];

    /** Saves without fields of their own, where a rejection has nothing to explain and becomes a toast */
    private const WITHOUT_FIELDS = [
        'account/partials/tab-profile.blade.php' => 1, // password reset link
        'feed/partials/entry-row.blade.php' => 1, // mark as used up
        'sales/partials/entry-row.blade.php' => 1, // paid or not
        'savings/partials/preferences.blade.php' => 1, // included by nothing
    ];

    public function test_every_v1_form_that_saves_shows_its_messages_somewhere(): void
    {
        $without = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            $path = str_replace('\\', '/', $file->getRelativePathname());

            // v2 pages list the messages themselves, see UiV2*Test
            if (str_contains($path, 'v2/')) {
                continue;
            }

            foreach ($this->savingTags($file->getContents()) as $tag) {
                if (! str_contains($tag, 'hx-status:422=') && ! str_contains($tag, 'extractErrors(')) {
                    $without[$path] = ($without[$path] ?? 0) + 1;
                }
            }
        }

        ksort($without);

        $this->assertSame(self::WITHOUT_FIELDS, $without);
    }

    /** hx-on runs as plain JavaScript: "errors = ..." there makes a global, which no Alpine banner sees */
    public function test_no_hx_on_handler_sets_alpine_state(): void
    {
        $offenders = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            preg_match_all('/\shx-on:[\w:-]+="([^"]*)"/', $file->getContents(), $handlers);

            foreach ($handlers[1] as $handler) {
                if (preg_match('/(?<![\w.$])(?<!let )(?<!const )(?<!var )[a-zA-Z_]\w*\s*=(?![=>])/', $handler)) {
                    $offenders[] = $file->getRelativePathname().': '.$handler;
                }
            }
        }

        $this->assertSame([], $offenders, 'Use x-on:htmx:... with $event instead.');
    }

    public function test_every_error_area_a_form_names_exists(): void
    {
        $source = collect(File::allFiles(resource_path('views')))->map->getContents()->implode("\n");
        preg_match_all('/hx-status:422="target:#([\w-]+) swap:innerHTML"/', $source, $areas);

        $this->assertSame(substr_count($source, 'hx-status:422="'), count($areas[1]));

        foreach (array_unique($areas[1]) as $id) {
            $this->assertStringContainsString('id="'.$id.'"', $source);
        }
    }

    public function test_a_rejected_save_answers_with_announced_messages(): void
    {
        $this->actingAs(User::factory()->premium()->create())
            ->withHeaders(self::HTMX)
            ->post(route('app.customers.store'), ['name' => ''])
            ->assertUnprocessable()
            ->assertSee('<div class="form-errors" role="alert" aria-live="assertive">', false)
            ->assertSee('<p class="form-error">', false);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function errorStatuses(): array
    {
        return ['forbidden' => [403], 'server error' => [500]];
    }

    /** The client only leaves an answer out of the page, or goes to the login page, by its status */
    #[DataProvider('errorStatuses')]
    public function test_other_errors_keep_their_status(int $status): void
    {
        Route::middleware('web')->get('/_test/fails', fn () => abort($status));

        $this->withHeaders(self::HTMX)->get('/_test/fails')->assertStatus($status);
    }

    public function test_an_expired_session_answers_419(): void
    {
        Route::middleware('web')->get('/_test/expired', fn () => throw new TokenMismatchException);

        $this->withHeaders(self::HTMX)->get('/_test/expired')->assertStatus(419);
    }

    public function test_someone_elses_record_answers_403(): void
    {
        $entry = EggEntry::factory()->create();

        $this->actingAs(User::factory()->premium()->create())
            ->withHeaders(self::HTMX)
            ->delete(route('app.eggs.destroy', $entry))
            ->assertForbidden();
    }

    /**
     * Opening tags, component tags included, that send a POST, PUT or PATCH.
     *
     * @return list<string>
     */
    private function savingTags(string $source): array
    {
        $source = preg_replace('/\{\{--.*?--\}\}/s', '', $source);
        preg_match_all('/<[a-z][\w.:-]*(?:\s(?:"[^"]*"|\'[^\']*\'|[^>"\'])*)?>/s', $source, $tags);

        return array_values(array_filter($tags[0], fn (string $tag): bool => preg_match('/\shx-(post|put|patch)="/', $tag) === 1));
    }
}
