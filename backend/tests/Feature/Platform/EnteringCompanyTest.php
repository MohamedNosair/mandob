<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Ports\PlatformAccounts;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\AdminWorld;

beforeEach(function (): void {
    $this->travelTo('2026-12-26 09:00:00');
    $this->world = new AdminWorld;
    $this->company = $this->world->company;
    $this->tenant = $this->company->tenant;
    app(PlatformAccounts::class)->saveSuperAdmin('المنصة', '+201200000000', 'a-long-password');
    $this->send = function (string $method, string $path, array $data, string $token): TestResponse {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->json($method, "api/v1/{$path}", $data);
    };
    $this->token = $this->postJson('api/v1/auth/platform-login', ['phone' => '01200000000', 'password' => 'a-long-password'])->json('data.token');
    $this->platform = fn (string $method, string $path, array $data = []): TestResponse => ($this->send)($method, "platform/{$path}", $data, $this->token);
    $this->enter = fn (int $companyId): string => ($this->platform)('POST', "companies/{$companyId}/entry")->assertCreated()->json('data.token');
    $this->inside = ($this->enter)($this->tenant->id);
    $this->panel = fn (string $method, string $path, array $data = []): TestResponse => ($this->send)($method, "admin/{$path}", $data, $this->inside);
    $this->sell = fn (): string => tap($this->company->invoice(), fn (array $invoice) => ($this->send)('POST', 'sync/invoices', ['invoices' => [$invoice]], $this->company->token)->assertJsonPath('data.0.status', 'created'))['uuid'];
});

it('ADR 0014: a super admin manages the sellers and products of the client entered', function (): void {
    ($this->panel)('POST', 'sellers', ['name' => 'سيد', 'phone' => '01055556666', 'password' => 'a-long-password'])->assertCreated();
    ($this->panel)('POST', 'products', ['sku' => 'NEW', 'name' => 'سكر', 'unit_price_minor' => 100, 'is_active' => true, 'restock_at_milli' => null])->assertSuccessful();

    ($this->send)('GET', 'admin/sellers', [], $this->world->token)->assertJsonFragment(['name' => 'سيد']);
    $this->assertDatabaseHas('users', ['phone' => '+201055556666', 'tenant_id' => $this->tenant->id]);
    $this->assertDatabaseHas('products', ['sku' => 'NEW', 'tenant_id' => $this->tenant->id]);
});

it('shows the client the name of the super admin who corrected an invoice', function (): void {
    $uuid = ($this->sell)();
    ($this->panel)('PUT', "invoices/{$uuid}", [
        'reason' => 'الكمية غلط', 'seen_corrections' => 0, 'customer_id' => $this->company->customer->id, 'payment_type' => 'cash', 'down_payment_minor' => 0,
        'items' => [['product_id' => $this->company->product->id, 'quantity_milli' => 1000, 'unit_price_minor' => 1050]], 'installments' => [],
    ])->assertOk();

    ($this->send)('GET', "admin/invoices/{$uuid}", [], $this->world->token)->assertOk()->assertJsonPath('data.corrections.0.admin_name', 'المنصة');
});

it('opens the entered client only, whatever the request asks for', function (): void {
    $uuid = ($this->sell)();
    $other = Tenant::factory()->create();
    $this->inside = ($this->enter)($other->id);

    ($this->panel)('GET', "invoices/{$uuid}")->assertNotFound();
    ($this->panel)('GET', "sellers?tenant_id={$this->tenant->id}", ['tenant_id' => $this->tenant->id])->assertOk()->assertJsonPath('data', []);
    ($this->platform)('POST', 'companies/999999/entry')->assertNotFound();
});

it('keeps the two tokens apart: the platform one opens no company, the entry one no platform route and no phone route', function (): void {
    ($this->send)('GET', 'admin/sellers', [], $this->token)->assertForbidden();

    collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/v1/platform/'))
        ->each(fn (Route $route) => ($this->send)($route->methods()[0], Str::after((string) preg_replace('/\{\w+\}/', '1', $route->uri()), 'api/v1/'), [], $this->inside)->assertForbidden());

    ($this->send)('GET', 'route-data', [], $this->inside)->assertForbidden();
    ($this->send)('POST', 'sync/invoices', ['invoices' => [$this->company->invoice()]], $this->inside)->assertForbidden();
});

it('gives no way in through a company account, even with the column filled', function (): void {
    DB::table('personal_access_tokens')->update(['entered_tenant_id' => Tenant::factory()->create()->id]);

    ($this->send)('GET', 'admin/subscription', [], $this->world->token)->assertOk()->assertJsonPath('data.id', $this->tenant->id);
    ($this->send)('GET', 'admin/sellers', [], $this->company->token)->assertForbidden();
});

it('leaves the super admin account itself alone from inside a client', function (): void {
    ($this->send)('PUT', 'me/password', ['current_password' => 'a-long-password', 'password' => 'another-long-password'], $this->inside)->assertNotFound();
    ($this->panel)('POST', 'second-factor', ['current_password' => 'a-long-password'])->assertNotFound();
});

it('enters a stopped client and one whose subscription ended, while its own admin stays out', function (): void {
    ($this->platform)('PUT', "companies/{$this->tenant->id}/status", ['is_active' => false])->assertOk();

    ($this->panel)('GET', 'sellers')->assertOk();
    ($this->send)('GET', 'admin/sellers', [], $this->world->token)->assertForbidden();
});

it('ends the entry on leaving, after its time and with a new password', function (): void {
    ($this->send)('POST', 'auth/logout', [], $this->inside)->assertOk();
    ($this->panel)('GET', 'sellers')->assertUnauthorized();
    ($this->platform)('GET', 'companies')->assertOk();

    $this->inside = ($this->enter)($this->tenant->id);
    $this->travel(config('identity.admin_token_hours') * 60 + 1)->minutes();
    ($this->panel)('GET', 'sellers')->assertUnauthorized();
    $this->travelBack();

    $this->inside = app(PlatformAccounts::class)->issueEntryToken((int) DB::table('users')->whereNull('tenant_id')->value('id'), $this->tenant->id);
    app(PlatformAccounts::class)->saveSuperAdmin('المنصة', '+201200000000', 'another-password');
    ($this->panel)('GET', 'sellers')->assertUnauthorized();
});

it('shows a client its own subscription and payments, and lets it change neither', function (): void {
    $other = Tenant::factory()->create();
    ($this->platform)('POST', "companies/{$this->tenant->id}/renewals", ['ends_on' => '2027-01-26', 'amount_minor' => 50000])->assertOk();
    ($this->platform)('POST', "companies/{$other->id}/renewals", ['ends_on' => '2027-03-26', 'amount_minor' => 70000])->assertOk();

    ($this->send)('GET', 'admin/subscription', [], $this->world->token)->assertOk()
        ->assertJsonPath('data.ends_on', '2027-01-26')->assertJsonPath('data.days_left', 31)
        ->assertJsonCount(1, 'data.renewals')->assertJsonPath('data.renewals.0.amount_minor', 50000);
    ($this->send)('POST', "platform/companies/{$this->tenant->id}/renewals", ['ends_on' => '2028-01-26', 'amount_minor' => 0], $this->world->token)->assertForbidden();
    ($this->send)('GET', 'admin/subscription', [], $this->company->token)->assertForbidden();
});
