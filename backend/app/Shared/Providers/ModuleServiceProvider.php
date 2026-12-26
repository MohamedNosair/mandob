<?php

declare(strict_types=1);

namespace App\Shared\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/**
 * Wires a module's migrations and routes by convention.
 *
 * Http/routes.php is private by default (token, tenant, active user). A module that
 * needs an unauthenticated endpoint has to say so by putting it in Http/routes.public.php.
 * Http/routes.admin.php is for admins only and lives under /admin.
 * Http/routes.platform.php is for the super admin, who belongs to no company, and lives under /platform.
 * Http/routes.sync.php stays open to a deactivated seller, who may still hold unsent sales (ADR 0004), and to a stopped company (ADR 0011).
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    private const string API_PREFIX = 'api/v1';

    private const string ADMIN_PREFIX = 'api/v1/admin';

    private const string PLATFORM_PREFIX = 'api/v1/platform';

    public function boot(): void
    {
        $this->loadMigrationsFrom($this->modulePath('Infrastructure/Database/Migrations'));

        if ($this->app->routesAreCached()) {
            return;
        }

        $this->registerRoutes('Http/routes.php', ['api', 'api.private']);
        $this->registerRoutes('Http/routes.admin.php', ['api', 'api.admin'], self::ADMIN_PREFIX);
        $this->registerRoutes('Http/routes.platform.php', ['api', 'api.platform'], self::PLATFORM_PREFIX);
        $this->registerRoutes('Http/routes.sync.php', ['api', 'api.sync']);
        $this->registerRoutes('Http/routes.public.php', ['api']);
    }

    /** @param list<string> $middleware */
    private function registerRoutes(string $file, array $middleware, string $prefix = self::API_PREFIX): void
    {
        $path = $this->modulePath($file);

        if (is_file($path)) {
            Route::prefix($prefix)->middleware($middleware)->group($path);
        }
    }

    private function modulePath(string $relativePath): string
    {
        return dirname((string) new ReflectionClass($this)->getFileName()).'/'.$relativePath;
    }
}
