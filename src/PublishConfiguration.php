<?php

declare(strict_types=1);

namespace Nanovision\OpenApiValidation;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

final class PublishConfiguration extends Command
{
    protected $signature = 'openapi:publish-config';

    protected $description = 'Copy the OpenAPI validation configuration to the application';

    public function handle(Filesystem $files): int
    {
        $target = $this->laravel->basePath('config/openapi-validation.php');
        if ($files->exists($target)) {
            $this->warn('The OpenAPI validation configuration already exists.');

            return self::SUCCESS;
        }

        $files->ensureDirectoryExists(dirname($target));
        if (!$files->copy(OpenApiValidationServiceProvider::CONFIG_PATH, $target)) {
            $this->error('Could not write the OpenAPI validation configuration.');

            return self::FAILURE;
        }

        $this->info('OpenAPI validation configuration published.');

        return self::SUCCESS;
    }
}
