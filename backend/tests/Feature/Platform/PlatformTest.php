<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Ports\PlatformAccounts;
use App\Modules\Identity\Infrastructure\Models\User;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\AdminWorld;

beforeEach(function (): void {
    $this->travelTo('2026-12-26 09:00:00');
    $this->world = new AdminWorld;
    $this->tenant = $this->world->company->tenant;
    app(PlatformAccounts::class)->saveSuperAdmin('المنصة', '+201200000000', 'a-long-password');
    $this->send = function (string $method, string $path, array $data = [], ?string $token = null): TestResponse {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        return ($token === null ? $this : $this->withToken($token))->json($method, "api/v1/{$path}", $data);
    };
    $this->logIn = fn (string $password = 'a-long-password'): TestResponse => ($this->send)('POST', 'auth/platform-login', ['phone' => '01200000000', 'password' => $password]);
    $this->token = ($this->logIn)()->assertOk()->json('data.token');
    $this->platform = fn (string $method, string $path, array $data = []): TestResponse => ($this->send)($method, "platform/{$path}", $data, $this->token);
    $this->renew = fn (string $endsOn, int $amount = 50000): TestResponse => ($this->platform)('POST', "companies/{$this->tenant->id}/renewals", ['ends_on' => $endsOn, 'amount_minor' => $amount]);
    $this->adminLogIn = fn (): TestResponse => ($this->send)('POST', 'auth/admin-login', ['phone' => $this->world->admin->phone, 'password' => 'secret-for-tests']);
});

it('keeps everyone but the super admin out of every platform route, and the super admin out of the companies', function (): void {
    $routes = collect(app('router')->getRoutes()->getRoutes())->filter(fn (Route $route): bool => preg_match('#^api/v1/(admin|platform)/#', $route->uri()) === 1);

    foreach ($routes as $route) {
        $path = Str::after((string) preg_replace('/\{\w+\}/', '1', $route->uri()), 'api/v1/');
        $isPlatform = str_starts_with($path, 'platform/');
        ($this->send)($route->methods()[0], $path)->assertUnauthorized();

        foreach ($isPlatform ? [$this->world->token, $this->world->company->token] : [$this->token] as $stranger) {
            ($this->send)($route->methods()[0], $path, [], $stranger)->assertForbidden();
        }
    }

    ($this->send)('GET', 'route-data', [], $this->token)->assertForbidden();
});

it('logs in super admins only, ends the session after its time and on logout', function (): void {
    ($this->logIn)('wrong')->assertUnprocessable()->assertJsonPath('errors.phone.0', __('identity.credentials'));
    ($this->send)('POST', 'auth/platform-login', ['phone' => $this->world->admin->phone, 'password' => 'secret-for-tests'])->assertUnprocessable()->assertJsonPath('errors.phone.0', __('identity.credentials'));
    ($this->send)('POST', 'auth/admin-login', ['phone' => '01200000000', 'password' => 'a-long-password'])->assertUnprocessable();

    ($this->platform)('POST', 'logout')->assertOk();
    ($this->platform)('GET', 'companies')->assertUnauthorized();

    $this->token = ($this->logIn)()->json('data.token');
    $this->travel(config('identity.admin_token_hours') * 60 + 1)->minutes();
    ($this->platform)('GET', 'companies')->assertUnauthorized();
});

it('gives a super admin a new password from the console and logs the old sessions out', function (): void {
    $this->artisan('platform:admin')->expectsQuestion('Name', 'المنصة')->expectsQuestion('Phone number', '01200000000')->expectsQuestion('Password', 'another-password')->assertSuccessful();

    ($this->platform)('GET', 'companies')->assertUnauthorized();
    ($this->logIn)()->assertUnprocessable();
    ($this->logIn)('another-password')->assertOk();
    expect(User::query()->withoutGlobalScopes()->whereNull('tenant_id')->count())->toBe(1);
});

it('shows each company with its people and nothing of its sales', function (): void {
    ($this->send)('GET', 'admin/sellers', [], $this->world->token)->assertOk();

    ($this->platform)('GET', 'companies')->assertOk()->assertExactJson(['data' => [[
        'id' => $this->tenant->id, 'name' => $this->tenant->name, 'code' => $this->tenant->slug, 'is_active' => true, 'ends_on' => null, 'days_left' => null, 'renewals' => [],
    ]]]);
    ($this->platform)('GET', 'people')->assertOk()->assertExactJson(['data' => [[
        'company_id' => $this->tenant->id, 'admins' => [['id' => $this->world->admin->id, 'name' => $this->world->admin->name, 'phone' => $this->world->admin->phone, 'may_sell' => true]], 'sellers_count' => 1, 'last_seen_at' => '2026-12-26T09:00:00+00:00',
    ]]]);
});

it('adds a company together with its admin, who logs in with the company code', function (): void {
    $admin = ['name' => 'منى', 'phone' => '01011112222', 'password' => 'a-long-password', 'may_sell' => false];
    $company = ['name' => 'النور', 'code' => 'el-nour', 'ends_on' => '2027-01-26', 'admin' => $admin];
    $id = ($this->platform)('POST', 'companies', $company)->assertCreated()->json('data.id');

    ($this->platform)('GET', 'companies')->assertJsonFragment(['id' => $id, 'days_left' => 31]);
    ($this->send)('POST', 'auth/admin-login', ['phone' => '01011112222', 'password' => 'a-long-password', 'tenant_code' => 'el-nour'])->assertOk();

    ($this->platform)('POST', 'companies', $company)->assertUnprocessable()->assertJsonPath('errors.code.0', __('tenancy.code_taken'));
    ($this->platform)('POST', 'companies', [...$company, 'code' => 'كود'])->assertUnprocessable()->assertJsonPath('errors.code.0', __('tenancy.code_format'));
    ($this->platform)('POST', 'companies', [...$company, 'code' => 'late', 'ends_on' => '2026-12-25'])->assertUnprocessable()->assertJsonPath('errors.ends_on.0', __('tenancy.end_in_past'));
});

it('adds no company without an admin who can log in', function (?array $admin, string $field): void {
    ($this->platform)('POST', 'companies', ['name' => 'النور', 'code' => 'el-nour', 'ends_on' => '2027-01-26', 'admin' => $admin])
        ->assertUnprocessable()->assertJsonValidationErrorFor($field);

    $this->assertDatabaseMissing('tenants', ['slug' => 'el-nour']);
})->with([
    'none' => [null, 'admin'],
    'no name' => [['phone' => '01011112222', 'password' => 'a-long-password', 'may_sell' => false], 'admin.name'],
    'a wrong phone' => [['name' => 'منى', 'phone' => '12', 'password' => 'a-long-password', 'may_sell' => false], 'admin.phone'],
    'no kind of account' => [['name' => 'منى', 'phone' => '01011112222', 'password' => 'a-long-password'], 'admin.may_sell'],
    'a short password' => [['name' => 'منى', 'phone' => '01011112222', 'password' => 'short'], 'admin.password'],
]);

it('takes the company back when its admin cannot be saved', function (): void {
    User::creating(fn () => throw new RuntimeException('no admin'));

    ($this->platform)('POST', 'companies', ['name' => 'النور', 'code' => 'el-nour', 'ends_on' => '2027-01-26', 'admin' => ['name' => 'منى', 'phone' => '01011112222', 'password' => 'a-long-password', 'may_sell' => false]])->assertServerError();

    $this->assertDatabaseMissing('tenants', ['slug' => 'el-nour']);
});

it('adds another admin to a company', function (): void {
    $admin = ['name' => 'منى', 'phone' => '01011112222', 'password' => 'a-long-password', 'may_sell' => false];
    ($this->platform)('POST', "companies/{$this->tenant->id}/admins", [...$admin, 'password' => 'short'])->assertUnprocessable()->assertJsonValidationErrorFor('password');
    ($this->platform)('POST', "companies/{$this->tenant->id}/admins", $admin)->assertCreated();
    ($this->platform)('POST', "companies/{$this->tenant->id}/admins", $admin)->assertUnprocessable()->assertJsonPath('errors.phone.0', __('identity.phone_taken'));
    ($this->platform)('POST', 'companies/999999/admins', $admin)->assertNotFound();
});

it('renews a subscription once per click and keeps what was paid', function (): void {
    ($this->renew)('2027-01-26')->assertOk()->assertJsonPath('data.ends_on', '2027-01-26')->assertJsonPath('data.renewals.0.amount_minor', 50000);
    ($this->renew)('2027-01-26')->assertUnprocessable()->assertJsonPath('errors.ends_on.0', __('tenancy.same_end'));
    ($this->renew)('2027-02-26', 0)->assertOk()->assertJsonPath('data.renewals.*.ends_on', ['2027-02-26', '2027-01-26']);
    ($this->renew)('2026-12-25')->assertUnprocessable()->assertJsonPath('errors.ends_on.0', __('tenancy.end_in_past'));
    ($this->renew)('2027-03-26', -1)->assertUnprocessable();

    $this->assertDatabaseCount('subscription_renewals', 2);
    $this->assertDatabaseHas('subscription_renewals', ['tenant_id' => $this->tenant->id, 'previous_ends_on' => '2027-01-26', 'ends_on' => '2027-02-26']);
});

it('works through the last paid day, then closes until it is renewed', function (): void {
    ($this->renew)('2026-12-26')->assertOk()->assertJsonPath('data.days_left', 0);
    ($this->adminLogIn)()->assertOk();

    $this->travelTo('2026-12-27 00:30:00');
    $this->token = ($this->logIn)()->json('data.token');
    ($this->platform)('GET', 'companies')->assertJsonPath('data.0.days_left', -1);
    ($this->adminLogIn)()->assertUnprocessable()->assertJsonPath('errors.phone.0', __('tenancy.suspended'));
    ($this->send)('GET', 'route-data', [], $this->world->company->token)->assertForbidden()->assertJsonPath('message', __('tenancy.suspended'));

    ($this->renew)('2027-01-26')->assertOk();
    ($this->adminLogIn)()->assertOk();
    ($this->send)('GET', 'route-data', [], $this->world->company->token)->assertOk();
});

it('closes a stopped company but still takes in the sales its phones hold', function (): void {
    ($this->platform)('PUT', "companies/{$this->tenant->id}/status", ['is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);

    ($this->send)('GET', 'admin/sellers', [], $this->world->token)->assertForbidden();
    ($this->send)('GET', 'route-data', [], $this->world->company->token)->assertForbidden();
    ($this->send)('POST', 'sync/invoices', ['invoices' => [$this->world->company->invoice()]], $this->world->company->token)->assertOk()->assertJsonPath('data.0.status', 'created');

    ($this->platform)('PUT', "companies/{$this->tenant->id}/status", ['is_active' => true])->assertOk();
    ($this->send)('GET', 'admin/sellers', [], $this->world->token)->assertOk();
});
