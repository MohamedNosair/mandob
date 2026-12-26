<?php

declare(strict_types=1);

use Illuminate\Routing\Route;
use Illuminate\Support\Str;
use Tests\Support\AdminWorld;

beforeEach(function (): void {
    $this->world = new AdminWorld;
    $this->logIn = fn (string $phone, string $path = 'admin-login') => $this->postJson("api/v1/auth/{$path}", [
        'phone' => $phone, 'password' => 'secret-for-tests', 'device_uuid' => (string) Str::uuid(),
    ]);
});

it('logs an admin in without registering a device', function (): void {
    $token = ($this->logIn)($this->world->admin->phone)->assertOk()->assertJsonPath('data.user.name', $this->world->admin->name)->json('data.token');

    $this->withToken($token)->getJson('api/v1/admin/sellers')->assertOk();
    $this->assertDatabaseCount('devices', 1);
});

it('ends the admin session after its time', function (): void {
    $this->withToken($this->world->token)->getJson('api/v1/admin/sellers')->assertOk();
    $this->app['auth']->forgetGuards();

    $this->travel(config('identity.admin_token_hours'))->hours();
    $this->travel(1)->minutes();

    $this->withToken($this->world->token)->getJson('api/v1/admin/sellers')->assertUnauthorized();
});

it('keeps sellers out of the panel', function (): void {
    ($this->logIn)($this->world->company->seller->phone)->assertUnprocessable()->assertJsonPath('errors.phone.0', __('identity.not_allowed_here'));
});

it('refuses a wrong password and a deactivated admin', function (): void {
    $this->postJson('api/v1/auth/admin-login', ['phone' => $this->world->admin->phone, 'password' => 'wrong'])->assertUnprocessable()->assertJsonPath('errors.phone.0', __('identity.credentials'));

    $this->world->admin->forceFill(['is_active' => false])->save();
    ($this->logIn)($this->world->admin->phone)->assertUnprocessable()->assertJsonPath('errors.phone.0', __('identity.inactive'));
    $this->withToken($this->world->token)->getJson('api/v1/admin/sellers')->assertForbidden();
});

it("answers a seller's token and an admin's phone with 403 and no token with 401 on every admin route", function (): void {
    $routes = collect(app('router')->getRoutes()->getRoutes())->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/v1/admin/'));
    expect($routes->count())->toBeGreaterThan(10);

    $phone = ($this->logIn)($this->world->admin->phone, 'login')->assertOk()->json('data.token');

    foreach ($routes as $route) {
        $uri = (string) preg_replace('/\{\w+\}/', '1', $route->uri());
        $this->app['auth']->forgetGuards();
        $this->flushHeaders()->json($route->methods()[0], $uri)->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($this->world->company->token)->json($route->methods()[0], $uri)->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->withToken($phone)->json($route->methods()[0], $uri)->assertForbidden();
    }
});
