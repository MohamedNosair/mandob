<?php

declare(strict_types=1);

use Illuminate\Routing\Route;

/** Endpoints a deactivated seller's device may still call: to hand in sales it already made, and to log out. */
const SYNC_API_ROUTES = [
    'api/v1/auth/logout',
    'api/v1/sync/invoices',
    'api/v1/sync/payments',
    'api/v1/sync/invoices/{invoice}/photos/{photo}/upload-url',
    'api/v1/sync/invoices/{invoice}/photos/{photo}/complete',
];

/** Endpoints reachable without a token. Every addition needs a rate limit and a reason. */
const PUBLIC_API_ROUTES = ['api/v1/auth/login', 'api/v1/auth/admin-login', 'api/v1/auth/platform-login'];

/**
 * Photos kept on a developer's machine, upload and view. No token and no rate limit: each link is signed for one file
 * and 10 minutes, like a bucket's, and config/filesystems.php does not register them in production.
 */
const LOCAL_PHOTO_ROUTES = ['api/local-photos/{path}', 'api/local-photos/{path}'];

test('every API route is private unless it is listed as public', function (): void {
    $apiRoutes = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/'));

    $unprotected = $apiRoutes
        ->reject(fn (Route $route): bool => array_intersect(['api.private', 'api.admin', 'api.platform'], $route->gatherMiddleware()) !== [])
        ->map(fn (Route $route): string => $route->uri())
        ->values();

    $adminOnly = fn (Route $route): bool => in_array('api.admin', $route->gatherMiddleware(), true);
    [$adminRoutes, $otherRoutes] = $apiRoutes->partition(fn (Route $route): bool => str_starts_with($route->uri(), 'api/v1/admin/'));

    $platformOnly = fn (Route $route): bool => in_array('api.platform', $route->gatherMiddleware(), true);
    [$platformRoutes, $companyRoutes] = $apiRoutes->partition(fn (Route $route): bool => str_starts_with($route->uri(), 'api/v1/platform/'));

    $syncRoutes = $apiRoutes
        ->filter(fn (Route $route): bool => in_array('api.sync', $route->gatherMiddleware(), true))
        ->map(fn (Route $route): string => $route->uri())
        ->values();

    expect($adminRoutes)->not->toBeEmpty()
        ->and($adminRoutes->every($adminOnly))->toBeTrue()
        ->and($otherRoutes->contains($adminOnly))->toBeFalse()
        ->and($platformRoutes)->not->toBeEmpty()
        ->and($platformRoutes->every($platformOnly))->toBeTrue()
        ->and($companyRoutes->contains($platformOnly))->toBeFalse()
        ->and($syncRoutes->all())->toEqualCanonicalizing(SYNC_API_ROUTES)
        ->and($unprotected->all())->toEqualCanonicalizing([...PUBLIC_API_ROUTES, ...SYNC_API_ROUTES, ...LOCAL_PHOTO_ROUTES]);
});
