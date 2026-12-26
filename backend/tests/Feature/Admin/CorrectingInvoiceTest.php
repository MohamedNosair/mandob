<?php

declare(strict_types=1);

use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Customers\Infrastructure\Models\Customer;
use App\Modules\Stock\Application\SellerCash;
use App\Modules\Stock\Infrastructure\Models\StockAssignment;
use App\Modules\Stock\Infrastructure\Models\StockMovement;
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
    $this->sell = fn (array $changes = []): string => tap($this->company->invoice($changes), fn (array $invoice) => ($this->as)($this->company->token, 'POST', 'sync/invoices', ['invoices' => [$invoice]])->assertJsonPath('data.0.status', 'created'))['uuid'];
    $this->line = fn (int $milli, int $price = 1050): array => ['product_id' => $this->company->product->id, 'quantity_milli' => $milli, 'unit_price_minor' => $price];
    $this->correct = fn (string $uuid, array $changes = []): TestResponse => ($this->admin)('PUT', "invoices/{$uuid}", [
        'reason' => 'الكمية غلط', 'seen_corrections' => 0, 'customer_id' => $this->company->customer->id, 'payment_type' => 'cash', 'down_payment_minor' => 0,
        'items' => [($this->line)(1000)], 'installments' => [], ...$changes,
    ]);
    $this->cash = fn (): int => $this->company->inside(fn (): int => app(SellerCash::class)->dueMinor($this->company->seller->id));
    $this->balance = fn (): float => (float) $this->company->stockBalance();
});

it('ADR 0013: moves the custody and the cash with the invoice, and keeps what it was', function (): void {
    $uuid = ($this->sell)();
    expect([($this->cash)(), ($this->balance)()])->toBe([2100, 3.0]);

    ($this->correct)($uuid)->assertOk();

    expect([($this->cash)(), ($this->balance)()])->toBe([1050, 4.0]);
    ($this->admin)('GET', "invoices/{$uuid}")
        ->assertJsonPath('data.total_minor', 1050)->assertJsonPath('data.balance_minor', 0)->assertJsonPath('data.items.0.quantity_milli', 1000)
        ->assertJsonCount(1, 'data.corrections')
        ->assertJsonPath('data.corrections.0.admin_name', $this->world->admin->name)
        ->assertJsonPath('data.corrections.0.reason', 'الكمية غلط')
        ->assertJsonPath('data.corrections.0.corrected_at', '2026-12-26T09:00:00+00:00')
        ->assertJsonPath('data.corrections.0.total_minor', 2100)
        ->assertJsonPath('data.corrections.0.customer_name', 'سوبر ماركت النور')
        ->assertJsonPath('data.corrections.0.items.0.quantity_milli', 2000);
});

it('changes the customer, the price and the way of paying', function (): void {
    $uuid = ($this->sell)();
    $other = $this->company->inside(fn () => Customer::query()->create(['area_id' => $this->company->customer->area_id, 'name' => 'كشك المحطة']));

    ($this->correct)($uuid, [
        'customer_id' => $other->id, 'payment_type' => 'installments', 'down_payment_minor' => 500, 'items' => [($this->line)(2000, 1000)],
        'installments' => [['due_date' => '2027-02-26', 'amount_minor' => 1000], ['due_date' => '2027-01-26', 'amount_minor' => 500]],
    ])->assertOk();

    ($this->admin)('GET', "invoices/{$uuid}")
        ->assertJsonPath('data.customer_name', 'كشك المحطة')->assertJsonPath('data.balance_minor', 1500)->assertJsonPath('data.payment_status', 'partial')
        ->assertJsonPath('data.installments.*.amount_minor', [500, 1000]);
    expect([($this->cash)(), ($this->balance)()])->toBe([500, 3.0]);
});

it('replaces a product by another the seller holds', function (): void {
    $uuid = ($this->sell)();
    $other = $this->company->inside(function (): Product {
        $product = Product::query()->create(['sku' => 'P9', 'name' => 'سكر', 'unit_price' => '5.00', 'is_active' => true]);
        StockMovement::query()->create(['seller_id' => $this->company->seller->id, 'product_id' => $product->id, 'assignment_id' => $this->company->assignment->id, 'type' => 'assign', 'quantity' => '1.000', 'occurred_at' => now(), 'created_at' => now()]);

        return $product;
    });
    $item = ['product_id' => $other->id, 'unit_price_minor' => 500];

    ($this->correct)($uuid, ['items' => [[...$item, 'quantity_milli' => 2000]]])->assertUnprocessable()->assertJsonPath('errors.items.0', __('invoicing.beyond_custody', ['name' => 'سكر']));
    ($this->correct)($uuid, ['items' => [[...$item, 'quantity_milli' => 1000]]])->assertOk();

    ($this->admin)('GET', "invoices/{$uuid}")->assertJsonPath('data.items.*.product_name', ['سكر'])->assertJsonPath('data.total_minor', 500);
});

it('keeps a settled custody closed and puts the difference in the next settlement', function (): void {
    $uuid = ($this->sell)();
    ($this->admin)('POST', "custodies/{$this->company->assignment->id}/settlement", [
        'cash_expected_minor' => 2100, 'cash_received_minor' => 2100, 'notes' => null,
        'items' => [['product_id' => $this->company->product->id, 'expected_milli' => 3000, 'returned_milli' => 3000]],
    ])->assertSuccessful();

    ($this->correct)($uuid)->assertOk();

    expect([($this->cash)(), ($this->balance)()])->toBe([-1050, 0.0])
        ->and($this->company->inside(fn () => StockAssignment::query()->findOrFail($this->company->assignment->id)->status))->toBe('closed');
});

describe('money collected later', function (): void {
    beforeEach(function (): void {
        $this->uuid = ($this->sell)(['payment_type' => 'deferred', 'paid_minor' => 0]);
        ($this->admin)('POST', "invoices/{$this->uuid}/payments", ['uuid' => (string) Str::uuid(), 'amount_minor' => 1500])->assertCreated();
    });

    it('stays, and covers the new debt', function (): void {
        ($this->correct)($this->uuid, ['payment_type' => 'deferred', 'items' => [($this->line)(3000)]])->assertOk();

        ($this->admin)('GET', "invoices/{$this->uuid}")->assertJsonPath('data.balance_minor', 1650)->assertJsonPath('data.payments.0.amount_minor', 1500);
    });

    it('is never more than the new debt', function (array $changes): void {
        ($this->correct)($this->uuid, $changes)->assertUnprocessable()->assertJsonPath('errors.items.0', __('payments.more_than_new_debt'));

        ($this->admin)('GET', "invoices/{$this->uuid}")->assertJsonPath('data.balance_minor', 600)->assertJsonCount(0, 'data.corrections');
        expect(($this->balance)())->toBe(3.0);
    })->with(['a smaller sale' => [['payment_type' => 'deferred']], 'a cash sale' => [['payment_type' => 'cash']]]);
});

it('refuses what does not add up', function (array $changes, string $field): void {
    $uuid = ($this->sell)();

    ($this->correct)($uuid, $changes)->assertUnprocessable()->assertJsonValidationErrors($field);
    expect([($this->cash)(), ($this->balance)()])->toBe([2100, 3.0]);
})->with([
    'no reason' => [['reason' => ''], 'reason'],
    'no products' => [['items' => []], 'items'],
    'an unknown product' => [['items' => [['product_id' => 999999, 'quantity_milli' => 1000, 'unit_price_minor' => 1]]], 'items'],
    'an unknown customer' => [['customer_id' => 999999], 'customer_id'],
    'a plan that misses money' => [['payment_type' => 'installments', 'installments' => [['due_date' => '2027-01-26', 'amount_minor' => 1]]], 'installments'],
    'installments of a cash sale' => [['installments' => [['due_date' => '2027-01-26', 'amount_minor' => 1050]]], 'installments'],
    'a total the database cannot hold' => [['items' => [['product_id' => 1, 'quantity_milli' => 999999999, 'unit_price_minor' => 999999999]]], 'items'],
]);

it('refuses a second click, an old page and a correction that changes nothing', function (): void {
    $uuid = ($this->sell)();
    ($this->correct)($uuid, ['items' => [($this->line)(2000)]])->assertJsonPath('errors.invoice.0', __('invoicing.nothing_changed'));
    ($this->correct)($uuid)->assertOk();
    ($this->correct)($uuid)->assertJsonPath('errors.invoice.0', __('invoicing.changed'));

    expect(($this->balance)())->toBe(4.0);
});

it('leaves everything as it was when one step fails', function (): void {
    $uuid = ($this->sell)();
    StockMovement::creating(fn () => throw new RuntimeException('disk full'));

    ($this->correct)($uuid)->assertServerError();

    ($this->admin)('GET', "invoices/{$uuid}")->assertJsonPath('data.total_minor', 2100)->assertJsonCount(0, 'data.corrections');
});

it("is closed to sellers and to another company's admin", function (): void {
    $uuid = ($this->sell)();
    $body = ['reason' => 'x', 'seen_corrections' => 0, 'customer_id' => 1, 'payment_type' => 'cash', 'down_payment_minor' => 0, 'items' => [($this->line)(1000)], 'installments' => []];

    ($this->as)($this->company->token, 'PUT', "admin/invoices/{$uuid}", $body)->assertForbidden();
    $other = new AdminWorld;
    ($this->as)($other->token, 'PUT', "admin/invoices/{$uuid}", [...$body, 'items' => [['product_id' => $other->company->product->id, 'quantity_milli' => 1000, 'unit_price_minor' => 1]]])->assertNotFound();
});

it("shows the corrected debt on the seller's phone", function (): void {
    $uuid = ($this->sell)();
    ($this->correct)($uuid, ['payment_type' => 'deferred'])->assertOk();

    ($this->as)($this->company->token, 'GET', 'route-data')->assertOk()->assertJsonPath('data.open_invoices.0.total_minor', 1050);
});
