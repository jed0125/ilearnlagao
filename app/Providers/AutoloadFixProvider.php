<?php

namespace App\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class AutoloadFixProvider extends ServiceProvider
{
    /**
     * Registers a fallback PSR-4 autoloader for the request form-request classes,
     * which are loaded by name at runtime rather than through composer's static
     * classmap (so new files added after composer install aren't automatically
     * discovered). This prevents "Class does not exist" errors when a FormRequest
     * class is referenced before its path has been added to the autoload map.
     */
    public function boot(): void
    {
        spl_autoload_register(function (string $class): void {
            if (!str_starts_with($class, 'App\\Http\\Requests\\')) {
                return;
            }

            $file = base_path() . '/' . str_replace('\\', '/', $class) . '.php';

            if (is_file($file)) {
                require $file;
            }
        });
    }
}
