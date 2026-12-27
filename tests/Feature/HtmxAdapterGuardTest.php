<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Views read htmx events through resources/js/htmx-adapter.js, which also works with htmx 4.
 * The guard for the scripts is in resources/js/htmx-adapter.test.js.
 */
class HtmxAdapterGuardTest extends TestCase
{
    public function test_no_view_reads_htmx_event_details_itself(): void
    {
        $offenders = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            foreach (explode("\n", $file->getContents()) as $number => $line) {
                if (preg_match('/detail\??\.(xhr|successful|elt|target|pathInfo)\b|requestConfig|shouldSwap/', $line)) {
                    $offenders[] = $file->getRelativePathname().':'.($number + 1);
                }
            }
        }

        $this->assertSame([], $offenders, 'Use the readers on window.ChickenCare.htmx instead.');
    }

    /**
     * htmx 4 writes HX-Target from the source element before it applies the target option, so without
     * a source the server is told "body" and answers a tab with the whole page.
     */
    public function test_every_htmx_ajax_call_names_its_source(): void
    {
        $offenders = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            preg_match_all('/htmx\.ajax\(.*?\}\)/s', $file->getContents(), $calls);

            foreach ($calls[0] as $call) {
                if (! str_contains($call, 'source:')) {
                    $offenders[] = $file->getRelativePathname();
                }
            }
        }

        $this->assertSame([], $offenders);
    }
}
