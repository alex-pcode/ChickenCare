<?php

namespace Tests\Feature;

use App\Models\BatchEvent;
use App\Models\Customer;
use App\Models\DeathRecord;
use App\Models\EggEntry;
use App\Models\Expense;
use App\Models\FeedInventory;
use App\Models\FlockBatch;
use App\Models\FlockEvent;
use App\Models\FlockProfile;
use App\Models\Sale;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * htmx 4 hands an attribute down to child elements only when it is written `name:inherited`, so
 * nothing here may rely on htmx 2 doing it on its own. An attribute belongs on the element that
 * makes the request.
 *
 * An element makes a request when it has an hx verb, hands itself to htmx.ajax(), or is a link or
 * form that hx-boost on <body> picks up.
 *
 * Two checks, because neither sees everything:
 *
 * - The Blade source: an inheritable attribute on an element that requests nothing. Sees every
 *   file and branch, but not what a component or an @include puts inside an element.
 * - The rendered pages, in both interfaces: the same, plus an element that has an attribute and
 *   contains requesting elements without it (how the hx-sync on the batch list was missed).
 *   Sees components and includes, but only the branches the test data reaches.
 *
 * Neither sees attributes set by JavaScript, or a tag or attribute name built from a variable.
 *
 * See docs/stories/htmx4-migration-epic.md.
 */
class HtmxInheritanceGuardTest extends TestCase
{
    use RefreshDatabase;

    private const INHERITABLE = [
        'hx-boost', 'hx-confirm', 'hx-disable', 'hx-disabled-elt', 'hx-encoding', 'hx-headers', 'hx-include',
        'hx-indicator', 'hx-push-url', 'hx-select', 'hx-swap', 'hx-sync', 'hx-target', 'hx-vals',
    ];

    /** htmx 2 adds the parent's keys to the child's own, so the child has to repeat the same value */
    private const MERGED = ['hx-headers', 'hx-vals'];

    private const VERBS = ['hx-get', 'hx-post', 'hx-put', 'hx-patch', 'hx-delete'];

    /**
     * The only inheritance left: written hx-boost:inherited on <body>, the one attribute the epic
     * (docs/stories/htmx4-migration-epic.md, decision 4) does not move onto each element.
     */
    private const ALLOWED = [
        'layouts/app.blade.php' => ['hx-boost:inherited'],
        'v2/layouts/app.blade.php' => ['hx-boost:inherited'],
    ];

    /** Views with htmx attributes that nothing includes, so only the source check covers them */
    private const NOT_RENDERED = [
        'batches/partials/death-row.blade.php',
        'batches/partials/event-row.blade.php',
        'components/modals/confirm-delete.blade.php',
        'crm/partials/tab-reports.blade.php',
        'savings/partials/preferences.blade.php',
        'v2/batches/partials/death-row.blade.php',
        'v2/batches/partials/event-row.blade.php',
    ];

    public function test_no_element_in_the_blade_source_relies_on_inheritance(): void
    {
        $violations = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            $path = str_replace('\\', '/', $file->getRelativePathname());

            foreach ($this->sourceViolations($file->getContents()) as [$line, $attribute]) {
                if (! in_array($attribute, self::ALLOWED[$path] ?? [], true)) {
                    $violations[] = "resources/views/{$path}:{$line} {$attribute}";
                }
            }
        }

        $this->assertSame([], $violations, 'Put the attribute on the element that makes the request. htmx 4 does not inherit it.');
    }

    public function test_the_allowlist_is_still_in_use(): void
    {
        foreach (self::ALLOWED as $path => $attributes) {
            $found = array_column($this->sourceViolations(File::get(resource_path("views/{$path}"))), 1);

            $this->assertSame($attributes, $found, $path);
        }
    }

    public function test_no_element_on_the_rendered_pages_relies_on_inheritance(): void
    {
        $rendered = [];
        View::composer('*', function ($view) use (&$rendered): void {
            $rendered[str_replace('\\', '/', $view->getPath())] = true;
        });

        $violations = [];

        foreach (['v1', 'v2'] as $version) {
            foreach ($this->pages($version) as $label => $html) {
                foreach ($this->renderedViolations($html) as $violation) {
                    $violations[$violation] ??= "[{$version} {$label}] {$violation}";
                }
            }
        }

        $this->assertSame([], array_values($violations), 'Put the attribute on the element that makes the request. htmx 4 does not inherit it.');

        $unrendered = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            $path = str_replace('\\', '/', $file->getRelativePathname());

            if ($this->usesHtmx($file->getContents()) && ! isset($rendered[str_replace('\\', '/', $file->getPathname())])) {
                $unrendered[] = $path;
            }
        }

        sort($unrendered);

        $this->assertSame(self::NOT_RENDERED, $unrendered, 'Add a page or partial to pages() that renders a new view with htmx attributes.');
    }

    public function test_the_source_check_catches_an_attribute_on_a_container(): void
    {
        $source = <<<'BLADE'
            {{-- <div hx-target="#commented-out"> --}}
            <div class="list"
                 @class(['is-open' => $count > 1])
                 data-x="a > b"
                 hx-target="#list"
                 :hx-headers='json_encode(["Accept" => "text/html"])'>
                <a href="#" hx-get="/one">One</a>
            </div>
            <x-v2.card :title="$title" hx-indicator="#spinner">
            <x-v2.table.th hx-swap="outerHTML">Not sortable</x-v2.table.th>
            <button type="button" hx-confirm="Sure?">No verb</button>
            @php($link = ['href' => '#', 'hx-target' => '#list']);
            <form hx-post="/save" hx-target:inherited="#list">
            BLADE;

        $this->assertSame([
            [2, 'hx-target'],
            [2, 'hx-headers'],
            [9, 'hx-indicator'],
            [10, 'hx-swap'],
            [11, 'hx-confirm'],
            [13, 'hx-target:inherited'],
            [12, 'hx-target'],
        ], $this->sourceViolations($source));
    }

    public function test_the_source_check_accepts_elements_that_make_the_request(): void
    {
        $source = <<<'BLADE'
            <button
                hx-target="#row"
                hx-delete="{{ $url }}">Delete</button>
            <a href="{{ $url }}" hx-target="body">Boosted</a>
            <form method="POST" hx-boost="false">
            <x-v2.button :href="$url" hx-target="body">Boosted</x-v2.button>
            <x-v2.table.th :column="$column" :url="$url" hx-target="#list">Sort</x-v2.table.th>
            <x-v2.form-card :action="$url" hx-boost="false">
            @php($link = ['hx-get' => $url, 'hx-target' => '#list']);
            BLADE;

        $this->assertSame([], $this->sourceViolations($source));
    }

    public function test_the_rendered_check_catches_what_a_child_would_inherit(): void
    {
        $html = <<<'HTML'
            <div id="region" hx-get="/list" hx-target="#region" hx-sync="this:replace">
                <a href="#" hx-get="/sort" hx-target="#region">Sort</a>
                <a href="/list?page=2">Plain page link</a>
            </div>
            <div id="card" hx-indicator="#spinner"><p>Nothing here asks for anything</p></div>
            <form id="save" hx-post="/save" hx-headers='{"A":"1"}'>
                <button type="button" hx-get="/day" hx-headers='{"B":"2"}'>Day</button>
            </form>
            HTML;

        $this->assertSame([
            '<div#region> hx-sync is inherited by <a hx-get="/sort">',
            '<div#region> hx-sync is inherited by <a href="/list?page=2">',
            '<div#region> hx-target is inherited by <a href="/list?page=2">',
            '<div#card> hx-indicator is on an element that requests nothing',
            '<form#save> hx-headers is inherited by <button hx-get="/day">',
        ], $this->renderedViolations($html));
    }

    public function test_the_rendered_check_allows_inherited_boost_on_the_body_only(): void
    {
        $html = <<<'HTML'
            <!DOCTYPE html>
            <html><body hx-boost:inherited="true">
                <div id="list" hx-target:inherited="#list" hx-boost="true"><a href="/next">Next</a></div>
            </body></html>
            HTML;

        $this->assertSame([
            '<div#list> hx-boost is on an element that requests nothing',
            '<div#list> hx-boost is inherited by <a href="/next">',
            '<div#list> hx-target:inherited hands the attribute down',
        ], $this->renderedViolations($html));
    }

    public function test_the_rendered_check_accepts_children_with_their_own_attributes(): void
    {
        $html = <<<'HTML'
            <div hx-get="/list" hx-target="this" hx-sync="this:replace">
                <input hx-get="/filter" hx-target="#list" hx-sync="closest div:replace">
                <a href="#top">Anchor</a>
                <a href="https://example.com/">Elsewhere</a>
                <a href="/other" hx-boost="false">Not boosted</a>
                <a href="/new" hx-target="body" hx-swap="innerHTML">Leaves the page</a>
            </div>
            <div hx-get="/reports" hx-headers='{"A":"1"}'>
                <select hx-get="/filter" hx-headers='{"A":"1"}'></select>
            </div>
            <form hx-boost="false" action="/upload"></form>
            HTML;

        $this->assertSame([], $this->renderedViolations($html));
    }

    private function usesHtmx(string $source): bool
    {
        return preg_match('/[\s\'":]hx-(get|post|put|patch|delete|'.implode('|', array_map(fn (string $name): string => substr($name, 3), self::INHERITABLE)).')[\s=\'"]/', $this->withoutComments($source)) === 1;
    }

    /** Blanks comments and scripts, keeping the line numbers */
    private function withoutComments(string $source): string
    {
        return preg_replace_callback(
            '/\{\{--.*?--\}\}|<!--.*?-->|<script\b[^>]*>.*?<\/script>/s',
            fn (array $match): string => str_repeat("\n", substr_count($match[0], "\n")),
            $source,
        );
    }

    /**
     * @return list<array{0: int, 1: string}> line and attribute
     */
    private function sourceViolations(string $source): array
    {
        $source = $this->withoutComments($source);
        $found = [];

        // Tags, over as many lines as they take. A ">" inside quotes or brackets does not end one.
        preg_match_all('/<([a-zA-Z][\w.:-]*)((?:"[^"]*"|\'[^\']*\'|(\((?:"[^"]*"|\'[^\']*\'|[^()"\']|(?3))*\))|(\{(?:"[^"]*"|\'[^\']*\'|[^{}"\']|(?4))*\})|[^>"\'(){}])*)>/', $source, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($tags as $tag) {
            // What is left of the tag once every value is dropped: the attribute names
            $names = preg_replace('/=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/', ' ', $tag[2][0]);
            preg_match_all('/(?<![\w-]):?(hx-[a-z-]+(?::inherited)?)(?![\w:-])/', $names, $attributes);
            // ":inherited" hands the attribute down whatever element it is on
            $requests = array_intersect($attributes[1], self::VERBS) !== [] || $this->tagRequestsByItself($tag[1][0], $tag[2][0]);
            $inheritable = array_filter($attributes[1], fn (string $name): bool => str_ends_with($name, ':inherited')
                || (! $requests && in_array($name, self::INHERITABLE, true)));

            foreach ($inheritable as $attribute) {
                $found[] = [substr_count($source, "\n", 0, $tag[0][1]) + 1, $attribute];
            }
        }

        // Attributes built in PHP, one statement at a time
        $offset = 0;

        foreach (explode(';', $source) as $statement) {
            preg_match_all('/[\'"](hx-[a-z-]+)[\'"]\s*=>/', $statement, $keys, PREG_OFFSET_CAPTURE);

            if (array_intersect(array_column($keys[1], 0), self::VERBS) === []) {
                foreach ($keys[1] as [$attribute, $position]) {
                    if (in_array($attribute, self::INHERITABLE, true)) {
                        $found[] = [substr_count($source, "\n", 0, $offset + $position) + 1, $attribute];
                    }
                }
            }

            $offset += strlen($statement) + 1;
        }

        return $found;
    }

    /** A link or form that hx-boost picks up, including the components that render one */
    private function tagRequestsByItself(string $tag, string $attributes): bool
    {
        $has = fn (string $name): bool => preg_match('/(?<![\w-]):?'.$name.'\s*=/', $attributes) === 1;

        // The source of a scripted request: htmx reads its attributes
        if (str_contains($attributes, 'htmx.ajax(')) {
            return true;
        }

        return match ($tag) {
            'a', 'x-v2.button', 'x-v2.link' => $has('href') && preg_match('/(?<![\w-])href\s*=\s*["\']#/', $attributes) !== 1,
            'form', 'x-v2.form-card' => true,
            'x-v2.table.th' => $has('url') && $has('column'),
            default => false,
        };
    }

    /**
     * @return list<string>
     */
    private function renderedViolations(string $html): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8">'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $isPage = stripos($html, '<!DOCTYPE') !== false;
        $xpath = new DOMXPath($document);
        $violations = [];

        foreach ($xpath->query('//*') as $element) {
            foreach (self::INHERITABLE as $attribute) {
                if ($element->hasAttribute("{$attribute}:inherited")) {
                    // The allowlist: boost on the app layout's <body>
                    if ($attribute !== 'hx-boost' || $element->tagName !== 'body') {
                        $violations[] = "{$this->describe($element)} {$attribute}:inherited hands the attribute down";
                    }

                    continue;
                }

                if (! $element->hasAttribute($attribute)) {
                    continue;
                }

                // hx-boost="false" on a link or form is that element opting out
                $optsOut = $attribute === 'hx-boost' && in_array($element->tagName, ['a', 'form'], true);

                if (! $optsOut && ! $this->makesRequest($element, $isPage)) {
                    $violations[] = "{$this->describe($element)} {$attribute} is on an element that requests nothing";
                }

                // What a form disables while it saves is its own; the links inside it are not meant to
                if ($attribute === 'hx-disable' && $this->makesRequest($element, $isPage)) {
                    continue;
                }

                foreach ($xpath->query('.//*', $element) as $child) {
                    $repeated = $child->hasAttribute($attribute)
                        && (! in_array($attribute, self::MERGED, true) || $child->getAttribute($attribute) === $element->getAttribute($attribute));

                    // A link that swaps the whole page leaves the region, so its request queue is moot
                    $leaves = $attribute === 'hx-sync' && $child->getAttribute('hx-target') === 'body';

                    if (! $repeated && ! $leaves && $this->makesRequest($child, $isPage)) {
                        $violations[] = "{$this->describe($element)} {$attribute} is inherited by {$this->describe($child)}";
                    }
                }
            }
        }

        foreach ($xpath->query('//form//*[@hx-delete][not(self::form)][not(@hx-include)]') as $element) {
            $violations[] = "{$this->describe($element)} hx-delete sits in a form whose fields it no longer sends";
        }

        return $violations;
    }

    private function makesRequest(DOMElement $element, bool $isPage): bool
    {
        foreach (self::VERBS as $verb) {
            if ($element->hasAttribute($verb)) {
                return true;
            }
        }

        foreach ($element->attributes as $attribute) {
            if (str_contains($attribute->value, 'htmx.ajax(')) {
                return true;
            }
        }

        $href = $element->getAttribute('href');
        $isLink = $element->tagName === 'a'
            && $element->hasAttribute('href')
            && ! str_starts_with($href, '#')
            && ! $element->hasAttribute('download')
            && in_array($element->getAttribute('target'), ['', '_self'], true)
            && (preg_match('#^[a-z][a-z0-9+.-]*:#i', $href) !== 1 || str_starts_with($href, url('/')));
        $isForm = $element->tagName === 'form' && $element->getAttribute('method') !== 'dialog';

        if (! $isLink && ! $isForm) {
            return false;
        }

        if ($element->hasAttribute('hx-boost')) {
            return $element->getAttribute('hx-boost') !== 'false';
        }

        for ($node = $element; $node instanceof DOMElement; $node = $node->parentNode) {
            if ($node->hasAttribute('hx-boost:inherited')) {
                return $node->getAttribute('hx-boost:inherited') !== 'false';
            }
        }

        // A partial is swapped into the boosted body. A whole page without hx-boost is not boosted.
        return ! $isPage;
    }

    private function describe(DOMElement $element): string
    {
        if ($element->hasAttribute('id')) {
            return "<{$element->tagName}#{$element->getAttribute('id')}>";
        }

        foreach ([...self::VERBS, 'href', 'action', 'class'] as $name) {
            if ($element->hasAttribute($name) && $element->getAttribute($name) !== '#') {
                $value = str_replace(url('/'), '', $element->getAttribute($name));

                return "<{$element->tagName} {$name}=\"{$value}\">";
            }
        }

        return "<{$element->tagName}>";
    }

    /**
     * The pages and partials of one interface, with enough data for lists to have a second page.
     *
     * @return iterable<string, string>
     */
    private function pages(string $version): iterable
    {
        $this->app['auth']->forgetGuards();
        $this->withCookie('chickencare_ui', $version);

        foreach (['/', '/login', '/register', '/forgot-password', '/reset-password/token'] as $url) {
            yield $url => $this->get($url)->assertOk()->getContent();
        }

        // Empty states first, then an account with records
        yield from $this->userPages(User::factory()->premium()->create(), [
            '/app', '/app/eggs', '/app/expenses', '/app/feed', '/app/batches', '/app/customers', '/app/sales', '/app/flock',
        ]);

        yield from $this->userPages(User::factory()->create(), ['/app', '/app/expenses', '/app/batches', '/app/account']);

        $user = User::factory()->premium()->withYearlyGoal()->create();
        $profile = FlockProfile::factory()->for($user)->create();
        $flockEvent = FlockEvent::factory()->create(['flock_profile_id' => $profile->id]);
        $batches = FlockBatch::factory()->count(12)->for($user)->hens()->active()->create(['actual_laying_start_date' => null]);
        $batch = $batches->first();
        $batchEvent = BatchEvent::factory()->for($user)->create(['batch_id' => $batch->id]);
        $death = DeathRecord::factory()->count(12)->for($user)->create(['batch_id' => $batch->id])->first();
        $customer = Customer::factory()->count(12)->for($user)->create()->first();
        $sale = Sale::factory()->count(30)->for($user)->withCustomer($customer)->create()->first();
        $expense = Expense::factory()->count(30)->for($user)->create(['date' => now()->toDateString()])->first();
        $feed = FeedInventory::factory()->count(30)->for($user)->create()->first();

        foreach (range(0, 39) as $daysAgo) {
            EggEntry::factory()->for($user)->create(['date' => now()->subDays($daysAgo)->toDateString()]);
        }

        $egg = EggEntry::query()->where('user_id', $user->id)->orderByDesc('date')->firstOrFail();

        yield from $this->userPages($user, [
            '/app', '/app/account', '/app/account?tab=farm', '/app/import', '/app/viability', '/app/savings', '/app/savings?period=custom',
            '/app/eggs', '/app/eggs?page=2', '/app/eggs/backfill-form', '/app/eggs/v2', '/app/eggs/v2?view=month',
            "/app/eggs/{$egg->id}/edit-form", "/app/eggs/{$egg->id}/row", "/app/eggs/{$egg->id}/delete-confirm",
            '/app/expenses', "/app/expenses/category-items?category={$expense->category}",
            "/app/expenses/{$expense->id}/edit-form", "/app/expenses/{$expense->id}/row", "/app/expenses/{$expense->id}/delete-confirm",
            '/app/feed', "/app/feed/{$feed->id}/edit-form", "/app/feed/{$feed->id}/row", "/app/feed/{$feed->id}/delete-confirm",
            '/app/batches', '/app/batches?page=2', '/app/batches/create', "/app/batches/{$batch->id}", "/app/batches/{$batch->id}/edit",
            "/app/batches/{$batch->id}/composition-modal", "/app/batches/{$batch->id}/laying-date-modal", "/app/batches/{$batch->id}/deaths",
            "/app/batches/{$batch->id}/events/create", "/app/batches/{$batch->id}/events/{$batchEvent->id}/edit",
            "/app/batches/{$batch->id}/deaths/create", "/app/batches/{$batch->id}/deaths/{$death->id}/edit",
            '/app/crm', '/app/crm?tab=customers', '/app/crm?tab=quick-sale', '/app/crm?tab=reports',
            '/app/crm/reports', '/app/crm/reports?view=customer', "/app/crm/reports?view=customer&customer_id={$customer->id}",
            '/app/customers', "/app/customers/{$customer->id}/edit-form", "/app/customers/{$customer->id}/row",
            '/app/sales', '/app/sales/reports', "/app/sales/{$sale->id}/edit-form", "/app/sales/{$sale->id}/row",
            '/app/flock', "/app/flock/{$profile->id}/events/create", "/app/flock/{$profile->id}/events/{$flockEvent->id}/edit",
        ]);

        // Partials that only a save answers with
        $this->actingAs($user);

        yield 'duplicate egg entry' => $this->post('/app/eggs', [...$egg->only('size', 'color'), 'date' => $egg->date->toDateString(), 'count' => 3], ['HX-Request' => 'true'])->getContent();

        // htmx gets the partials, which the full pages don't all include
        foreach ([
            '/app/eggs', '/app/expenses', '/app/feed', '/app/batches', '/app/sales', '/app/customers',
            '/app/savings', '/app/crm?tab=customers', '/app/crm/reports', '/app/crm/reports?view=customer',
        ] as $url) {
            yield "htmx {$url}" => $this->get($url, ['HX-Request' => 'true'])->assertOk()->getContent();
        }
    }

    /**
     * @param  list<string>  $urls
     * @return iterable<string, string>
     */
    private function userPages(User $user, array $urls): iterable
    {
        foreach ($urls as $index => $url) {
            $response = $this->actingAs($user)->get($url);

            // Some pages move to the other interface, or are only there in one
            if (! $response->isOk()) {
                $this->assertContains($response->getStatusCode(), [302, 404], $url);

                continue;
            }

            yield "#{$index} {$url}" => $response->getContent();
        }
    }
}
