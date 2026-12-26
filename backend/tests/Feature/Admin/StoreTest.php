<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Tests\Support\AdminWorld;

/** The seller of this world already took 5 pieces, before anyone counted the store. */
beforeEach(function (): void {
    $this->travelTo('2026-12-26 09:00:00');
    $this->world = new AdminWorld;
    $this->world->admin->tokens()->update(['expires_at' => now()->addWeek()]);
    $this->company = $this->world->company;
    $this->product = $this->company->product->id;
    $this->asAdmin = function (string $method, string $path, array $data = []): TestResponse {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->world->token)->json($method, "api/v1/admin/{$path}", $data);
    };
    $this->count = fn (?int $was, int $now): TestResponse => ($this->asAdmin)('PUT', "store/{$this->product}", ['was_milli' => $was, 'quantity_milli' => $now]);
    $this->left = fn (): ?int => ($this->asAdmin)('GET', 'store')->assertOk()->json('data.0.balance_milli');
});

it('starts from the count the admin types, whatever sellers took before', function (): void {
    expect(($this->left)())->toBeNull();
    ($this->count)(null, 100000)->assertOk()->assertExactJson(['data' => [['product_id' => $this->product, 'balance_milli' => 100000]]]);
    ($this->count)(100000, 130000)->assertOk();

    expect(($this->left)())->toBe(130000);
    $this->assertDatabaseHas('store_entries', ['product_id' => $this->product, 'quantity' => 30, 'created_by' => $this->world->admin->id]);
});

it('goes down when a custody is handed over or raised, and up by what comes back only', function (): void {
    ($this->count)(null, 100000)->assertOk();
    $custody = "custodies/{$this->company->assignment->id}";
    ($this->asAdmin)('PUT', "{$custody}/items", ['items' => [['product_id' => $this->product, 'was_milli' => 5000, 'quantity_milli' => 8000]]])->assertOk();
    expect(($this->left)())->toBe(97000);

    $this->app['auth']->forgetGuards();
    $this->withToken($this->company->token)->postJson('api/v1/sync/invoices', ['invoices' => [$this->company->invoice()]])->assertOk();
    expect(($this->left)())->toBe(97000);

    // 8 taken, 2 sold, 5 back, 1 missing.
    ($this->asAdmin)('POST', "{$custody}/settlement", ['items' => [['product_id' => $this->product, 'expected_milli' => 6000, 'returned_milli' => 5000]], 'cash_expected_minor' => 2100, 'cash_received_minor' => 2100, 'notes' => null])->assertOk();
    expect(($this->left)())->toBe(102000);

    $this->travelTo('2026-12-27 09:00:00');
    ($this->asAdmin)('POST', 'custodies', ['seller_id' => $this->company->seller->id, 'items' => [['product_id' => $this->product, 'quantity_milli' => 110000]]])->assertCreated();
    expect(($this->left)())->toBe(-8000);
});

it('applies the same count once, and never over a change the admin has not seen', function (): void {
    ($this->count)(null, 100000)->assertOk();
    ($this->count)(null, 100000)->assertUnprocessable()->assertJsonPath('errors.quantity_milli.0', __('stock.store_changed'));
    ($this->count)(100000, 100000)->assertOk();

    expect(($this->left)())->toBe(100000);
});

it('refuses a negative count, an unknown product and one of another company', function (): void {
    ($this->count)(null, -1)->assertUnprocessable();
    $this->product = 999999;
    ($this->count)(null, 1000)->assertNotFound();
    $this->product = new AdminWorld()->company->product->id;
    ($this->count)(null, 1000)->assertNotFound();

    $this->assertDatabaseCount('store_entries', 0);
});

it('keeps how low a product may get', function (): void {
    $product = ['sku' => 'P1', 'name' => 'منتج 1', 'unit_price_minor' => 1050, 'is_active' => true];

    ($this->asAdmin)('PUT', "products/{$this->product}", [...$product, 'restock_at_milli' => 20000])->assertOk()->assertJsonPath('data.restock_at_milli', 20000);
    ($this->asAdmin)('PUT', "products/{$this->product}", [...$product, 'restock_at_milli' => null])->assertOk()->assertJsonPath('data.restock_at_milli', null);
    ($this->asAdmin)('PUT', "products/{$this->product}", [...$product, 'restock_at_milli' => -1])->assertUnprocessable();
});
