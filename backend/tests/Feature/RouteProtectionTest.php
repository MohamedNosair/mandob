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
const PUBLIC_API_ROUTES = ['api/v1/auth/login'];

test('every API route is private unless it is listed as public', function (): void {
    $apiRoutes = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/'));

    $unprotected = $apiRoutes
        ->reject(fn (Route $route): bool => in_array('api.private', $route->gatherMiddleware(), true))
        ->map(fn (Route $route): string => $route->uri())
        ->values();

    $syncRoutes = $apiRoutes
        ->filter(fn (Route $route): bool => in_array('api.sync', $route->gatherMiddleware(), true))
        ->map(fn (Route $route): string => $route->uri())
        ->values();

    expect($apiRoutes)->not->toBeEmpty()
        ->and($syncRoutes->all())->toEqualCanonicalizing(SYNC_API_ROUTES)
        ->and($unprotected->all())->toEqualCanonicalizing([...PUBLIC_API_ROUTES, ...SYNC_API_ROUTES]);
});
