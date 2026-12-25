<?php

declare(strict_types=1);

use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

it('allows the same phone in two tenants', function (): void {
    foreach (Tenant::factory()->count(2)->create() as $tenant) {
        User::factory()->inTenant($tenant->id)->create(['phone' => '+201000000001']);
    }

    $this->assertDatabaseCount('users', 2);
});

it('rejects the same phone twice in one tenant', function (): void {
    $tenant = Tenant::factory()->create();

    User::factory()->inTenant($tenant->id)->count(2)->create(['phone' => '+201000000001']);
})->throws(UniqueConstraintViolationException::class);

it('rejects rows that break a check constraint', function (array $attributes, string $constraint): void {
    $row = ['tenant_id' => Tenant::factory()->create()->id, 'name' => 'x', 'phone' => '+201000000001', 'password' => 'x', 'role' => 'seller'];

    expect(fn () => DB::table('users')->insert([...$row, ...$attributes]))->toThrow(QueryException::class, $constraint);
})->with([
    'phone not in E.164' => [['phone' => '01000000001'], 'users_phone_check'],
    'unknown role' => [['role' => 'owner'], 'users_role_check'],
    'seller without a tenant' => [['tenant_id' => null], 'users_tenant_role_check'],
    'super_admin inside a tenant' => [['role' => 'super_admin'], 'users_tenant_role_check'],
]);
