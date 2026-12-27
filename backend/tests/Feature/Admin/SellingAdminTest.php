<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Ports\PlatformAccounts;
use App\Modules\Identity\Infrastructure\Models\Device;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\AdminWorld;

beforeEach(function (): void {
    $this->travelTo('2026-12-26 09:00:00');
    $this->world = new AdminWorld;
    $this->company = $this->world->company;
    $this->admin = $this->world->admin;
    $this->call = function (string $token, string $method, string $path, array $data = []): TestResponse {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->json($method, "api/v1/{$path}", $data);
    };
    $this->inPanel = fn (string $method, string $path, array $data = []): TestResponse => ($this->call)($this->world->token, $method, "admin/{$path}", $data);
    $this->logInOnPhone = fn (): array => $this->postJson('api/v1/auth/login', [
        'phone' => $this->admin->phone, 'password' => 'secret-for-tests', 'device_uuid' => (string) Str::uuid(),
    ])->assertOk()->json('data');
    $this->handCustody = fn (): TestResponse => ($this->inPanel)('POST', 'custodies', [
        'seller_id' => $this->admin->id, 'items' => [['product_id' => $this->company->product->id, 'quantity_milli' => 5000]],
    ]);
    $this->sellOnCredit = function (array $phone): array {
        $custody = ($this->call)($phone['token'], 'GET', 'route-data')->assertOk()->json('data.custody.assignment_id');
        $invoice = $this->company->invoice([
            'device_number' => "{$phone['invoice_prefix']}-000001", 'assignment_id' => $custody, 'payment_type' => 'installments', 'paid_minor' => 600,
            'installments' => [['uuid' => (string) Str::uuid(), 'sequence' => 1, 'due_date' => '2027-01-26', 'amount_minor' => 1500]],
        ]);
        ($this->call)($phone['token'], 'POST', 'sync/invoices', ['invoices' => [$invoice]])->assertOk();
        $this->assertDatabaseHas('invoices', ['uuid' => $invoice['uuid'], 'seller_id' => $this->admin->id]);

        return $invoice;
    };
});

it('lets an admin sell from a phone with the same number, and settle like any seller', function (): void {
    $phone = ($this->logInOnPhone)();
    expect($phone['invoice_prefix'])->toBe('D02');
    ($this->handCustody)()->assertCreated();
    $invoice = ($this->sellOnCredit)($phone);

    ($this->call)($phone['token'], 'POST', 'sync/payments', ['payments' => [[
        'uuid' => (string) Str::uuid(), 'invoice_uuid' => $invoice['uuid'], 'amount_minor' => 1000, 'business_date' => '2026-12-26', 'collected_at' => now()->toIso8601String(),
    ]]])->assertOk();

    ($this->inPanel)('GET', 'seller-cash')->assertOk()->assertExactJson(['data' => [[
        'seller_id' => $this->admin->id, 'seller_name' => $this->admin->name,
        'cash_sales_minor' => 0, 'down_payments_minor' => 600, 'collections_minor' => 1000, 'total_minor' => 1600,
    ]]]);
});

it('does not ask a selling admin for money taken in the office', function (): void {
    $phone = ($this->logInOnPhone)();
    ($this->handCustody)()->assertCreated();
    $invoice = ($this->sellOnCredit)($phone);

    ($this->inPanel)('POST', "invoices/{$invoice['uuid']}/payments", ['uuid' => (string) Str::uuid(), 'amount_minor' => 1000])->assertSuccessful();

    $this->assertDatabaseHas('payments', ['collected_by' => $this->admin->id, 'device_id' => null]);
    ($this->inPanel)('GET', 'seller-cash')->assertJsonPath('data.0.collections_minor', 0)->assertJsonPath('data.0.total_minor', 600);
});

it('ADR 0009: gives a custody to an admin chosen to sell before any login on a phone, and the phone then gets it', function (): void {
    $rows = collect(($this->inPanel)('GET', 'sellers')->assertJsonCount(2, 'data')->json('data'))->keyBy('id');
    expect($rows[$this->admin->id])->toMatchArray(['is_admin' => true, 'devices' => []]);

    ($this->handCustody)()->assertCreated();

    $phone = ($this->logInOnPhone)();
    expect(($this->call)($phone['token'], 'GET', 'route-data')->assertOk()->json('data.custody.assignment_id'))->not->toBeNull();
});

it('ADR 0009: keeps an admin who only manages out of the sellers', function (): void {
    $this->admin->forceFill(['may_sell' => false])->save();

    ($this->inPanel)('GET', 'sellers')->assertJsonCount(1, 'data')->assertJsonPath('data.0.is_admin', false);
    ($this->handCustody)()->assertUnprocessable()->assertJsonValidationErrors('seller_id');
});

it("ends a lost phone's access and leaves the panel open", function (): void {
    $phone = ($this->logInOnPhone)();
    $device = $this->company->inside(fn (): Device => Device::query()->where('user_id', $this->admin->id)->sole());

    ($this->inPanel)('DELETE', "devices/{$device->id}")->assertOk();

    ($this->call)($phone['token'], 'GET', 'route-data')->assertUnauthorized();
    ($this->inPanel)('GET', 'sellers')->assertOk();
});

it('does not sell with the token of the panel', function (): void {
    ($this->logInOnPhone)();

    ($this->call)($this->world->token, 'POST', 'sync/invoices', ['invoices' => [$this->company->invoice()]])->assertForbidden();
});

describe('an admin who only manages', function (): void {
    beforeEach(function (): void {
        app(PlatformAccounts::class)->saveSuperAdmin('المنصة', '+201200000000', 'a-long-password');
        $platform = $this->postJson('api/v1/auth/platform-login', ['phone' => '01200000000', 'password' => 'a-long-password'])->json('data.token');
        $this->letSell = fn (bool $maySell, ?int $userId = null, ?int $companyId = null): TestResponse => ($this->call)(
            $platform, 'PUT', 'platform/companies/'.($companyId ?? $this->company->tenant->id).'/admins/'.($userId ?? $this->admin->id).'/selling', ['may_sell' => $maySell],
        );
        $this->phoneLogIn = fn (): TestResponse => $this->postJson('api/v1/auth/login', ['phone' => $this->admin->phone, 'password' => 'secret-for-tests', 'device_uuid' => (string) Str::uuid()]);
        $this->panelLogIn = fn (): TestResponse => $this->postJson('api/v1/auth/admin-login', ['phone' => $this->admin->phone, 'password' => 'secret-for-tests'])->assertOk();
    });

    it('logs in to the panel, which is told so, and not to the seller app, until allowed', function (): void {
        ($this->letSell)(false)->assertOk();
        ($this->panelLogIn)()->assertJsonPath('data.user.may_sell', false);
        ($this->phoneLogIn)()->assertUnprocessable()->assertJsonPath('errors.phone.0', __('identity.not_allowed_here'));

        ($this->letSell)(true)->assertOk();
        ($this->panelLogIn)()->assertJsonPath('data.user.may_sell', true);
        ($this->phoneLogIn)()->assertOk();
    });

    it('hands in what the phone still holds after selling was switched off, and gets nothing new', function (): void {
        $phone = ($this->logInOnPhone)();
        ($this->handCustody)()->assertCreated();
        $custody = ($this->call)($phone['token'], 'GET', 'route-data')->json('data.custody.assignment_id');
        ($this->letSell)(false)->assertOk();

        $invoice = $this->company->invoice(['device_number' => "{$phone['invoice_prefix']}-000001", 'assignment_id' => $custody]);
        ($this->call)($phone['token'], 'POST', 'sync/invoices', ['invoices' => [$invoice]])->assertOk()->assertJsonPath('data.0.status', 'created');
        $this->assertDatabaseMissing('invoice_review_flags', ['reason' => 'issued_after_deactivation']);

        ($this->call)($phone['token'], 'GET', 'route-data')->assertForbidden();
        ($this->handCustody)()->assertUnprocessable()->assertJsonValidationErrorFor('seller_id');
        ($this->inPanel)('GET', 'sellers')->assertOk();
    });

    it('is a choice for the admins of that company only', function (): void {
        ($this->letSell)(false, $this->company->seller->id)->assertNotFound();
        ($this->letSell)(false, null, Tenant::factory()->create()->id)->assertNotFound();
        expect($this->company->inside(fn (): bool => $this->admin->refresh()->may_sell))->toBeTrue();
    });
});
