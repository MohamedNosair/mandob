<?php

declare(strict_types=1);

use App\Modules\Identity\Infrastructure\Models\Device;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\AdminWorld;

beforeEach(function (): void {
    $this->world = new AdminWorld;
    // Only manages, so the list holds the seller alone.
    $this->world->admin->forceFill(['may_sell' => false])->save();
    $this->seller = $this->world->company->seller;
    $this->asAdmin = function (string $method, string $path, array $data = []): TestResponse {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->world->token)->json($method, "api/v1/admin/{$path}", $data);
    };
    $this->logIn = fn (string $phone, string $password): TestResponse => $this->postJson('api/v1/auth/login', [
        'phone' => $phone, 'password' => $password, 'device_uuid' => (string) Str::uuid(), 'tenant_code' => $this->world->company->tenant->slug,
    ]);
    $this->phoneStatus = function (): int {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->world->company->token)->postJson('api/v1/sync/invoices', ['invoices' => [$this->world->company->invoice()]])->status();
    };
});

it("lists this company's sellers with their phones", function (): void {
    new AdminWorld;

    ($this->asAdmin)('GET', 'sellers')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->seller->id)
        ->assertJsonPath('data.0.devices.0.invoice_prefix', 'D01')
        ->assertJsonPath('data.0.devices.0.is_revoked', false)
        ->assertJsonMissingPath('data.0.password');
});

it('adds a seller who can then log in', function (): void {
    ($this->asAdmin)('POST', 'sellers', ['name' => 'منى', 'phone' => '٠١٠ ٩٩٩٩ ٨٨٨٨', 'password' => '123456', 'role' => 'admin'])
        ->assertCreated()->assertJsonPath('data.phone', '+201099998888')->assertJsonPath('data.is_active', true);

    $this->assertDatabaseHas('users', ['phone' => '+201099998888', 'role' => 'seller', 'created_by' => $this->world->admin->id, 'tenant_id' => $this->world->company->tenant->id]);
    ($this->logIn)('01099998888', '123456')->assertOk();
});

it('refuses a phone that is taken in this company, however it is typed', function (): void {
    $local = '0'.substr($this->seller->phone, 3);

    ($this->asAdmin)('POST', 'sellers', ['name' => 'x', 'phone' => $local, 'password' => '123456'])
        ->assertUnprocessable()->assertJsonPath('errors.phone.0', __('identity.phone_taken'));
    ($this->asAdmin)('PUT', "sellers/{$this->seller->id}", ['name' => 'اسم جديد', 'phone' => $this->world->admin->phone])
        ->assertUnprocessable()->assertJsonValidationErrors('phone');
    ($this->asAdmin)('PUT', "sellers/{$this->seller->id}", ['name' => 'اسم جديد', 'phone' => $local])->assertOk()->assertJsonPath('data.name', 'اسم جديد');
});

it('refuses missing data and a short password', function (): void {
    ($this->asAdmin)('POST', 'sellers', ['phone' => 'abc', 'password' => '123'])->assertUnprocessable()->assertJsonValidationErrors(['name', 'phone', 'password']);
});

it('deactivates a seller, whose phone may still hand in its sales', function (): void {
    $this->freezeSecond();
    ($this->asAdmin)('PUT', "sellers/{$this->seller->id}/status", ['is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);
    $since = $this->seller->refresh()->deactivated_at;

    $this->travel(5)->minutes();
    ($this->asAdmin)('PUT', "sellers/{$this->seller->id}/status", ['is_active' => false])->assertOk();

    expect($since)->not->toBeNull()->and($this->seller->refresh()->deactivated_at->equalTo($since))->toBeTrue()
        ->and(($this->phoneStatus)())->toBe(200);
    ($this->logIn)($this->seller->phone, 'secret-for-tests')->assertUnprocessable();

    ($this->asAdmin)('PUT', "sellers/{$this->seller->id}/status", ['is_active' => true])->assertOk();
    expect($this->seller->refresh()->deactivated_at)->toBeNull();
    ($this->logIn)($this->seller->phone, 'secret-for-tests')->assertOk();
});

it('resets a password and logs the phone out until the seller uses the new one', function (): void {
    ($this->asAdmin)('PUT', "sellers/{$this->seller->id}/password", ['password' => 'new-one'])->assertOk();

    expect(($this->phoneStatus)())->toBe(401);
    ($this->logIn)($this->seller->phone, 'secret-for-tests')->assertUnprocessable();
    ($this->logIn)($this->seller->phone, 'new-one')->assertOk();
});

it('does not log out a deactivated seller, who could not log in again to hand in sales', function (): void {
    $this->seller->forceFill(['is_active' => false, 'deactivated_at' => now()])->save();

    ($this->asAdmin)('PUT', "sellers/{$this->seller->id}/password", ['password' => 'new-one'])
        ->assertUnprocessable()->assertJsonPath('errors.password.0', __('identity.activate_first'));
    expect(($this->phoneStatus)())->toBe(200);
});

it('revokes a lost phone for good', function (): void {
    $device = $this->world->company->inside(fn () => Device::query()->sole());
    ($this->asAdmin)('DELETE', "devices/{$device->id}")->assertOk();
    ($this->asAdmin)('DELETE', "devices/{$device->id}")->assertOk();

    expect(($this->phoneStatus)())->toBe(401);
    $this->postJson('api/v1/auth/login', ['phone' => $this->seller->phone, 'password' => 'secret-for-tests', 'device_uuid' => $device->device_uuid])
        ->assertUnprocessable()->assertJsonValidationErrors('device_uuid');
    ($this->asAdmin)('GET', 'sellers')->assertJsonPath('data.0.devices.0.is_revoked', true);
});

it("answers 404 for another company's seller and phone, and for an admin", function (): void {
    $other = new AdminWorld;
    $device = $other->company->inside(fn () => Device::query()->sole());

    foreach ([$other->company->seller->id, $this->world->admin->id] as $id) {
        ($this->asAdmin)('PUT', "sellers/{$id}", ['name' => 'x', 'phone' => '01055555555'])->assertNotFound();
        ($this->asAdmin)('PUT', "sellers/{$id}/status", ['is_active' => false])->assertNotFound();
        ($this->asAdmin)('PUT', "sellers/{$id}/password", ['password' => 'new-one'])->assertNotFound();
    }

    ($this->asAdmin)('DELETE', "devices/{$device->id}")->assertNotFound();
    expect($other->company->inside(fn () => Device::query()->sole())->revoked_at)->toBeNull();
});
