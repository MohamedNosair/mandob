<?php

declare(strict_types=1);

use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;

beforeEach(function (): void {
    $this->tenant = Tenant::factory()->create();
});

it('returns the owner of the token without sensitive fields', function (): void {
    $seller = User::factory()->inTenant($this->tenant->id)->create();

    $this->withToken($seller->createToken('device')->plainTextToken)
        ->getJson('api/v1/me')
        ->assertOk()
        ->assertExactJson(['data' => [
            'id' => $seller->id, 'name' => $seller->name, 'phone' => $seller->phone, 'role' => 'seller',
        ]]);
});

it('answers 401 in JSON without a token, even when the client does not ask for JSON', function (): void {
    $this->get('api/v1/me')->assertUnauthorized()->assertHeader('Content-Type', 'application/json');
});

it('rejects a revoked token', function (): void {
    $seller = User::factory()->inTenant($this->tenant->id)->create();
    $token = $seller->createToken('device');
    $token->accessToken->delete();

    $this->withToken($token->plainTextToken)->getJson('api/v1/me')->assertUnauthorized();
});

it('blocks a deactivated user', function (): void {
    $seller = User::factory()->inTenant($this->tenant->id)->inactive()->create();

    $this->withToken($seller->createToken('device')->plainTextToken)
        ->getJson('api/v1/me')
        ->assertForbidden()
        ->assertJsonPath('message', __('identity.inactive'));
});
