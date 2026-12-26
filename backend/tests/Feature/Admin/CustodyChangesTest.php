<?php

declare(strict_types=1);

use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Stock\Infrastructure\Models\StockAssignment;
use App\Modules\Stock\Infrastructure\Models\StockMovement;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\AdminWorld;

beforeEach(function (): void {
    $this->travelTo('2026-12-26 09:00:00');
    $this->world = new AdminWorld;
    $this->world->admin->tokens()->update(['expires_at' => now()->addWeek()]);
    $this->company = $this->world->company;
    $this->product = $this->company->product->id;
    $this->custody = $this->company->assignment->id;
    $this->asAdmin = function (string $method, string $path = '', array $data = []): TestResponse {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->world->token)->json($method, "api/v1/admin/custodies/{$this->custody}{$path}", $data);
    };
    $this->onPhone = function (string $method, string $path, array $data = []): TestResponse {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->company->token)->json($method, "api/v1/{$path}", $data)->assertOk();
    };
    $this->sell = fn (array $changes = []): array => tap($this->company->invoice($changes), fn (array $invoice) => ($this->onPhone)('POST', 'sync/invoices', ['invoices' => [$invoice]]));
    $this->correct = fn (int $was, int $now, ?int $product = null): TestResponse => ($this->asAdmin)('PUT', '/items', [
        'items' => [['product_id' => $product ?? $this->product, 'was_milli' => $was, 'quantity_milli' => $now]],
    ]);
    $this->settle = fn (int $expected, int $returned, int $cashExpected, int $cashReceived): TestResponse => ($this->asAdmin)('POST', '/settlement', [
        'items' => [['product_id' => $this->product, 'expected_milli' => $expected, 'returned_milli' => $returned]],
        'cash_expected_minor' => $cashExpected, 'cash_received_minor' => $cashReceived, 'notes' => null,
    ]);
});

describe('correcting', function (): void {
    it("adds to today's custody, tells the phone, and keeps who did it and when", function (): void {
        ($this->sell)();
        ($this->correct)(5000, 8000)->assertOk()
            ->assertJsonPath('data.lines.0.assigned_milli', 8000)
            ->assertJsonPath('data.lines.0.balance_milli', 6000)
            ->assertJsonPath('data.changes', [['product_name' => 'منتج 1', 'delta_milli' => 3000, 'admin_name' => $this->world->admin->name, 'changed_at' => '2026-12-26T09:00:00+00:00']]);

        ($this->onPhone)('GET', 'route-data')->assertJsonPath('data.custody.lines.0.assigned_milli', 8000)->assertJsonPath('data.custody.lines.0.balance_milli', 6000);
    });

    it('adds a forgotten product and takes a wrong one back', function (): void {
        $tea = $this->company->inside(fn () => Product::query()->create(['sku' => 'P2', 'name' => 'شاي', 'unit_price' => '1.00'])->id);
        ($this->correct)(0, 4000, $tea)->assertOk()->assertJsonCount(2, 'data.lines');
        ($this->correct)(5000, 0)->assertOk()->assertJsonCount(1, 'data.lines')->assertJsonCount(2, 'data.changes');

        ($this->onPhone)('GET', 'route-data')->assertJsonPath('data.custody.lines.*.product_id', [$tea]);
    });

    it('refuses less than what was already sold', function (): void {
        ($this->sell)();

        ($this->correct)(5000, 1999)->assertUnprocessable()->assertJsonPath('errors.items.0', __('stock.below_sold', ['name' => 'منتج 1']));
        ($this->correct)(5000, 2000)->assertOk();
    });

    it('applies the same correction once, and never over a change the admin has not seen', function (): void {
        ($this->correct)(5000, 8000)->assertOk();
        ($this->correct)(5000, 8000)->assertUnprocessable()->assertJsonPath('errors.custody.0', __('stock.changed'));

        expect($this->company->stockBalance())->toBe('8.000');
    });

    it('changes nothing when one of several items is refused', function (): void {
        ($this->asAdmin)('PUT', '/items', ['items' => [
            ['product_id' => $this->product, 'was_milli' => 5000, 'quantity_milli' => 6000],
            ['product_id' => 999999, 'was_milli' => 0, 'quantity_milli' => 1000],
        ]])->assertUnprocessable();

        expect($this->company->stockBalance())->toBe('5.000');
    });

    it('leaves earlier days, settled custodies and other companies alone', function (): void {
        $this->travelTo('2026-12-27 09:00:00');
        ($this->correct)(5000, 6000)->assertUnprocessable()->assertJsonPath('errors.custody.0', __('stock.not_today'));

        $this->travelTo('2026-12-26 10:00:00');
        ($this->settle)(5000, 5000, 0, 0)->assertOk();
        ($this->correct)(5000, 6000)->assertUnprocessable();

        $this->custody = (new AdminWorld)->company->assignment->id;
        ($this->correct)(5000, 6000)->assertNotFound();
        ($this->settle)(5000, 5000, 0, 0)->assertNotFound();
        ($this->asAdmin)('GET')->assertNotFound();
    });
});

describe('settling', function (): void {
    it('records what came back, what is short and the cash, and takes the custody off the phone', function (): void {
        ($this->sell)();
        ($this->asAdmin)('GET')->assertOk()->assertJsonPath('data.cash_due_minor', 2100)->assertJsonPath('data.is_closed', false);

        ($this->settle)(3000, 2500, 2100, 2000)->assertOk()
            ->assertJsonPath('data.is_closed', true)
            ->assertJsonPath('data.settlement', ['cash_expected_minor' => 2100, 'cash_received_minor' => 2000, 'notes' => null])
            ->assertJsonPath('data.lines.0', ['product_id' => $this->product, 'product_name' => 'منتج 1', 'assigned_milli' => 5000, 'sold_milli' => 2000, 'returned_milli' => 2500, 'short_milli' => 500, 'balance_milli' => 0]);

        ($this->onPhone)('GET', 'route-data')->assertJsonPath('data.custody', null);
    });

    it('settles once', function (): void {
        ($this->settle)(5000, 5000, 0, 0)->assertOk();
        ($this->settle)(5000, 5000, 0, 0)->assertUnprocessable()->assertJsonPath('errors.custody.0', __('stock.closed'));

        expect($this->company->inside(fn () => StockMovement::query()->where('type', 'return')->count()))->toBe(1);
    });

    it('wants the figures looked at again when a sale arrived meanwhile', function (): void {
        ($this->sell)();

        ($this->settle)(5000, 5000, 0, 0)->assertUnprocessable()->assertJsonPath('errors.custody.0', __('stock.changed'));
        ($this->settle)(3000, 3000, 0, 0)->assertUnprocessable();
        ($this->settle)(3000, 3000, 2100, 2100)->assertOk();
    });

    it('counts down payments and collections, and asks for the same money once', function (): void {
        $invoice = ($this->sell)(['payment_type' => 'installments', 'paid_minor' => 600, 'installments' => [['uuid' => (string) Str::uuid(), 'sequence' => 1, 'due_date' => '2027-01-26', 'amount_minor' => 1500]]]);
        ($this->onPhone)('POST', 'sync/payments', ['payments' => [['uuid' => (string) Str::uuid(), 'invoice_uuid' => $invoice['uuid'], 'amount_minor' => 1000, 'business_date' => '2026-12-26', 'collected_at' => now()->toIso8601String()]]]);
        ($this->settle)(3000, 3000, 1600, 1600)->assertOk();

        // A cash sale of the settled custody that reaches the server only now.
        ($this->sell)();
        $this->travelTo('2026-12-27 09:00:00');
        $this->app['auth']->forgetGuards();
        $this->custody = $this->withToken($this->world->token)->postJson('api/v1/admin/custodies', ['seller_id' => $this->company->seller->id, 'items' => [['product_id' => $this->product, 'quantity_milli' => 1000]]])->assertCreated()->json('data.custodies.0.id');

        ($this->asAdmin)('GET')->assertJsonPath('data.cash_due_minor', 2100);
    });
});

it('shows the cash each seller carries, by where it came from, until it is settled', function (): void {
    $cash = function (?string $token = null): TestResponse {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token ?? $this->world->token)->getJson('api/v1/admin/seller-cash')->assertOk();
    };
    $cash()->assertExactJson(['data' => []]);

    ($this->sell)();
    $invoice = ($this->sell)(['payment_type' => 'installments', 'paid_minor' => 600, 'installments' => [['uuid' => (string) Str::uuid(), 'sequence' => 1, 'due_date' => '2027-01-26', 'amount_minor' => 1500]]]);
    ($this->onPhone)('POST', 'sync/payments', ['payments' => [['uuid' => (string) Str::uuid(), 'invoice_uuid' => $invoice['uuid'], 'amount_minor' => 1000, 'business_date' => '2026-12-26', 'collected_at' => now()->toIso8601String()]]]);
    $row = ['seller_id' => $this->company->seller->id, 'seller_name' => $this->company->seller->name];
    $cash()->assertExactJson(['data' => [[...$row, 'cash_sales_minor' => 2100, 'down_payments_minor' => 600, 'collections_minor' => 1000, 'total_minor' => 3700]]]);
    $cash(new AdminWorld()->token)->assertExactJson(['data' => []]);

    ($this->settle)(1000, 1000, 3700, 3700)->assertOk();
    $cash()->assertExactJson(['data' => []]);

    // Reaches the server after the settlement: only this is still to be handed over.
    $this->travel(1)->minutes();
    ($this->sell)();
    $cash()->assertExactJson(['data' => [[...$row, 'cash_sales_minor' => 2100, 'down_payments_minor' => 0, 'collections_minor' => 0, 'total_minor' => 2100]]]);
});

it('lists all custodies of a seller, newest first, and of this company only', function (): void {
    $earlier = $this->company->inside(fn () => StockAssignment::query()->create([
        'seller_id' => $this->company->seller->id, 'business_date' => '2026-12-20', 'assigned_by' => $this->world->admin->id, 'assigned_at' => now(),
    ])->id);
    ($this->settle)(5000, 4000, 0, 0)->assertOk();
    $list = function (int $seller): TestResponse {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->world->token)->getJson("api/v1/admin/sellers/{$seller}/custodies");
    };

    $list($this->company->seller->id)->assertOk()
        ->assertJsonPath('data.*.id', [$this->custody, $earlier])
        ->assertJsonPath('data.0.lines.0.short_milli', 1000)
        ->assertJsonPath('meta', ['current_page' => 1, 'last_page' => 1, 'total' => 2])
        ->assertJsonPath('seller_name', $this->company->seller->name);
    $list(new AdminWorld()->company->seller->id)->assertNotFound();
});
