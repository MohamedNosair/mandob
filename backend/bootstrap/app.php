<?php

declare(strict_types=1);

use App\Modules\Identity\Http\Middleware\EnsureUserIsActive;
use App\Modules\Identity\Http\Middleware\EnsureUserIsAdmin;
use App\Modules\Identity\Http\Middleware\EnsureUserIsSuperAdmin;
use App\Modules\Tenancy\Http\Middleware\ResolveTenant;
use App\Shared\Http\SetLocale;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [SetLocale::class]);
        $middleware->group('api.private', ['auth:sanctum', ResolveTenant::class, EnsureUserIsActive::class]);
        $middleware->group('api.admin', ['auth:sanctum', ResolveTenant::class, EnsureUserIsActive::class, EnsureUserIsAdmin::class]);

        $middleware->group('api.sync', ['auth:sanctum', ResolveTenant::class.':'.ResolveTenant::EVEN_STOPPED]);
        $middleware->group('api.platform', ['auth:sanctum', EnsureUserIsActive::class, EnsureUserIsSuperAdmin::class]);

        // Route model binding queries tenant-owned models, so the tenant must be known before it runs.
        $middleware->appendToPriorityList(AuthenticatesRequests::class, ResolveTenant::class);

        // API only: there is no login page to redirect a guest to.
        $middleware->redirectGuestsTo(fn (): ?string => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
