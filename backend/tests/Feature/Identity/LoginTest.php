<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Ports\PlatformAccounts;
use App\Modules\Identity\Infrastructure\Models\Device;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->tenant = Tenant::factory()->create(['slug' => 'pilot']);
    $this->seller = User::factory()->inTenant($this->tenant->id)->create(['phone' => '+201012345678']);
    $this->payload = ['phone' => '01012345678', 'password' => 'secret-for-tests', 'device_uuid' => (string) Str::uuid()];
});

it('logs a seller in and gives the device a working token and an invoice prefix', function (): void {
    $response = $this->postJson('api/v1/auth/login', $this->payload)
        ->assertOk()
        ->assertJsonPath('data.invoice_prefix', 'D01')
        ->assertJsonPath('data.user.id', $this->seller->id)
        ->assertJsonMissingPath('data.user.password');

    $this->withToken($response->json('data.token'))->getJson('api/v1/me')->assertOk();
});

it('keeps the prefix and replaces the token when the same device logs in again', function (): void {
    $first = $this->postJson('api/v1/auth/login', $this->payload)->json('data');
    $second = $this->postJson('api/v1/auth/login', $this->payload)->json('data');

    expect($second['invoice_prefix'])->toBe($first['invoice_prefix']);
    $this->assertDatabaseCount('devices', 1)->assertDatabaseCount('personal_access_tokens', 1);
    $this->withToken($first['token'])->getJson('api/v1/me')->assertUnauthorized();
});

it('numbers devices per tenant', function (): void {
    $other = Tenant::factory()->create(['slug' => 'other']);
    User::factory()->inTenant($other->id)->create(['phone' => '+201012345678']);
    $login = fn (string $tenant) => $this->postJson('api/v1/auth/login', [
        ...$this->payload, 'tenant_code' => $tenant, 'device_uuid' => (string) Str::uuid(),
    ])->json('data.invoice_prefix');

    expect([$login('pilot'), $login('pilot'), $login('other')])->toBe(['D01', 'D02', 'D01']);
});

it('finds the company from the phone and the password, with no code, however many there are', function (): void {
    $other = Tenant::factory()->create(['slug' => 'other']);
    $twin = User::factory()->inTenant($other->id)->create(['phone' => '+201012345678', 'password' => 'another-secret']);

    $this->postJson('api/v1/auth/login', $this->payload)->assertOk()->assertJsonPath('data.user.id', $this->seller->id);
    $this->postJson('api/v1/auth/login', [...$this->payload, 'password' => 'another-secret'])->assertOk()->assertJsonPath('data.user.id', $twin->id);
});

it('asks for the company code only when the same phone and password open several companies', function (): void {
    $other = Tenant::factory()->create(['slug' => 'other']);
    $twin = User::factory()->inTenant($other->id)->create(['phone' => '+201012345678']);

    $this->postJson('api/v1/auth/login', $this->payload)->assertUnprocessable()->assertJsonPath('errors.tenant_code.0', __('identity.several_companies'));
    $this->postJson('api/v1/auth/login', [...$this->payload, 'tenant_code' => 'other'])->assertOk()->assertJsonPath('data.user.id', $twin->id);
    $this->postJson('api/v1/auth/login', [...$this->payload, 'password' => 'wrong'])->assertUnprocessable()->assertJsonMissingValidationErrors('tenant_code');
    $this->postJson('api/v1/auth/login', [...$this->payload, 'tenant_code' => 'unknown'])->assertUnprocessable()->assertJsonPath('errors.tenant_code.0', __('identity.tenant_code'));
});

it('counts only the companies the account may really enter', function (string $reason): void {
    $other = Tenant::factory()->create(['slug' => 'other']);
    $twin = User::factory()->inTenant($other->id)->create(['phone' => '+201012345678']);
    $reason === 'stopped' ? $other->forceFill(['status' => 'suspended'])->save() : $twin->forceFill(['is_active' => false])->save();

    $this->postJson('api/v1/auth/login', $this->payload)->assertOk()->assertJsonPath('data.user.id', $this->seller->id);
})->with(['stopped', 'deactivated']);

it('takes an admin to the company he manages, not to the one he sells for', function (): void {
    $other = Tenant::factory()->create();
    $admin = User::factory()->admin()->inTenant($other->id)->create(['phone' => '+201012345678']);

    $token = $this->postJson('api/v1/auth/admin-login', ['phone' => '01012345678', 'password' => 'secret-for-tests'])->assertOk()->json('data.token');
    $this->withToken($token)->getJson('api/v1/me')->assertJsonPath('data.id', $admin->id);
});

it('never lets a super admin in through the company login', function (): void {
    app(PlatformAccounts::class)->saveSuperAdmin('المنصة', '+201200000000', 'a-long-password');

    $this->postJson('api/v1/auth/admin-login', ['phone' => '01200000000', 'password' => 'a-long-password'])->assertUnprocessable()->assertJsonPath('errors.phone.0', __('identity.credentials'));
});

it('gives the same answer for a wrong password and an unknown phone', function (): void {
    $wrongPassword = $this->postJson('api/v1/auth/login', [...$this->payload, 'password' => 'wrong'])->assertUnprocessable();
    $unknownPhone = $this->postJson('api/v1/auth/login', [...$this->payload, 'phone' => '01099999999'])->assertUnprocessable();

    expect($wrongPassword->json())->toBe($unknownPhone->json());
    $this->assertDatabaseCount('devices', 0);
});

it('refuses a deactivated seller', function (): void {
    $this->seller->forceFill(['is_active' => false])->save();

    $this->postJson('api/v1/auth/login', $this->payload)
        ->assertUnprocessable()
        ->assertJsonPath('errors.phone.0', __('identity.inactive'));
});

it('refuses a revoked device', function (): void {
    $this->postJson('api/v1/auth/login', $this->payload)->assertOk();
    app(TenantContext::class)->runAs($this->tenant->id, fn () => Device::query()->sole()->forceFill(['revoked_at' => now()])->save());

    $this->postJson('api/v1/auth/login', $this->payload)
        ->assertUnprocessable()
        ->assertJsonPath('errors.device_uuid.0', __('identity.device_revoked'));
});

it('blocks the sixth attempt in a minute, however the phone is typed', function (): void {
    foreach (['01012345678', '+201012345678', '00201012345678', '٠١٠١٢٣٤٥٦٧٨', '010 1234 5678'] as $phone) {
        $this->postJson('api/v1/auth/login', [...$this->payload, 'phone' => $phone, 'password' => 'wrong'])->assertUnprocessable();
    }

    $this->postJson('api/v1/auth/login', $this->payload)->assertTooManyRequests();
});

it('explains missing fields in Arabic', function (): void {
    $this->postJson('api/v1/auth/login')
        ->assertJsonValidationErrors(['phone' => 'لازم تكتب رقم التليفون.', 'password' => 'لازم تكتب الباسورد.', 'device_uuid']);
});
