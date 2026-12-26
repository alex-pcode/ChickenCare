<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Reads the htmx request headers whose meaning the trait and the Request macros share.
 */
class HtmxHeaders
{
    /**
     * htmx 2 sends the bare id ("dashboard-activity"); htmx 4 sends "tagName#id"
     * ("div#dashboard-activity"). Both formats resolve to the same id here.
     */
    public static function targetIs(Request $request, string $id): bool
    {
        $target = (string) $request->header('HX-Target');
        $hash = strrpos($target, '#');

        if ($hash !== false) {
            $target = substr($target, $hash + 1);
        }

        // "this" is htmx's keyword, never an element id.
        return $target !== '' && $target !== 'this' && $target === $id;
    }

    public static function isHistoryRestore(Request $request): bool
    {
        return $request->hasHeader('HX-History-Restore-Request');
    }
}
