<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class ResolveLocale
{
    /** Pages for visitors, with their own language switch */
    private const PUBLIC_ROUTES = ['landing', 'landing.v2', 'costs', 'privacy'];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // ?lang= switches the language, as ?ui= does the interface, and is remembered
        $requested = $request->isMethod('GET') ? $this->validLocale($request->query('lang')) : null;

        if ($requested !== null) {
            Cookie::queue(cookie()->forever(config('app.locale_cookie', 'chickencare_locale'), $requested));
        }

        $locale = $requested ?? $this->resolveLocale($request);

        App::setLocale($locale);
        $request->setLocale($locale);

        if ($request->hasSession()) {
            $request->session()->put('locale', $locale);
        }

        return $next($request);
    }

    private function resolveLocale(Request $request): string
    {
        $supportedLocales = $this->supportedLocales();
        $fallbackLocale = config('app.fallback_locale', 'en');

        if (! in_array($fallbackLocale, $supportedLocales, true)) {
            $fallbackLocale = 'en';
        }

        $chosen = $request->cookie(config('app.locale_cookie', 'chickencare_locale'));

        // The cookie holds the last language picked, on these pages or in the account
        $candidates = [
            $request->routeIs(...self::PUBLIC_ROUTES) ? $chosen : null,
            $request->user()?->locale,
            $request->hasSession() ? $request->session()->get('locale') : null,
            $chosen,
        ];

        foreach ($candidates as $candidate) {
            if ($this->validLocale($candidate) !== null) {
                return $candidate;
            }
        }

        return $fallbackLocale;
    }

    private function validLocale(mixed $locale): ?string
    {
        return is_string($locale) && in_array($locale, $this->supportedLocales(), true) ? $locale : null;
    }

    /**
     * @return array<int, string>
     */
    private function supportedLocales(): array
    {
        $supportedLocales = config('app.supported_locales', ['en']);

        return array_values(array_filter(
            is_array($supportedLocales) ? $supportedLocales : ['en'],
            static fn (mixed $locale): bool => is_string($locale) && $locale !== ''
        ));
    }
}
