<?php

declare(strict_types=1);

use Illuminate\Routing\Route;

/** Endpoints reachable without a token. Every addition needs a rate limit and a reason. */
const PUBLIC_API_ROUTES = ['api/v1/auth/login'];

test('every API route is private unless it is listed as public', function (): void {
    $apiRoutes = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/'));

    $unprotected = $apiRoutes
        ->reject(fn (Route $route): bool => in_array('api.private', $route->gatherMiddleware(), true))
        ->map(fn (Route $route): string => $route->uri())
        ->values();

    expect($apiRoutes)->not->toBeEmpty()->and($unprotected->all())->toEqualCanonicalizing(PUBLIC_API_ROUTES);
});
