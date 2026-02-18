<?php
declare(strict_types=1);

namespace AimlApi;

use Illuminate\Support\ServiceProvider;

/**
 * AimlapiServiceProvider
 *
 * Registers the aiml:generate Artisan command and publishes config.
 *
 * Add to config/app.php providers array:
 *   AimlApi\AimlapiServiceProvider::class,
 *
 * Or if using Laravel auto-discovery, add to composer.json:
 *   "extra": {
 *     "laravel": {
 *       "providers": ["AimlApi\\AimlapiServiceProvider"]
 *     }
 *   }
 */
class AimlapiServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/config/aimlapi.php',
            'aimlapi'
        );
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publish config
        $this->publishes([
            __DIR__ . '/config/aimlapi.php' => config_path('aimlapi.php'),
        ], 'aimlapi-config');

        // Register the Artisan command
        if ($this->app->runningInConsole()) {
            $this->commands([
                ApiGenerator::class,
            ]);
        }
    }
}
