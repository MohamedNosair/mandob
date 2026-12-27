<?php

declare(strict_types=1);

use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stock\Infrastructure\Models\StockAssignment;
use Illuminate\Support\Str;
use Tests\Support\SellerWorld;

beforeEach(function (): void {
    $this->world = new SellerWorld;
    $this->fetch = fn (array $headers = []) => $this->withToken($this->world->token)->withHeaders($headers)->getJson('api/v1/route-data');
});

it("gives the seller the company's data and the custody left after synced sales", function (): void {
    new SellerWorld;
    $sale = $this->world->invoice(['issued_at' => '2026-12-26T08:00:00.000Z']);
    $this->withToken($this->world->token)->postJson('api/v1/sync/invoices', ['invoices' => [$sale]]);

    ($this->fetch)()->assertOk()->assertExactJson(['data' => [
        'products' => [['id' => $this->world->product->id, 'sku' => 'P1', 'name' => 'منتج 1', 'unit_price_minor' => 1050]],
        'customers' => [['id' => $this->world->customer->id, 'area_id' => $this->world->customer->area_id, 'name' => 'سوبر ماركت النور', 'phone' => null, 'address' => null]],
        'areas' => [['id' => $this->world->customer->area_id, 'name' => 'المعادي']],
        'custody' => [
            'assignment_id' => $this->world->assignment->id, 'business_date' => '2026-12-26',
            'lines' => [['product_id' => $this->world->product->id, 'assigned_milli' => 5000, 'balance_milli' => 3000]],
        ],
        'open_invoices' => [],
        'latest_invoices' => [[
            'uuid' => $sale['uuid'], 'device_number' => 'D01-000001', 'customer_id' => $this->world->customer->id, 'customer_name' => 'سوبر ماركت النور',
            'business_date' => '2026-12-26', 'issued_at' => '2026-12-26T08:00:00.000Z', 'payment_type' => 'cash', 'total_minor' => 2100, 'paid_minor' => 2100,
        ]],
        'latest_collections' => [],
    ]]);
});

it('ADR 0010: gives a second phone what the seller sold and collected on the first, and nobody else\'s', function (): void {
    $sale = $this->world->invoice(['payment_type' => 'deferred', 'paid_minor' => 0]);
    $payment = ['uuid' => (string) Str::uuid(), 'invoice_uuid' => $sale['uuid'], 'amount_minor' => 500, 'business_date' => '2026-12-26', 'collected_at' => now()->toIso8601String()];
    $this->withToken($this->world->token)->postJson('api/v1/sync/invoices', ['invoices' => [$sale]])->assertOk();
    $this->withToken($this->world->token)->postJson('api/v1/sync/payments', ['payments' => [$payment]])->assertOk();
    [$second, $colleague] = $this->world->inside(fn (): array => [
        app(Devices::class)->grantAccess($this->world->seller->id, (string) Str::uuid(), null)->token,
        app(Devices::class)->grantAccess(User::factory()->create()->id, (string) Str::uuid(), null)->token,
    ]);
    $latest = function (string $token): array {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->getJson('api/v1/route-data')->assertOk()->json('data');
    };

    expect($latest($second)['latest_invoices'][0])->toMatchArray(['uuid' => $sale['uuid'], 'paid_minor' => 0])
        ->and($latest($second)['latest_collections'])->toBe([['uuid' => $payment['uuid'], 'business_date' => '2026-12-26', 'amount_minor' => 500]])
        ->and($latest($colleague))->toMatchArray(['latest_invoices' => [], 'latest_collections' => []]);
});

it('keeps a stopped product on the phone of a seller who still holds it', function (): void {
    $this->world->inside(function (): void {
        $this->world->product->update(['is_active' => false]);
        Product::query()->create(['sku' => 'P2', 'name' => 'منتج 2', 'unit_price' => '1.00', 'is_active' => false]);
    });

    expect(($this->fetch)()->assertOk()->json('data.products.*.id'))->toBe([$this->world->product->id]);
});

it('answers 304 until something changes', function (): void {
    $etag = ($this->fetch)()->headers->get('ETag');

    ($this->fetch)(['If-None-Match' => $etag])->assertStatus(304);

    $this->world->inside(fn () => Product::query()->sole()->update(['unit_price' => '11.00']));
    ($this->fetch)(['If-None-Match' => $etag])->assertOk()->assertJsonPath('data.products.0.unit_price_minor', 1100);
});

it('gives the latest custody that is not closed', function (): void {
    $this->world->inside(fn () => StockAssignment::query()->create([
        'seller_id' => $this->world->seller->id, 'business_date' => '2026-12-27', 'assigned_by' => $this->world->seller->id, 'assigned_at' => now(),
    ])->forceFill(['status' => 'closed', 'closed_at' => now()])->save());

    ($this->fetch)()->assertJsonPath('data.custody.assignment_id', $this->world->assignment->id);

    $this->world->assignment->forceFill(['status' => 'closed', 'closed_at' => now()])->save();
    ($this->fetch)()->assertJsonPath('data.custody', null);
});

it('gives nothing to a deactivated seller', function (): void {
    $this->world->seller->forceFill(['is_active' => false])->save();

    ($this->fetch)()->assertForbidden();
});
