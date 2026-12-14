<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        // Numeric ids only: anything else gets 404 before it reaches the database
        // (PostgreSQL throws 500 on text in a bigint column).
        // business and employee are not listed: their keys are strings.
        foreach (['user', 'region', 'visit', 'report', 'report_photo',
                  'report_document', 'tax_declaration', 'violation_type', 'activity_type', 'task'] as $param) {
            Route::pattern($param, '[0-9]{1,18}');
        }

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));
            Route::middleware('api')->prefix('api/flutter')
                ->group(base_path('routes/flutter.php'));

            Route::middleware('api')->prefix('api/react')
                ->group(base_path('routes/react.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
