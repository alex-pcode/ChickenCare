<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the v1 or v2 interface. With v2 on, `resources/views/v2` is searched
 * before `resources/views`, so controllers keep calling `view('expenses.index')`
 * and any view without a v2 version falls back to the old one. v1 itself can only
 * be picked where `app.ui_v1_available` says so: not on the live site.
 */
class UseUiVersion
{
    private const VERSIONS = ['v1', 'v2'];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $requested = $request->isMethod('GET') ? $this->validVersion($request->query('ui')) : null;

        if ($requested !== null) {
            Cookie::queue(cookie()->forever(config('app.ui_cookie', 'chickencare_ui'), $requested));
        }

        $this->useVersion($requested ?? $this->currentVersion($request));

        $response = $next($request);

        // Boosted pages live in the browser cache for a few seconds. Drop them on a
        // switch. Never add "storage": it would wipe the offline queue.
        if ($requested !== null) {
            $response->headers->set('Clear-Site-Data', '"cache"');
        }

        return $response;
    }

    /**
     * Whether the current request is shown in v2. For pages whose v2 needs other
     * data than the old view; everything else is picked by the view paths alone.
     */
    public static function isV2(): bool
    {
        return View::shared('uiVersion') === 'v2';
    }

    private function currentVersion(Request $request): string
    {
        return $this->validVersion($request->cookie(config('app.ui_cookie', 'chickencare_ui')))
            ?? $this->validVersion(config('app.ui_version'))
            ?? 'v2';
    }

    private function validVersion(mixed $version): ?string
    {
        if ($version === 'v1' && ! config('app.ui_v1_available')) {
            return null;
        }

        return in_array($version, self::VERSIONS, true) ? $version : null;
    }

    private function useVersion(string $version): void
    {
        $paths = config('view.paths', [resource_path('views')]);

        $finder = View::getFinder();
        $finder->setPaths($version === 'v2' ? [resource_path('views/v2'), ...$paths] : $paths);
        $finder->flush();

        View::share('uiVersion', $version);
    }
}
