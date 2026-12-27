<?php

declare(strict_types=1);

use App\Modules\Customers\Infrastructure\Models\Area;
use App\Modules\Customers\Infrastructure\Models\Customer;
use Illuminate\Testing\TestResponse;
use Tests\Support\AdminWorld;

beforeEach(function (): void {
    $this->world = new AdminWorld;
    $this->company = $this->world->company;
    $this->asAdmin = fn (string $method, string $path, array $data = []): TestResponse => $this->withToken($this->world->token)->json($method, "api/v1/admin/{$path}", $data);
    $this->product = fn (array $changes = []): array => ['sku' => 'P9', 'name' => 'زيت', 'unit_price_minor' => 7250, 'is_active' => true, ...$changes];
    $this->customer = fn (array $changes = []): array => ['name' => 'كشك المحطة', 'area_id' => $this->company->customer->area_id, 'phone' => null, 'address' => null, 'is_active' => true, ...$changes];
});

it('adds and edits products, and phones get the new price', function (): void {
    $id = ($this->asAdmin)('POST', 'products', ($this->product)())->assertCreated()->assertJsonPath('data.unit_price_minor', 7250)->json('data.id');
    ($this->asAdmin)('PUT', "products/{$id}", ($this->product)(['unit_price_minor' => 7999]))->assertOk();
    ($this->asAdmin)('GET', 'products')->assertJsonCount(2, 'data');

    $this->assertDatabaseHas('products', ['id' => $id, 'unit_price' => '79.99', 'tenant_id' => $this->company->tenant->id]);
    $this->app['auth']->forgetGuards();
    $this->withToken($this->company->token)->getJson('api/v1/route-data')->assertJsonPath('data.products.1.unit_price_minor', 7999);
});

it('refuses a product code that is taken in this company only', function (): void {
    ($this->asAdmin)('POST', 'products', ($this->product)(['sku' => 'p1']))->assertUnprocessable()->assertJsonPath('errors.sku.0', __('catalog.sku_taken'));

    new AdminWorld;
    ($this->asAdmin)('POST', 'products', ($this->product)())->assertCreated();
});

it('takes any number of products without a code, and sends them to phones', function (): void {
    ($this->asAdmin)('POST', 'products', ($this->product)(['sku' => '']))->assertCreated()->assertJsonPath('data.sku', null);
    $id = ($this->asAdmin)('POST', 'products', ($this->product)(['sku' => null, 'name' => 'سكر']))->assertCreated()->json('data.id');
    ($this->asAdmin)('PUT', "products/{$id}", ($this->product)(['sku' => 'P1']))->assertUnprocessable()->assertJsonPath('errors.sku.0', __('catalog.sku_taken'));

    $this->app['auth']->forgetGuards();
    $this->withToken($this->company->token)->getJson('api/v1/route-data')->assertJsonCount(3, 'data.products')->assertJsonPath('data.products.1.sku', null);
});

it('refuses a price that is not a positive whole number of piastres', function (mixed $price): void {
    ($this->asAdmin)('POST', 'products', ($this->product)(['unit_price_minor' => $price]))->assertUnprocessable()->assertJsonValidationErrors('unit_price_minor');
})->with([0, -1, 10.5, '12.50', null, 1_000_000_000_000]);

it('adds and renames areas, each name once', function (): void {
    $id = ($this->asAdmin)('POST', 'areas', ['name' => 'حلوان'])->assertCreated()->json('data.id');

    ($this->asAdmin)('PUT', "areas/{$id}", ['name' => 'المعادي'])->assertUnprocessable()->assertJsonPath('errors.name.0', __('customers.area_taken'));
    ($this->asAdmin)('PUT', "areas/{$id}", ['name' => 'حلوان البلد'])->assertOk();
    expect(($this->asAdmin)('GET', 'areas')->json('data.*.name'))->toEqualCanonicalizing(['المعادي', 'حلوان البلد']);
});

it('adds and stops customers', function (): void {
    $id = ($this->asAdmin)('POST', 'customers', ($this->customer)(['phone' => '0100']))->assertCreated()->assertJsonPath('data.needs_review', false)->json('data.id');
    ($this->asAdmin)('PUT', "customers/{$id}", ($this->customer)(['is_active' => false]))->assertOk();

    $this->app['auth']->forgetGuards();
    $this->withToken($this->company->token)->getJson('api/v1/route-data')->assertJsonCount(1, 'data.customers');
});

it('searches and filters customers, and treats % as a plain character', function (): void {
    ($this->asAdmin)('POST', 'customers', ($this->customer)(['address' => 'شارع 9']));
    $names = fn (string $query): array => ($this->asAdmin)('GET', "customers?{$query}")->assertOk()->json('data.*.name');

    expect($names(''))->toHaveCount(2)
        ->and($names('search='.urlencode('كشك')))->toBe(['كشك المحطة'])
        ->and($names('search='.urlencode('شارع 9')))->toBe(['كشك المحطة'])
        ->and($names('search=%25'))->toBe([])
        ->and($names('area_id=0'))->toBe([]);
});

it('splits a long list into pages', function (): void {
    $this->company->inside(fn () => collect(range(1, 55))->each(fn (int $n) => Customer::query()->create(['area_id' => $this->company->customer->area_id, 'name' => "عميل {$n}"])));

    ($this->asAdmin)('GET', 'customers')->assertJsonCount(50, 'data')->assertJsonPath('meta.total', 56)->assertJsonPath('meta.last_page', 2);
    ($this->asAdmin)('GET', 'customers?page=2')->assertJsonCount(6, 'data');
});

it('clears the review mark of a customer registered on the road once the admin saves it', function (): void {
    $this->company->customer->forceFill(['needs_review' => true])->save();
    ($this->asAdmin)('GET', 'customers?needs_review=1')->assertJsonCount(1, 'data');

    ($this->asAdmin)('PUT', "customers/{$this->company->customer->id}", ($this->customer)())->assertOk()->assertJsonPath('data.needs_review', false);
    ($this->asAdmin)('GET', 'customers?needs_review=1')->assertJsonCount(0, 'data');
});

it("neither shows nor changes another company's data", function (): void {
    $other = (new AdminWorld)->company;
    $foreignArea = $other->inside(fn () => Area::query()->sole()->id);

    ($this->asAdmin)('PUT', "products/{$other->product->id}", ($this->product)())->assertNotFound();
    ($this->asAdmin)('PUT', "areas/{$foreignArea}", ['name' => 'x'])->assertNotFound();
    ($this->asAdmin)('PUT', "customers/{$other->customer->id}", ($this->customer)())->assertNotFound();
    ($this->asAdmin)('POST', 'customers', ($this->customer)(['area_id' => $foreignArea]))->assertUnprocessable()->assertJsonValidationErrors('area_id');
    ($this->asAdmin)('GET', 'products')->assertJsonCount(1, 'data');
    ($this->asAdmin)('GET', 'customers')->assertJsonCount(1, 'data');
});

it('finds a customer however the letters are typed', function (): void {
    ($this->asAdmin)('POST', 'customers', ($this->customer)(['name' => 'Nile Shop', 'phone' => '0100']))->assertCreated();

    expect(($this->asAdmin)('GET', 'customers?search=nILE')->assertOk()->json('data.*.name'))->toBe(['Nile Shop']);
});
