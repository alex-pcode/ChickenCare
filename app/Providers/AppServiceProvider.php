<?php

namespace App\Providers;

use App\Support\HtmxHeaders;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());

        Request::macro('isHtmx', function (): bool {
            return $this->hasHeader('HX-Request');
        });

        Request::macro('htmxTargetIs', function (string $id): bool {
            return HtmxHeaders::targetIs($this, $id);
        });

        Request::macro('isHistoryRestore', function (): bool {
            return HtmxHeaders::isHistoryRestore($this);
        });

        Blade::directive('usd', fn ($expr) => "<?php echo \\App\\Support\\Money::usd($expr); ?>");

        // Flag each fresh login so the dashboard plays its welcome animation once.
        // Consumed (pulled) on the first dashboard render after login.
        Event::listen(Login::class, function (Login $event): void {
            session()->put('play_welcome_animation', true);
        });
    }
}
