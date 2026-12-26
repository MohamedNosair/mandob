<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Invoicing\Application\Contracts\InvoiceBalance;
use App\Modules\Invoicing\Application\Contracts\InvoiceBalances;
use App\Modules\Payments\Infrastructure\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\SellerWorld;

beforeEach(function (): void {
    $this->world = new SellerWorld;
    // 21.00, of which 1.00 was paid and the rest is due in two installments.
    $this->invoice = $this->world->invoice([
        'payment_type' => 'installments', 'paid_minor' => 100,
        'installments' => [
            ['uuid' => (string) Str::uuid(), 'sequence' => 1, 'due_date' => '2027-01-26', 'amount_minor' => 1000],
            ['uuid' => (string) Str::uuid(), 'sequence' => 2, 'due_date' => '2027-02-26', 'amount_minor' => 1000],
        ],
    ]);
    $this->withToken($this->world->token)->postJson('api/v1/sync/invoices', ['invoices' => [$this->invoice]])->assertJsonPath('data.0.status', 'created');
    $this->payment = fn (int $amountMinor, array $overrides = []): array => [
        'uuid' => (string) Str::uuid(), 'invoice_uuid' => $this->invoice['uuid'], 'amount_minor' => $amountMinor,
        'business_date' => '2026-12-26', 'collected_at' => '2026-12-26T10:00:00.000Z', ...$overrides,
    ];
    $this->sync = fn (array ...$payments): TestResponse => $this->postJson('api/v1/sync/payments', ['payments' => $payments]);
});

it('records a payment and lowers what the customer owes', function (): void {
    $payment = ($this->payment)(1000);
    ($this->sync)($payment)->assertOk()->assertExactJson(['data' => [['uuid' => $payment['uuid'], 'status' => 'created']]]);

    $this->assertDatabaseHas('invoices', ['uuid' => $this->invoice['uuid'], 'paid_amount' => '11.00', 'balance_due' => '10.00', 'payment_status' => 'partial']);
    $this->assertDatabaseHas('payments', ['uuid' => $payment['uuid'], 'collected_by' => $this->world->seller->id, 'amount' => '10.00', 'excess_amount' => '0.00']);

    ($this->sync)(($this->payment)(1000));
    $this->assertDatabaseHas('invoices', ['uuid' => $this->invoice['uuid'], 'balance_due' => '0.00', 'payment_status' => 'paid']);
});

it('counts a payment once however often it is sent', function (): void {
    $payment = ($this->payment)(1000);

    ($this->sync)($payment, $payment)->assertJsonPath('data.*.status', ['created', 'duplicate']);
    ($this->sync)($payment)->assertJsonPath('data.0.status', 'duplicate');
    $this->assertDatabaseCount('payments', 1);
    $this->assertDatabaseHas('invoices', ['uuid' => $this->invoice['uuid'], 'paid_amount' => '11.00']);
});

it('keeps money collected above the debt and marks the difference', function (): void {
    ($this->sync)(($this->payment)(1500), ($this->payment)(1500))->assertJsonPath('data.*.status', ['created', 'created']);

    $this->assertDatabaseHas('invoices', ['uuid' => $this->invoice['uuid'], 'paid_amount' => '21.00', 'payment_status' => 'paid']);
    $this->assertDatabaseHas('payments', ['amount' => '15.00', 'excess_amount' => '10.00']);
});

it("lets a seller collect on the seller's own invoices only", function (): void {
    $colleague = $this->world->inside(fn () => app(Devices::class)->grantAccess(User::factory()->create()->id, (string) Str::uuid(), null)->token);

    foreach ([$colleague, new SellerWorld()->token] as $token) {
        $this->app['auth']->forgetGuards();
        $this->withToken($token);
        ($this->sync)(($this->payment)(1000))->assertJsonPath('data.0.status', 'rejected')->assertJsonPath('data.0.errors.invoice_uuid.0', 'الفاتورة مش موجودة أو مش بتاعتك.');
        $this->getJson('api/v1/route-data')->assertJsonPath('data.open_invoices', []);
    }
    $this->assertDatabaseCount('payments', 0);
});

it('records the good payments of a batch and explains the bad ones', function (): void {
    ($this->sync)(($this->payment)(0), ($this->payment)(500), ['uuid' => 'x'], ($this->payment)(100, ['collected_at' => '1970-01-01']))
        ->assertOk()->assertJsonPath('data.*.status', ['rejected', 'created', 'rejected', 'rejected']);
    $this->assertDatabaseCount('payments', 1);
});

it('refuses a payment id already used for another invoice', function (): void {
    $other = $this->world->invoice(['payment_type' => 'deferred', 'paid_minor' => 0]);
    $this->postJson('api/v1/sync/invoices', ['invoices' => [$other]]);
    $payment = ($this->payment)(500);
    ($this->sync)($payment);

    ($this->sync)([...$payment, 'invoice_uuid' => $other['uuid']])->assertJsonPath('data.0.status', 'rejected');
    $this->assertDatabaseHas('invoices', ['uuid' => $other['uuid'], 'paid_amount' => '0.00']);
});

it('records nothing when the balance cannot be updated', function (): void {
    $this->mock(InvoiceBalances::class)->shouldReceive('lock')->andReturnUsing(
        fn () => new InvoiceBalance((int) DB::table('invoices')->value('id'), 2000),
    )->shouldReceive('addPaid')->andThrow(new RuntimeException('lost connection'));

    ($this->sync)(($this->payment)(1000))->assertJsonPath('data.0.status', 'retry');
    expect($this->world->inside(fn () => Payment::query()->count()))->toBe(0);
});

it('still takes the payments of a deactivated seller', function (): void {
    $this->world->inside(fn () => $this->world->seller->forceFill(['is_active' => false])->save());
    $this->app['auth']->forgetGuards();

    ($this->sync)(($this->payment)(1000))->assertJsonPath('data.0.status', 'created');
});

it('gives the seller the unpaid invoices for offline work until they are paid', function (): void {
    $this->world->inside(fn () => $this->world->customer->forceFill(['is_active' => false])->save());
    ($this->sync)(($this->payment)(400));

    $this->getJson('api/v1/route-data')->assertJsonPath('data.open_invoices', [[
        'uuid' => $this->invoice['uuid'], 'device_number' => $this->invoice['device_number'], 'customer_id' => $this->world->customer->id,
        'business_date' => '2026-12-26', 'total_minor' => 2100, 'paid_minor' => 500,
        'installments' => [['due_date' => '2027-01-26', 'amount_minor' => 1000], ['due_date' => '2027-02-26', 'amount_minor' => 1000]],
        'customer_name' => 'سوبر ماركت النور',
    ]]);

    ($this->sync)(($this->payment)(1600));
    $this->getJson('api/v1/route-data')->assertJsonPath('data.open_invoices', []);
});
