<?php

namespace App\Traits;

use App\Support\HtmxHeaders;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

trait HandlesHtmx
{
    public function isHtmx(Request $request): bool
    {
        return $request->hasHeader('HX-Request');
    }

    /**
     * Determine whether the htmx request targets the element with the given id.
     *
     * htmx 2 sends the bare id ("dashboard-activity"); htmx 4 sends "tagName#id"
     * ("div#dashboard-activity"). Both formats resolve to the same id here.
     */
    public function htmxTargetIs(Request $request, string $id): bool
    {
        return HtmxHeaders::targetIs($request, $id);
    }

    /**
     * Determine whether htmx is asking for a page again after the Back button.
     * The answer is swapped into the body, so it has to be the full page.
     */
    public function isHistoryRestore(Request $request): bool
    {
        return HtmxHeaders::isHistoryRestore($request);
    }

    public function htmxRedirect(string $url): Response
    {
        return new Response('', 200, ['HX-Redirect' => $url]);
    }

    public function htmxTrigger(string $event, string $body = ''): Response
    {
        return new Response($body, 200, ['HX-Trigger' => $event]);
    }
}
