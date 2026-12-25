<?php

declare(strict_types=1);

use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use App\Shared\Tenancy\TenantContext;
use App\Shared\Tenancy\TenantViolation;

beforeEach(function (): void {
    $this->tenantA = Tenant::factory()->create();
    $this->tenantB = Tenant::factory()->create();
    $this->userA = User::factory()->inTenant($this->tenantA->id)->create();
    $this->userB = User::factory()->inTenant($this->tenantB->id)->create();
    $this->context = app(TenantContext::class);
});

it('returns only the current tenant rows', function (): void {
    $this->context->set($this->tenantA->id);

    expect(User::query()->pluck('id')->all())->toBe([$this->userA->id])
        ->and(User::query()->count())->toBe(1);
});

it('does not find another tenant row by a known id', function (): void {
    $this->context->set($this->tenantA->id);

    expect(User::query()->find($this->userB->id))->toBeNull();
});

it('does not update or delete another tenant rows', function (): void {
    $this->context->set($this->tenantA->id);

    expect(User::query()->whereKey($this->userB->id)->update(['name' => 'hacked']))->toBe(0)
        ->and(User::query()->whereKey($this->userB->id)->delete())->toBe(0);

    $this->assertDatabaseHas('users', ['id' => $this->userB->id, 'name' => $this->userB->name]);
});

it('fills tenant_id from the context on create', function (): void {
    $this->context->set($this->tenantA->id);

    expect(User::factory()->create()->tenant_id)->toBe($this->tenantA->id);
});

it('refuses to create a row for another tenant', function (): void {
    $this->context->set($this->tenantA->id);

    User::factory()->inTenant($this->tenantB->id)->create();
})->throws(TenantViolation::class);

it('refuses to move a row to another tenant', function (): void {
    $this->context->set($this->tenantA->id);

    $this->userA->forceFill(['tenant_id' => $this->tenantB->id])->save();
})->throws(TenantViolation::class);

it('fails closed when there is no current tenant', function (Closure $access): void {
    expect($access)->toThrow(TenantViolation::class);
})->with([
    'reading' => [fn () => User::query()->get()],
    'creating' => [fn () => User::factory()->create()],
]);
