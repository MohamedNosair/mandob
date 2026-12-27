<?php

declare(strict_types=1);

use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Stock\Infrastructure\Models\StockAssignmentItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\AdminWorld;

beforeEach(function (): void {
    $this->travelTo('2026-12-27 09:00:00');
    $this->world = new AdminWorld;
    $this->company = $this->world->company;
    // SellerWorld holds a custody of 2026-12-26 with 5 units.
    $this->yesterday = $this->company->assignment;
    $this->yesterday->forceFill(['status' => 'closed', 'closed_at' => now()])->save();
    $this->asAdmin = function (string $method, array $data = [], string $query = ''): TestResponse {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->world->token)->json($method, "api/v1/admin/custodies{$query}", $data);
    };
    $this->custody = fn (array $changes = []): array => [
        'seller_id' => $this->company->seller->id,
        'items' => [['product_id' => $this->company->product->id, 'quantity_milli' => 12500]],
        ...$changes,
    ];
    $this->rows = fn (): array => [DB::table('stock_assignments')->count(), DB::table('stock_assignment_items')->count(), DB::table('stock_movements')->count()];
});

it("hands a seller today's goods, which the phone then downloads", function (): void {
    ($this->asAdmin)('POST', ($this->custody)(['notes' => 'كرتونة مفتوحة']))->assertCreated()
        ->assertJsonPath('data.date', '2026-12-27')
        ->assertJsonPath('data.custodies.0.seller_name', $this->company->seller->name)
        ->assertJsonPath('data.custodies.0.notes', 'كرتونة مفتوحة')
        ->assertJsonPath('data.custodies.0.lines.0.product_name', 'منتج 1')
        ->assertJsonPath('data.custodies.0.lines.0.assigned_milli', 12500)
        ->assertJsonPath('data.custodies.0.lines.0.balance_milli', 12500);

    $this->assertDatabaseHas('stock_assignments', ['business_date' => '2026-12-27', 'assigned_by' => $this->world->admin->id, 'status' => 'open']);
    $this->app['auth']->forgetGuards();
    $this->withToken($this->company->token)->getJson('api/v1/route-data')
        ->assertJsonPath('data.custody.business_date', '2026-12-27')->assertJsonPath('data.custody.lines.0.balance_milli', 12500);
});

it('counts the day where the company works, not in UTC', function (): void {
    $this->travelTo('2026-12-27 22:30:00');
    $this->world->admin->tokens()->update(['expires_at' => now()->addHour()]);

    ($this->asAdmin)('POST', ($this->custody)())->assertCreated()->assertJsonPath('data.date', '2026-12-28');
});

it('gives a seller one custody a day and writes nothing the second time', function (): void {
    ($this->asAdmin)('POST', ($this->custody)())->assertCreated();
    $before = ($this->rows)();

    ($this->asAdmin)('POST', ($this->custody)())->assertUnprocessable()->assertJsonPath('errors.seller_id.0', __('stock.already_handed'));
    expect(($this->rows)())->toBe($before);
});

it('wants an earlier custody settled first, so its goods are counted', function (): void {
    $this->yesterday->forceFill(['status' => 'open', 'closed_at' => null])->save();

    ($this->asAdmin)('GET')->assertJsonPath('data.unsettled.0.id', $this->yesterday->id);
    ($this->asAdmin)('POST', ($this->custody)())->assertUnprocessable()->assertJsonPath('errors.seller_id.0', __('stock.settle_first'));
});

it('keeps nothing when writing it fails halfway', function (): void {
    $before = ($this->rows)();
    StockAssignmentItem::created(fn () => throw new RuntimeException('disk full'));

    ($this->asAdmin)('POST', ($this->custody)())->assertServerError();
    expect(($this->rows)())->toBe($before);
});

it('shows what is left after synced sales, on any day', function (): void {
    $this->yesterday->forceFill(['status' => 'open', 'closed_at' => null])->save();
    $this->withToken($this->company->token)->postJson('api/v1/sync/invoices', ['invoices' => [$this->company->invoice()]])->assertOk();

    ($this->asAdmin)('GET', query: '?date=2026-12-26')->assertOk()
        ->assertJsonPath('data.today', '2026-12-27')
        ->assertJsonPath('data.custodies.0.lines.0.assigned_milli', 5000)
        ->assertJsonPath('data.custodies.0.lines.0.sold_milli', 2000)
        ->assertJsonPath('data.custodies.0.lines.0.balance_milli', 3000);
    ($this->asAdmin)('GET')->assertJsonPath('data.custodies', []);
});

it('refuses goods or people that are not available', function (): void {
    $other = (new AdminWorld)->company;
    $this->world->admin->forceFill(['may_sell' => false])->save();
    $stopped = $this->company->inside(fn () => Product::query()->create(['sku' => 'P2', 'name' => 'شاي', 'unit_price' => '1.00', 'is_active' => false]));
    $item = fn (int $id): array => ['items' => [['product_id' => $id, 'quantity_milli' => 1000]]];

    ($this->asAdmin)('POST', ($this->custody)($item($stopped->id)))->assertUnprocessable()->assertJsonPath('errors.items.0', __('stock.product', ['name' => 'شاي']));
    ($this->asAdmin)('POST', ($this->custody)($item($other->product->id)))->assertUnprocessable()->assertJsonValidationErrors('items');

    foreach ([$other->seller->id, $this->world->admin->id] as $id) {
        ($this->asAdmin)('POST', ($this->custody)(['seller_id' => $id]))->assertUnprocessable()->assertJsonValidationErrors('seller_id');
    }

    $this->company->seller->forceFill(['is_active' => false])->save();
    ($this->asAdmin)('POST', ($this->custody)())->assertUnprocessable()->assertJsonValidationErrors('seller_id');
});

it('refuses an empty, repeated or impossible item', function (array $items): void {
    ($this->asAdmin)('POST', ($this->custody)(['items' => $items]))->assertUnprocessable();
})->with([
    'none' => [[]],
    'zero' => [[['product_id' => 1, 'quantity_milli' => 0]]],
    'twice' => [[['product_id' => 1, 'quantity_milli' => 1], ['product_id' => 1, 'quantity_milli' => 1]]],
]);
