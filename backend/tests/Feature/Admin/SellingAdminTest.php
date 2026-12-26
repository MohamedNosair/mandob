<?php

declare(strict_types=1);

use App\Modules\Identity\Infrastructure\Models\Device;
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

it('lists an admin among the sellers only after a login on a phone', function (): void {
    ($this->inPanel)('GET', 'sellers')->assertJsonCount(1, 'data')->assertJsonPath('data.0.is_admin', false);
    ($this->handCustody)()->assertUnprocessable()->assertJsonValidationErrors('seller_id');

    ($this->logInOnPhone)();

    $rows = collect(($this->inPanel)('GET', 'sellers')->assertJsonCount(2, 'data')->json('data'))->keyBy('id');
    expect($rows[$this->admin->id]['is_admin'])->toBeTrue();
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
