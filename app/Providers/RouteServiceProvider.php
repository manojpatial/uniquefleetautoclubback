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
     * This is used by Laravel authentication to redirect users after login.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * The controller namespace for the application.
     *
     * When present, controller route declarations will automatically be prefixed with this namespace.
     *
     * @var string|null
     */
    // protected $namespace = 'App\\Http\\Controllers';

    protected $namespace = 'App\\Http\\Controllers';


    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            // Route::prefix('api')
            //     ->middleware('api')
            //     ->namespace($this->namespace)
            //     ->group(base_path('routes/api.php'));

            Route::prefix('api/public')
                ->middleware(['auth-public'])
                ->namespace($this->namespace . '\Api')
                ->group(base_path('routes/public-api.php'));

            Route::prefix('api/super-admin')
                ->middleware(['auth:sanctum', 'auth-super-admin'])
                ->namespace($this->namespace . '\Api')
                ->group(base_path('routes/super-admin-api.php'));

            Route::prefix('api/admin')
                ->middleware(['auth:sanctum', 'auth-admin'])
                ->namespace($this->namespace . '\Api')
                ->group(base_path('routes/admin-api.php'));

            Route::prefix('api/member')
                ->middleware(['auth:sanctum', 'auth-member'])
                ->namespace($this->namespace . '\Api')
                ->group(base_path('routes/member-api.php'));

            Route::prefix('api/seller')
                ->middleware(['auth:sanctum', 'auth-seller'])
                ->namespace($this->namespace . '\Api')
                ->group(base_path('routes/seller-api.php'));

            // Route::prefix('api/facilitator')
            //     // ->middleware(['auth:sanctum'])
            //     ->middleware(['auth:sanctum', 'auth-facilitator'])
            //     ->namespace($this->namespace . '\Api')
            //     ->group(base_path('routes/facilitator-api.php'));


            Route::middleware('web')
                ->namespace($this->namespace)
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
