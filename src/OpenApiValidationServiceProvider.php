<?php

declare(strict_types=1);

namespace Nanovision\OpenApiValidation;

use Illuminate\Support\ServiceProvider;
use Laravel\Lumen\Application as Lumen;

final class OpenApiValidationServiceProvider extends ServiceProvider
{
    public const CONFIG_PATH = __DIR__ . '/../config/openapi-validation.php';

    public function register(): void
    {
        if ($this->app instanceof Lumen) {
            $this->app->configure('openapi-validation');
        }

        $this->mergeConfigFrom(self::CONFIG_PATH, 'openapi-validation');
    }

    public function boot(): void
    {
        $this->publishes([
            self::CONFIG_PATH => $this->app->basePath('config/openapi-validation.php'),
        ], 'openapi-validation-config');

        if ($this->app->runningInConsole()) {
            $this->commands([PublishConfiguration::class]);
        }
    }
}
