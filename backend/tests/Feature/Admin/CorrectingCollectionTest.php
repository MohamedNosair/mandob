<?php

declare(strict_types=1);

use App\Modules\Stock\Application\SellerCash;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\AdminWorld;

beforeEach(function (): void {
    $this->travelTo('2026-12-26 09:00:00');
    $this->world = new AdminWorld;
    $this->company = $this->world->company;
    $this->as = function (string $token, string $method, string $path, array $data = []): TestResponse {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->json($method, "api/v1/{$path}", $data);
    };
    $this->admin = fn (string $method, string $path, array $data = []): TestResponse => ($this->as)($this->world->token, $method, "admin/{$path}", $data);
    // Total 21.00, nothing paid.
    $this->invoice = $this->company->invoice(['payment_type' => 'deferred', 'paid_minor' => 0]);
    ($this->as)($this->company->token, 'POST', 'sync/invoices', ['invoices' => [$this->invoice]])->assertJsonPath('data.0.status', 'created');
    $this->collectOnPhone = function (int $amount): array {
        $payment = ['uuid' => (string) Str::uuid(), 'invoice_uuid' => $this->invoice['uuid'], 'amount_minor' => $amount, 'business_date' => '2026-12-26', 'collected_at' => '2026-12-26T08:00:00.000Z'];
        ($this->as)($this->company->token, 'POST', 'sync/payments', ['payments' => [$payment]])->assertJsonPath('data.0.status', 'created');

        return $payment;
    };
    $this->correct = fn (array $payment, int $was, int $amount, string $reason = 'typed one zero too many'): TestResponse => ($this->admin)('POST', "invoices/{$this->invoice['uuid']}/payments/{$payment['uuid']}/corrections", ['was_minor' => $was, 'amount_minor' => $amount, 'reason' => $reason]);
    $this->cashDue = fn (): int => ($this->admin)('GET', "custodies/{$this->company->assignment->id}")->json('data.cash_due_minor');
});

it("gives the debt back and lowers the seller's cash without touching the payment", function (): void {
    $payment = ($this->collectOnPhone)(1500);
    expect(($this->cashDue)())->toBe(1500);

    ($this->correct)($payment, 1500, 150)->assertCreated();

    expect(($this->cashDue)())->toBe(150);
    $this->assertDatabaseHas('payments', ['uuid' => $payment['uuid'], 'amount' => '15.00']);
    $this->assertDatabaseHas('invoices', ['uuid' => $this->invoice['uuid'], 'balance_due' => '19.50', 'payment_status' => 'partial']);
    ($this->admin)('GET', "invoices/{$this->invoice['uuid']}")
        ->assertJsonPath('data.payments.0.amount_minor', 150)
        ->assertJsonPath('data.payments.0.corrections', [[
            'change_minor' => -1350, 'reason' => 'typed one zero too many', 'admin_name' => $this->world->admin->name, 'corrected_at' => '2026-12-26T09:00:00+00:00',
        ]]);
    ($this->as)($this->company->token, 'GET', 'route-data')->assertJsonPath('data.open_invoices.0.paid_minor', 150);
});

it('cancels a payment that never happened, also when the phone sends it again', function (): void {
    $payment = ($this->collectOnPhone)(2100);

    ($this->correct)($payment, 2100, 0)->assertCreated();
    ($this->as)($this->company->token, 'POST', 'sync/payments', ['payments' => [$payment]])->assertJsonPath('data.0.status', 'duplicate');

    $this->assertDatabaseHas('invoices', ['uuid' => $this->invoice['uuid'], 'balance_due' => '21.00', 'payment_status' => 'unpaid']);
    expect(($this->cashDue)())->toBe(0);
});

it('raises an amount up to the debt and not above it', function (): void {
    $payment = ($this->collectOnPhone)(500);

    ($this->correct)($payment, 500, 2101)->assertUnprocessable()->assertJsonPath('errors.amount_minor.0', __('payments.more_than_due'));
    ($this->correct)($payment, 500, 2100)->assertCreated();

    $this->assertDatabaseHas('invoices', ['uuid' => $this->invoice['uuid'], 'balance_due' => '0.00', 'payment_status' => 'paid']);
});

it('lets money above the debt cover what the correction opens again', function (): void {
    $wrong = ($this->collectOnPhone)(2100);
    ($this->collectOnPhone)(500);

    ($this->correct)($wrong, 2100, 1700)->assertCreated();

    $this->assertDatabaseHas('invoices', ['uuid' => $this->invoice['uuid'], 'balance_due' => '0.00']);
    ($this->admin)('GET', "invoices/{$this->invoice['uuid']}")
        ->assertJsonPath('data.payments.*.excess_minor', [0, 100])
        ->assertJsonPath('data.payments.1.corrections', []);
    expect(($this->cashDue)())->toBe(2200);
});

it('refuses a correction of an amount that is no longer there', function (): void {
    $payment = ($this->collectOnPhone)(500);
    ($this->correct)($payment, 500, 50)->assertCreated();

    ($this->correct)($payment, 500, 50)->assertUnprocessable()->assertJsonPath('errors.amount_minor.0', __('payments.changed'));
    $this->assertDatabaseCount('payment_corrections', 1);
    ($this->correct)($payment, 50, 60)->assertCreated();
});

it('gives the seller back at the next settlement what the last one asked too much', function (): void {
    $payment = ($this->collectOnPhone)(1500);
    $lines = ($this->admin)('GET', "custodies/{$this->company->assignment->id}")->json('data.lines');
    ($this->admin)('POST', "custodies/{$this->company->assignment->id}/settlement", [
        'items' => array_map(fn (array $line): array => ['product_id' => $line['product_id'], 'expected_milli' => $line['balance_milli'], 'returned_milli' => $line['balance_milli']], $lines),
        'cash_expected_minor' => 1500, 'cash_received_minor' => 150,
    ])->assertSuccessful();

    ($this->correct)($payment, 1500, 150)->assertCreated();

    $this->assertDatabaseHas('stock_assignments', ['id' => $this->company->assignment->id, 'cash_expected' => '15.00']);
    $due = $this->company->inside(fn (): int => app(SellerCash::class)->dueMinor($this->company->seller->id));
    expect($due)->toBe(-1350);
});

it('needs a reason and a payment of this invoice and company', function (): void {
    $payment = ($this->collectOnPhone)(500);
    ($this->correct)($payment, 500, 50, '')->assertUnprocessable()->assertJsonValidationErrorFor('reason');
    ($this->correct)($payment, 500, 500)->assertUnprocessable()->assertJsonValidationErrorFor('amount_minor');
    ($this->correct)($payment, 500, -1)->assertUnprocessable();
    ($this->correct)(['uuid' => (string) Str::uuid()], 500, 50)->assertNotFound();

    ($this->as)(new AdminWorld()->token, 'POST', "admin/invoices/{$this->invoice['uuid']}/payments/{$payment['uuid']}/corrections", ['was_minor' => 500, 'amount_minor' => 50, 'reason' => 'x'])->assertNotFound();
    $this->assertDatabaseCount('payment_corrections', 0);
});
