<?php

declare(strict_types=1);

use App\Modules\Customers\Infrastructure\Models\Area;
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

it('adds an area the seller typed once, with the address, however many customers name it', function (): void {
    $typed = fn (string $area): array => ['new_customer' => ['uuid' => (string) Str::uuid(), 'name' => 'محل', 'area_id' => null, 'area_name' => $area, 'phone' => null, 'address' => '5 شارع النصر، الدور الأول']];

    $results = ($this->sync)(($this->invoice)($typed('دار السلام')), ($this->invoice)($typed(' دار  السلام ')), ($this->invoice)($typed('المعادي')))->json('data');
    $customers = $this->world->inside(fn () => Customer::query()->whereNotNull('uuid')->orderBy('id')->get());
    $areas = $this->world->inside(fn () => Area::query()->pluck('id', 'name'));

    expect(array_column($results, 'status'))->toBe(['created', 'created', 'created'])
        ->and($areas->keys()->sort()->values()->all())->toBe(['المعادي', 'دار السلام'])
        ->and($customers->pluck('area_id')->all())->toBe([$areas['دار السلام'], $areas['دار السلام'], $areas['المعادي']])
        ->and($customers->pluck('address')->unique()->all())->toBe(['5 شارع النصر، الدور الأول']);
});

it('does not keep a typed area when its invoice cannot be stored', function (): void {
    StockMovement::creating(fn () => throw new RuntimeException('disk full'));
    $this->newCustomer = [...$this->newCustomer, 'area_id' => null, 'area_name' => 'دار السلام'];

    ($this->sync)(($this->invoice)())->assertJsonPath('data.0.status', 'retry');
    $this->assertDatabaseMissing('areas', ['name' => 'دار السلام']);
});

it('needs an area id or an area name, not both and not neither', function (array $area): void {
    $this->newCustomer = [...$this->newCustomer, ...$area];

    ($this->sync)(($this->invoice)())->assertJsonPath('data.0.status', 'rejected');
})->with([
    'both' => [['area_name' => 'دار السلام']],
    'neither' => [['area_id' => null]],
    'an empty name' => [['area_id' => null, 'area_name' => '  ']],
]);

it('needs a known customer or a new one, not both and not neither', function (): void {
    $neither = $this->world->invoice();
    unset($neither['customer_id']);
    $both = $this->world->invoice(['new_customer' => $this->newCustomer]);

    expect(array_column(($this->sync)($neither, $both)->json('data'), 'status'))->toBe(['rejected', 'rejected']);
});
