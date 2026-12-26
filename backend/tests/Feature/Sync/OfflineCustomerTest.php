<?php

declare(strict_types=1);

use App\Modules\Customers\Infrastructure\Models\Customer;
use App\Modules\Stock\Infrastructure\Models\StockMovement;
use Illuminate\Support\Str;
use Tests\Support\SellerWorld;

beforeEach(function (): void {
    $this->world = new SellerWorld;
    $this->newCustomer = ['uuid' => (string) Str::uuid(), 'name' => 'محل جديد', 'area_id' => $this->world->customer->area_id, 'phone' => '0100 123'];
    $this->invoice = function (array $overrides = []): array {
        $invoice = $this->world->invoice(['new_customer' => $this->newCustomer, ...$overrides]);
        unset($invoice['customer_id']);

        return $invoice;
    };
    $this->sync = fn (array ...$invoices) => $this->withToken($this->world->token)->postJson('api/v1/sync/invoices', ['invoices' => $invoices]);
});

it('registers a customer met offline once, however many invoices carry it, and marks it for review', function (): void {
    $results = ($this->sync)(($this->invoice)(), ($this->invoice)())->json('data');
    $customer = $this->world->inside(fn () => Customer::query()->where('uuid', $this->newCustomer['uuid'])->sole());

    expect(array_column($results, 'status'))->toBe(['created', 'created'])
        ->and(array_column($results, 'customer_id'))->toBe([$customer->id, $customer->id])
        ->and($customer->needs_review)->toBeTrue();
    $this->assertDatabaseHas('customers', ['id' => $customer->id, 'registered_by' => $this->world->seller->id, 'phone' => '0100 123']);
});

it('does not keep the customer when its invoice cannot be stored', function (): void {
    StockMovement::creating(fn () => throw new RuntimeException('disk full'));

    ($this->sync)(($this->invoice)())->assertJsonPath('data.0.status', 'retry');
    $this->assertDatabaseMissing('customers', ['uuid' => $this->newCustomer['uuid']]);
});

it("refuses an area that is not the company's", function (): void {
    $other = new SellerWorld;
    $this->newCustomer['area_id'] = $other->customer->area_id;

    ($this->sync)(($this->invoice)())->assertJsonPath('data.0.status', 'rejected');
    $this->assertDatabaseMissing('customers', ['uuid' => $this->newCustomer['uuid']]);
});

it('needs a known customer or a new one, not both and not neither', function (): void {
    $neither = $this->world->invoice();
    unset($neither['customer_id']);
    $both = $this->world->invoice(['new_customer' => $this->newCustomer]);

    expect(array_column(($this->sync)($neither, $both)->json('data'), 'status'))->toBe(['rejected', 'rejected']);
});
