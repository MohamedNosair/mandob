<?php

declare(strict_types=1);

use App\Modules\Identity\Infrastructure\Models\Device;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceItem;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceReviewFlag;
use App\Modules\Stock\Infrastructure\Models\StockMovement;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\SellerWorld;

beforeEach(function (): void {
    $this->world = new SellerWorld;
    $this->sync = fn (array ...$invoices): TestResponse => $this->withToken($this->world->token)
        ->postJson('api/v1/sync/invoices', ['invoices' => $invoices]);
});

it('stores an invoice with its lines, location and stock movement', function (): void {
    $invoice = $this->world->invoice();

    ($this->sync)($invoice)
        ->assertOk()
        ->assertJsonPath('data.0.uuid', $invoice['uuid'])
        ->assertJsonPath('data.0.status', 'created')
        ->assertJsonPath('data.0.invoice_number', 'INV-2026-000001')
        ->assertJsonPath('data.0.review_reasons', []);

    $this->assertDatabaseHas('invoices', [
        'uuid' => $invoice['uuid'], 'tenant_id' => $this->world->tenant->id, 'seller_id' => $this->world->seller->id,
        'area_id' => $this->world->customer->area_id, 'total' => '21.00', 'balance_due' => '0.00', 'payment_status' => 'paid',
    ]);
    $this->assertDatabaseHas('invoice_items', ['product_name' => 'منتج 1', 'quantity' => '2.000', 'line_total' => '21.00']);
    $this->assertDatabaseHas('invoice_locations', ['status' => 'captured', 'latitude' => '30.0444196']);
    expect($this->world->stockBalance())->toBe('3.000');
});

it('creates nothing the second time the same batch arrives', function (): void {
    $invoices = [$this->world->invoice(), $this->world->invoice()];
    $first = ($this->sync)(...$invoices)->json('data');
    $second = ($this->sync)(...$invoices)->json('data');

    expect(array_column($second, 'status'))->toBe(['duplicate', 'duplicate'])
        ->and(array_column($second, 'server_id'))->toBe(array_column($first, 'server_id'))
        ->and($this->world->stockBalance())->toBe('1.000');
    $this->assertDatabaseCount('invoices', 2);
});

it('recognizes a retry even after the customer is gone from the request', function (): void {
    $invoice = $this->world->invoice();
    ($this->sync)($invoice);

    ($this->sync)([...$invoice, 'customer_id' => 999999])->assertJsonPath('data.0.status', 'duplicate');
});

it('stores the good invoices of a batch and explains the bad one', function (): void {
    $response = ($this->sync)(
        $this->world->invoice(),
        $this->world->invoice(['total_minor' => 9999, 'paid_minor' => 9999]),
        ['uuid' => 'not-a-uuid'],
        $this->world->invoice(),
    )->assertOk();

    expect(array_column($response->json('data'), 'status'))->toBe(['created', 'rejected', 'rejected', 'created'])
        ->and($response->json('data.1.errors.total_minor.0'))->toBe(__('invoicing.total'))
        ->and($response->json('data.2.uuid'))->toBeNull();
    $this->assertDatabaseCount('invoices', 2);
    $this->assertDatabaseHas('sync_batches', ['received_count' => 4, 'created_count' => 2, 'rejected_count' => 2]);
});

it('leaves nothing behind when one step of an invoice fails, and asks for a retry', function (): void {
    StockMovement::creating(fn () => throw new RuntimeException('disk full'));

    ($this->sync)($this->world->invoice())->assertOk()->assertJsonPath('data.0.status', 'retry');

    foreach (['invoices', 'invoice_items', 'invoice_locations', 'invoice_counters'] as $table) {
        $this->assertDatabaseCount($table, 0);
    }
});

it('accepts an invoice without a location', function (string $status): void {
    ($this->sync)($this->world->invoice(['location' => ['status' => $status]]))->assertJsonPath('data.0.status', 'created');

    $this->assertDatabaseHas('invoice_locations', ['status' => $status, 'latitude' => null, 'longitude' => null, 'captured_at' => null]);
})->with(['unavailable', 'permission_denied', 'timeout']);

it('applies the 50 m accuracy limit itself', function (float $accuracy, string $expected): void {
    $invoice = $this->world->invoice();
    $invoice['location']['accuracy_m'] = $accuracy;
    ($this->sync)($invoice)->assertJsonPath('data.0.status', 'created');

    $this->assertDatabaseHas('invoice_locations', ['status' => $expected, 'latitude' => '30.0444196']);
})->with([[50.0, 'captured'], [50.01, 'low_accuracy']]);

it('rejects data that is wrong', function (Closure $change, string $field): void {
    $result = ($this->sync)($this->world->invoice($change($this->world)))->json('data.0');

    expect($result['status'])->toBe('rejected')->and(array_keys($result['errors']))->toContain($field);

    $this->assertDatabaseCount('invoices', 0);
})->with([
    'unknown customer' => [fn () => ['customer_id' => 999999], 'customer_id'],
    'unknown product' => [fn (SellerWorld $w) => ['items' => [[...$w->item(2000), 'product_id' => 999999]]], 'items'],
    'unknown custody' => [fn () => ['assignment_id' => 999999], 'assignment_id'],
    "another device's number" => [fn () => ['device_number' => 'D99-000001'], 'device_number'],
    'no items' => [fn () => ['items' => []], 'items'],
    'captured without coordinates' => [fn () => ['location' => ['status' => 'captured']], 'location.latitude'],
    'deferred but paid' => [fn () => ['payment_type' => 'deferred'], 'paid_minor'],
]);

it('stores the installment plan', function (): void {
    ($this->sync)($this->world->invoice([
        'payment_type' => 'installments', 'paid_minor' => 100,
        'installments' => [
            ['uuid' => (string) Str::uuid(), 'sequence' => 1, 'due_date' => '2027-01-26', 'amount_minor' => 1000],
            ['uuid' => (string) Str::uuid(), 'sequence' => 2, 'due_date' => '2027-02-26', 'amount_minor' => 1000],
        ],
    ]))->assertJsonPath('data.0.status', 'created');

    $this->assertDatabaseHas('invoices', ['payment_status' => 'partial', 'balance_due' => '20.00']);
    $this->assertDatabaseHas('invoice_installments', ['sequence' => 2, 'due_date' => '2027-02-26', 'amount' => '10.00']);
});

it('ADR 0004 #3: accepts a different price and says so', function (): void {
    ($this->sync)($this->world->invoice(['items' => [$this->world->item(2000, 900)], 'total_minor' => 1800, 'paid_minor' => 1800]))
        ->assertJsonPath('data.0.review_reasons', ['different_price']);

    expect($this->world->inside(fn () => InvoiceReviewFlag::query()->sole()->details))
        ->toEqual([['product_id' => $this->world->product->id, 'sold_minor' => 900, 'catalog_minor' => 1050]])
        ->and($this->world->inside(fn () => InvoiceItem::query()->sole()->unit_price))->toBe('9.00');
});

it('ADR 0004 #4: accepts an invoice larger than the stock and says by how much', function (): void {
    ($this->sync)($this->world->invoice(['items' => [$this->world->item(7000)], 'total_minor' => 7350, 'paid_minor' => 7350]))
        ->assertJsonPath('data.0.review_reasons', ['exceeds_stock']);

    expect($this->world->inside(fn () => InvoiceReviewFlag::query()->sole()->details))
        ->toEqual([['product_id' => $this->world->product->id, 'missing_milli' => 2000]])
        ->and($this->world->stockBalance())->toBe('-2.000');
});

it('ADR 0004 #5: takes the sales of a deactivated seller and flags only the later ones', function (): void {
    $this->world->seller->forceFill(['is_active' => false, 'deactivated_at' => now()->subMinutes(30)])->save();

    $response = ($this->sync)(
        $this->world->invoice(['issued_at' => now()->subHour()->toIso8601String()]),
        $this->world->invoice(['issued_at' => now()->subMinutes(10)->toIso8601String()]),
    );

    expect(array_column($response->json('data'), 'review_reasons'))->toBe([[], ['issued_after_deactivation']]);
    $this->withToken($this->world->token)->getJson('api/v1/me')->assertForbidden();
});

it('ADR 0004 #5: takes nothing from a revoked device', function (): void {
    $this->world->inside(fn () => Device::query()->sole()->forceFill(['revoked_at' => now()])->save());

    ($this->sync)($this->world->invoice())->assertForbidden();
    $this->assertDatabaseCount('invoices', 0);
});

it('ADR 0004 #6: accepts an invoice after the custody closed and keeps the settled balance', function (): void {
    $this->world->assignment->forceFill(['status' => 'closed', 'closed_at' => now()])->save();
    $before = $this->world->stockBalance();

    ($this->sync)($this->world->invoice())->assertJsonPath('data.0.review_reasons', ['arrived_after_custody_closed']);

    expect($this->world->stockBalance())->toBe($before);
    $this->assertDatabaseHas('stock_movements', ['type' => 'sale', 'quantity' => '-2.000']);
    $this->assertDatabaseHas('stock_movements', ['type' => 'adjustment', 'quantity' => '2.000']);
});

it('flags a phone whose clock is ahead', function (): void {
    ($this->sync)($this->world->invoice(['issued_at' => now()->addDay()->toIso8601String()]))
        ->assertJsonPath('data.0.review_reasons', ['device_clock_ahead']);
});

it('stores the moment of the sale in UTC', function (): void {
    ($this->sync)($this->world->invoice(['issued_at' => '2026-04-24T00:30:00+02:00']));

    $this->assertDatabaseHas('invoices', ['issued_at' => '2026-04-23 22:30:00']);
});

it('never touches another company', function (string $field, Closure $foreignId): void {
    $other = new SellerWorld;

    ($this->sync)($this->world->invoice([$field => $foreignId($other)]))->assertJsonPath('data.0.status', 'rejected');
    $this->assertDatabaseCount('invoices', 0);
})->with([
    'customer' => ['customer_id', fn (SellerWorld $other) => $other->customer->id],
    'custody' => ['assignment_id', fn (SellerWorld $other) => $other->assignment->id],
    'product' => ['items', fn (SellerWorld $other) => [$other->item(2000)]],
]);

it("does not reveal another company's invoice when its uuid is reused", function (): void {
    $other = new SellerWorld;
    $theirs = $other->invoice();
    $this->withToken($other->token)->postJson('api/v1/sync/invoices', ['invoices' => [$theirs]])->assertJsonPath('data.0.status', 'created');
    app('auth')->forgetGuards();

    ($this->sync)($this->world->invoice(['uuid' => $theirs['uuid']]))
        ->assertJsonPath('data.0.status', 'rejected')
        ->assertJsonMissingPath('data.0.server_id');
});

it('is for sellers on a device only', function (): void {
    $admin = $this->world->inside(fn () => User::factory()->admin()->create());
    $payload = ['invoices' => [$this->world->invoice()]];

    $this->postJson('api/v1/sync/invoices', $payload)->assertUnauthorized();
    $this->withToken($admin->createToken('x')->plainTextToken)->postJson('api/v1/sync/invoices', $payload)->assertForbidden();
});

it('limits the size of a batch', function (): void {
    ($this->sync)(...array_fill(0, 51, ['uuid' => 'x']))->assertUnprocessable()->assertJsonValidationErrors('invoices');
});

it('keeps stock movements unchangeable', function (): void {
    $this->world->inside(fn () => StockMovement::query()->firstOrFail()->update(['quantity' => '99.000']));
})->throws(LogicException::class);
