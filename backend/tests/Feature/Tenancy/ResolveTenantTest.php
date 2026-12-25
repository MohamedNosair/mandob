<?php

declare(strict_types=1);

use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::middleware(['api', 'api.private'])->group(function (): void {
        Route::get('api/test/users/{user}', fn (User $user): array => ['id' => $user->id]);
        Route::post('api/test/tenant', fn (): array => ['tenant_id' => app(TenantContext::class)->id()]);
    });

    $this->tenant = Tenant::factory()->create();
    $this->seller = User::factory()->inTenant($this->tenant->id)->create();
    $this->token = $this->seller->createToken('device')->plainTextToken;
});

it('scopes route model binding to the tenant of the token', function (): void {
    $colleague = User::factory()->inTenant($this->tenant->id)->create();
    $outsider = User::factory()->inTenant(Tenant::factory()->create()->id)->create();

    $this->withToken($this->token)->getJson("api/test/users/{$colleague->id}")->assertOk();
    $this->withToken($this->token)->getJson("api/test/users/{$outsider->id}")->assertNotFound();
});

it('ignores a tenant_id sent by the client', function (): void {
    $other = Tenant::factory()->create();

    $this->withToken($this->token)
        ->withHeader('X-Tenant-Id', (string) $other->id)
        ->postJson("api/test/tenant?tenant_id={$other->id}", ['tenant_id' => $other->id])
        ->assertOk()
        ->assertExactJson(['tenant_id' => $this->tenant->id]);
});

it('blocks a suspended tenant', function (): void {
    $suspended = Tenant::factory()->suspended()->create();
    $user = User::factory()->inTenant($suspended->id)->create();

    $this->withToken($user->createToken('device')->plainTextToken)
        ->getJson('api/v1/me')
        ->assertForbidden()
        ->assertJsonPath('message', __('tenancy.suspended'));
});

it('blocks a platform account from tenant endpoints', function (): void {
    $id = DB::table('users')->insertGetId([
        'name' => 'Platform', 'phone' => '+201099999999', 'password' => 'x', 'role' => 'super_admin',
    ]);
    $superAdmin = User::query()->withoutGlobalScopes()->findOrFail($id);

    $this->withToken($superAdmin->createToken('console')->plainTextToken)
        ->getJson('api/v1/me')
        ->assertForbidden()
        ->assertJsonPath('message', __('tenancy.no_tenant'));
});
