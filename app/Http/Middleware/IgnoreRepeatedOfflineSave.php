<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Saves an entry of the offline queue once, however often it arrives.
 *
 * When a send is cut off (the page is reloaded, the connection drops), the browser can't know
 * whether the entry was saved and sends it again. Every send of an entry carries the same id.
 */
class IgnoreRepeatedOfflineSave
{
    public const HEADER = 'X-Offline-Save-Id';

    private const SAVING = 'saving';

    private const SAVED = 'saved';

    /** Longer than a save takes, so one that died halfway can be tried again. */
    private const SAVING_SECONDS = 60;

    private const REMEMBER_DAYS = 30;

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->header(self::HEADER);

        if (blank($id) || $request->isMethodSafe()) {
            return $next($request);
        }

        $key = 'offline-save:'.$request->user()->getAuthIdentifier().':'.hash('sha256', $id);

        if (! Cache::add($key, self::SAVING, self::SAVING_SECONDS)) {
            // The queue takes a 2xx as saved, and tries again later after a 5xx
            return Cache::get($key) === self::SAVED
                ? response()->noContent()
                : response('', Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $response = $next($request);

        if ($response->isSuccessful()) {
            Cache::put($key, self::SAVED, now()->addDays(self::REMEMBER_DAYS));
        } else {
            Cache::forget($key);
        }

        return $response;
    }
}
