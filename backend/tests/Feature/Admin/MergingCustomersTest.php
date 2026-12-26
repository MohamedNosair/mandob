<?php

declare(strict_types=1);

use App\Modules\Customers\Infrastructure\Models\Customer;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\AdminWorld;

beforeEach(function (): void {
    $this->travelTo('2026-12-26 09:00:00');
    $this->world = new AdminWorld;
    $this->company = $this->world->company;
    $this->kept = $this->company->customer;
    $this->as = function (string $token, string $method, string $path, array $data = []): TestResponse {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->json($method, "api/v1/{$path}", $data);
    };
    $this->admin = fn (string $method, string $path, array $data = []): TestResponse => ($this->as)($this->world->token, $method, "admin/{$path}", $data);
    $this->merge = fn (int $from, int $into): TestResponse => ($this->admin)('POST', "customers/{$from}/merge", ['into_id' => $into]);
    $this->sync = fn (array $invoice): TestResponse => ($this->as)($this->company->token, 'POST', 'sync/invoices', ['invoices' => [$invoice]]);
    $this->customer = fn (string $name, array $more = []): Customer => $this->company->inside(fn (): Customer => Customer::query()->create(['area_id' => $this->kept->area_id, 'name' => $name, ...$more]));

    // The same shop, met again by a seller without internet.
    $this->onPhone = ['uuid' => (string) Str::uuid(), 'name' => 'ماركت النور', 'area_id' => $this->kept->area_id, 'phone' => '0100 123'];
    $this->fromPhone = function (): array {
        $invoice = $this->company->invoice(['new_customer' => $this->onPhone, 'payment_type' => 'deferred', 'paid_minor' => 0]);
        unset($invoice['customer_id']);

        return $invoice;
    };
    $this->first = ($this->fromPhone)();
    $this->duplicateId = ($this->sync)($this->first)->assertJsonPath('data.0.status', 'created')->json('data.0.customer_id');
});

it('moves the invoices and debts to the kept customer and fills what it lacked', function (): void {
    ($this->merge)($this->duplicateId, $this->kept->id)->assertOk();

    ($this->admin)('GET', "invoices/{$this->first['uuid']}")->assertJsonPath('data.customer_name', $this->kept->name);
    ($this->admin)('GET', 'debts')->assertJsonPath('data.*.customer_id', [$this->kept->id]);
    ($this->admin)('GET', 'customers')->assertJsonPath('data.*.id', [$this->kept->id])->assertJsonPath('data.0.phone', '0100 123');
    ($this->as)($this->company->token, 'GET', 'route-data')->assertJsonPath('data.customers.*.id', [$this->kept->id])->assertJsonPath('data.open_invoices.0.customer_name', $this->kept->name);
    $this->assertDatabaseHas('customers', ['id' => $this->duplicateId, 'merged_into_id' => $this->kept->id, 'merged_by' => $this->world->admin->id, 'name' => 'ماركت النور']);
});

it("keeps the kept customer's own phone and address", function (): void {
    $kept = ($this->customer)('النور', ['phone' => '0111', 'address' => 'شارع 9']);

    ($this->merge)($this->duplicateId, $kept->id)->assertOk();

    $this->assertDatabaseHas('customers', ['id' => $kept->id, 'phone' => '0111', 'address' => 'شارع 9']);
});

it('stores late invoices of a phone that does not know about the merge', function (): void {
    ($this->merge)($this->duplicateId, $this->kept->id);

    ($this->sync)(($this->fromPhone)())->assertJsonPath('data.0.status', 'created')->assertJsonPath('data.0.customer_id', $this->kept->id);
    ($this->sync)($this->company->invoice(['customer_id' => $this->duplicateId]))->assertJsonPath('data.0.status', 'created')->assertJsonPath('data.0.customer_id', $this->kept->id);
    ($this->sync)($this->first)->assertJsonPath('data.0.status', 'duplicate')->assertJsonPath('data.0.customer_id', $this->kept->id);
});

it('follows a customer that was merged twice', function (): void {
    $third = ($this->customer)('النور الجديد');
    ($this->merge)($this->duplicateId, $this->kept->id)->assertOk();
    ($this->merge)($this->kept->id, $third->id)->assertOk();

    ($this->sync)($this->company->invoice(['customer_id' => $this->duplicateId]))->assertJsonPath('data.0.customer_id', $third->id);
    $this->assertDatabaseHas('customers', ['id' => $this->duplicateId, 'merged_into_id' => $third->id]);
    ($this->admin)('GET', "invoices/{$this->first['uuid']}")->assertJsonPath('data.customer_id', $third->id);
});

it('refuses to merge with itself, with a merged customer or twice', function (): void {
    ($this->merge)($this->kept->id, $this->kept->id)->assertUnprocessable()->assertJsonValidationErrorFor('into_id');
    ($this->merge)($this->duplicateId, $this->kept->id)->assertOk();

    ($this->merge)($this->duplicateId, $this->kept->id)->assertNotFound();
    ($this->merge)($this->kept->id, $this->duplicateId)->assertUnprocessable()->assertJsonPath('errors.into_id.0', __('customers.kept_not_found'));
    ($this->admin)('PUT', "customers/{$this->duplicateId}", ['name' => 'x', 'area_id' => $this->kept->area_id, 'phone' => null, 'address' => null, 'is_active' => true])->assertNotFound();
});

it("does not reach another company's customers", function (): void {
    $foreign = new AdminWorld()->company->customer;

    ($this->merge)($this->duplicateId, $foreign->id)->assertUnprocessable();
    ($this->merge)($foreign->id, $this->kept->id)->assertNotFound();
    $this->assertDatabaseMissing('customers', ['merged_into_id' => $this->kept->id]);
});
