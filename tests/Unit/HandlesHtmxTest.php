<?php

namespace Tests\Unit;

use App\Traits\HandlesHtmx;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HandlesHtmxTest extends TestCase
{
    use HandlesHtmx;

    public function test_is_htmx_returns_true_when_hx_request_header_present(): void
    {
        $request = new Request;
        $request->headers->set('HX-Request', 'true');

        $this->assertTrue($this->isHtmx($request));
    }

    public function test_is_htmx_returns_false_for_standard_request(): void
    {
        $request = new Request;

        $this->assertFalse($this->isHtmx($request));
    }

    public function test_htmx_redirect_returns_correct_header(): void
    {
        $response = $this->htmxRedirect('/app/dashboard');

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('/app/dashboard', $response->headers->get('HX-Redirect'));
    }

    public function test_htmx_trigger_returns_correct_header(): void
    {
        $response = $this->htmxTrigger('eggCreated', '<div>Updated</div>');

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('eggCreated', $response->headers->get('HX-Trigger'));
        $this->assertEquals('<div>Updated</div>', $response->getContent());
    }

    /**
     * @return array<string, array{?string, bool}>
     */
    public static function targetHeaders(): array
    {
        return [
            'htmx 2 bare id' => ['foo', true],
            'htmx 4 div' => ['div#foo', true],
            'htmx 4 any tag' => ['section#foo', true],
            'htmx 4 without a tag' => ['#foo', true],
            'longer id' => ['foobar', false],
            'longer id with a tag' => ['div#foobar', false],
            'other id' => ['div#bar', false],
            'other case' => ['Foo', false],
            'other case with a tag' => ['div#Foo', false],
            'absent' => [null, false],
            'empty' => ['', false],
            'this keyword' => ['this', false],
        ];
    }

    #[DataProvider('targetHeaders')]
    public function test_htmx_target_is_reads_both_header_formats(?string $header, bool $expected): void
    {
        $request = new Request;

        if ($header !== null) {
            $request->headers->set('HX-Target', $header);
        }

        $this->assertSame($expected, $this->htmxTargetIs($request, 'foo'));
    }

    public function test_this_keyword_never_matches_even_as_the_wanted_id(): void
    {
        $request = new Request;
        $request->headers->set('HX-Target', 'this');

        $this->assertFalse($this->htmxTargetIs($request, 'this'));
    }

    public function test_is_history_restore_follows_the_header(): void
    {
        $request = new Request;

        $this->assertFalse($this->isHistoryRestore($request));

        $request->headers->set('HX-History-Restore-Request', 'true');

        $this->assertTrue($this->isHistoryRestore($request));
    }
}
