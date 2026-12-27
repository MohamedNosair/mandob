<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Ports\SecondFactors;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use Illuminate\Testing\TestResponse;
use Tests\Support\AdminWorld;

beforeEach(function (): void {
    $this->logIn = fn (string $phone, string $password, string $code): TestResponse => $this->postJson('api/v1/auth/admin-login', ['phone' => $phone, 'password' => $password, 'tenant_code' => $code]);
});

it('sets up a company and an admin who can log in', function (): void {
    $this->artisan('company:create')
        ->expectsQuestion('Company name', 'النور للتوزيع')
        ->expectsQuestion('Company code, typed at login when the server has several companies', 'el-nour')
        ->assertSuccessful();
    $this->artisan('admin:create')
        ->expectsQuestion('Company code', 'el-nour')->expectsQuestion('Name', 'منى')->expectsQuestion('Phone number', '٠١٠٠٠٠٠٠٠٠١')->expectsQuestion('Password', 'a-long-password')->expectsConfirmation('Does this admin also sell, from a phone?', 'no')
        ->assertSuccessful();

    $this->assertDatabaseHas('users', ['tenant_id' => Tenant::query()->where('slug', 'el-nour')->sole()->id, 'phone' => '+201000000001', 'role' => 'admin', 'may_sell' => false]);
    ($this->logIn)('01000000001', 'a-long-password', 'el-nour')->assertOk();
});

it('refuses a phone that already has an account in the company', function (): void {
    $world = new AdminWorld;

    $this->artisan('admin:create')
        ->expectsQuestion('Company code', $world->company->tenant->slug)->expectsQuestion('Name', 'x')->expectsQuestion('Phone number', $world->company->seller->phone)->expectsQuestion('Password', 'a-long-password')->expectsConfirmation('Does this admin also sell, from a phone?', 'no')
        ->assertFailed();
    $this->assertDatabaseCount('users', 2);
});

it('lets an admin back in who lost the second step, and nobody else', function (): void {
    $world = new AdminWorld;
    $world->company->inside(function () use ($world): void {
        app(SecondFactors::class)->start($world->admin->id, 'secret');
        app(SecondFactors::class)->turnOn($world->admin->id, []);
    });
    $code = $world->company->tenant->slug;
    ($this->logIn)($world->admin->phone, 'secret-for-tests', $code)->assertUnprocessable();

    $this->artisan('admin:reset-second-factor')->expectsQuestion('Company code', $code)->expectsQuestion('Phone number', $world->company->seller->phone)->assertFailed();
    $this->artisan('admin:reset-second-factor')->expectsQuestion('Company code', $code)->expectsQuestion('Phone number', $world->admin->phone)->assertSuccessful();

    ($this->logIn)($world->admin->phone, 'secret-for-tests', $code)->assertOk();
    $this->assertDatabaseCount('personal_access_tokens', 2);
});

it('asks more of an admin password than of a seller one', function (): void {
    $world = new AdminWorld;
    $change = fn (string $new): TestResponse => $this->withToken($world->token)->putJson('api/v1/me/password', ['current_password' => 'secret-for-tests', 'password' => $new]);

    $change('short-one')->assertUnprocessable()->assertJsonValidationErrorFor('password');
    $change('a-longer-password')->assertOk();
});
