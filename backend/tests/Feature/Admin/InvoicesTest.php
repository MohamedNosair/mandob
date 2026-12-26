<?php

declare(strict_types=1);

use App\Modules\Customers\Infrastructure\Models\Area;
use App\Modules\Customers\Infrastructure\Models\Customer;
use App\Modules\Invoicing\Infrastructure\Models\Invoice;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceRefusal;
use App\Modules\Media\Infrastructure\Models\InvoicePhoto;
use Illuminate\Support\Facades\Storage;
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
    $this->sell = fn (array $changes = []): array => tap($this->company->invoice($changes), fn (array $invoice) => ($this->as)($this->company->token, 'POST', 'sync/invoices', ['invoices' => [$invoice]])->assertJsonPath('data.0.status', 'created'));
    $this->sellOnCredit = fn (array $changes = []): array => ($this->sell)(['payment_type' => 'deferred', 'paid_minor' => 0, ...$changes]);
});

describe('the list', function (): void {
    it('shows the newest first, with names, gaps and totals per payment type', function (): void {
        $cash = ($this->sell)();
        $credit = ($this->sellOnCredit)(['items' => [$this->company->item(1000)], 'total_minor' => 1050, 'location' => ['status' => 'timeout']]);

        ($this->admin)('GET', 'invoices')->assertOk()
            ->assertJsonPath('data.*.uuid', [$credit['uuid'], $cash['uuid']])
            ->assertJsonPath('data.0.customer_name', 'سوبر ماركت النور')
            ->assertJsonPath('data.0.seller_name', $this->company->seller->name)
            ->assertJsonPath('data.0.area_name', 'المعادي')
            ->assertJsonPath('data.0.balance_minor', 1050)
            ->assertJsonPath('data.*.location_status', ['timeout', 'captured'])
            ->assertJsonPath('data.*.missing_photos', [2, 0])
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('totals', [
                'cash' => ['count' => 1, 'total_minor' => 2100, 'balance_minor' => 0],
                'deferred' => ['count' => 1, 'total_minor' => 1050, 'balance_minor' => 1050],
            ]);
    });

    it('filters', function (Closure $query, bool $isFound): void {
        $invoice = ($this->sellOnCredit)();

        ($this->admin)('GET', 'invoices?'.http_build_query($query->call($this, $invoice)))->assertOk()->assertJsonCount($isFound ? 1 : 0, 'data');
    })->with([
        'by first day' => [fn (): array => ['from' => '2026-12-26'], true],
        'by a later first day' => [fn (): array => ['from' => '2026-12-27'], false],
        'by last day' => [fn (): array => ['to' => '2026-12-26'], true],
        'by an earlier last day' => [fn (): array => ['to' => '2026-12-25'], false],
        'by seller' => [fn (): array => ['seller_id' => $this->company->seller->id], true],
        'by someone else' => [fn (): array => ['seller_id' => $this->world->admin->id], false],
        'by area' => [fn (): array => ['area_id' => $this->company->customer->area_id], true],
        'by another area' => [fn (): array => ['area_id' => $this->company->customer->area_id + 1], false],
        'by customer' => [fn (): array => ['customer_id' => $this->company->customer->id], true],
        'by another customer' => [fn (): array => ['customer_id' => $this->company->customer->id + 1], false],
        'open ones' => [fn (): array => ['status' => 'open'], true],
        'paid ones' => [fn (): array => ['status' => 'paid'], false],
        'by type' => [fn (): array => ['payment_type' => 'deferred'], true],
        'by another type' => [fn (): array => ['payment_type' => 'cash'], false],
        'to review' => [fn (): array => ['needs_review' => 1], false],
        'by number on the paper' => [fn (array $invoice): array => ['search' => $invoice['device_number']], true],
        'by customer name' => [fn (): array => ['search' => 'النور'], true],
        'by an unknown word' => [fn (): array => ['search' => 'zzz'], false],
        'by a wildcard as plain text' => [fn (): array => ['search' => '%'], false],
    ]);

    it("never shows another company's invoices", function (): void {
        $foreign = ($this->sell)();
        $other = new AdminWorld;

        ($this->as)($other->token, 'GET', 'admin/invoices')->assertOk()->assertJsonCount(0, 'data');
        ($this->as)($other->token, 'GET', "admin/invoices/{$foreign['uuid']}")->assertNotFound();
        ($this->as)($other->token, 'POST', "admin/invoices/{$foreign['uuid']}/payments", ['uuid' => (string) Str::uuid(), 'amount_minor' => 1])->assertNotFound();
        ($this->as)($other->token, 'PUT', "admin/invoices/{$foreign['uuid']}/review", ['reasons' => ['overpaid']])->assertNotFound();
        ($this->as)($other->token, 'GET', "admin/sellers/{$this->company->seller->id}/open-invoices")->assertNotFound();
        ($this->as)($other->token, 'GET', 'admin/map')->assertJsonCount(0, 'data.points');
        ($this->as)($other->token, 'GET', 'admin/debts')->assertJsonCount(0, 'data');
    });
});

describe('one invoice', function (): void {
    it('shows what was sold, paid and still owed', function (): void {
        $invoice = ($this->sell)([
            'payment_type' => 'installments', 'paid_minor' => 100,
            'installments' => [
                ['uuid' => (string) Str::uuid(), 'sequence' => 1, 'due_date' => '2027-01-26', 'amount_minor' => 1500],
                ['uuid' => (string) Str::uuid(), 'sequence' => 2, 'due_date' => '2027-02-26', 'amount_minor' => 500],
            ],
        ]);
        ($this->admin)('POST', "invoices/{$invoice['uuid']}/payments", ['uuid' => $payment = (string) Str::uuid(), 'amount_minor' => 1600])->assertCreated();

        ($this->admin)('GET', "invoices/{$invoice['uuid']}")->assertOk()
            ->assertJsonPath('data.items', [['product_id' => $this->company->product->id, 'product_name' => 'منتج 1', 'quantity_milli' => 2000, 'unit_price_minor' => 1050, 'line_total_minor' => 2100]])
            ->assertJsonPath('data.paid_at_sale_minor', 100)
            ->assertJsonPath('data.balance_minor', 400)
            ->assertJsonPath('data.installments.*.remaining_minor', [0, 400])
            ->assertJsonPath('data.payments', [['uuid' => $payment, 'amount_minor' => 1600, 'excess_minor' => 0, 'collector_name' => $this->world->admin->name, 'collected_at' => '2026-12-26T09:00:00+00:00', 'corrections' => []]])
            ->assertJsonPath('data.location.latitude', 30.0444196)
            ->assertJsonPath('data.photos', []);
    });

    it('links to stored photos only, for a short time', function (): void {
        Storage::fake('s3');
        $invoice = ($this->sellOnCredit)();
        $this->company->inside(function () use ($invoice): void {
            $id = Invoice::query()->where('uuid', $invoice['uuid'])->sole()->id;
            foreach (['paper_invoice' => now(), 'place' => null] as $type => $uploadedAt) {
                InvoicePhoto::query()->create([
                    'uuid' => (string) Str::uuid(), 'invoice_id' => $id, 'type' => $type, 'storage_disk' => 's3', 'object_key' => "photos/{$type}.webp", 'mime' => 'image/webp',
                    'size_bytes' => 1, 'width' => 1, 'height' => 1, 'sha256' => str_repeat('a', 64), 'captured_at' => now(),
                ])->forceFill(['uploaded_at' => $uploadedAt])->save();
            }
        });

        $photos = ($this->admin)('GET', "invoices/{$invoice['uuid']}")->assertOk()->assertJsonCount(1, 'data.photos')->json('data.photos');
        expect($photos[0]['type'])->toBe('paper_invoice')->and($photos[0]['url'])->toContain('photos/paper_invoice.webp')->toContain('expiration='.now()->addMinutes(10)->getTimestamp());
        ($this->admin)('GET', 'invoices')->assertJsonPath('data.0.missing_photos', 1);
    });

    it('keeps who reviewed it, and leaves a reason the admin did not see', function (): void {
        $invoice = ($this->sell)(['items' => [$this->company->item(6000, 1000)], 'total_minor' => 6000, 'paid_minor' => 6000]);
        ($this->admin)('GET', 'invoices?needs_review=1')->assertJsonPath('data.0.review_reasons', ['different_price', 'exceeds_stock']);

        ($this->admin)('PUT', "invoices/{$invoice['uuid']}/review", ['reasons' => ['different_price']])->assertOk();
        ($this->admin)('GET', "invoices/{$invoice['uuid']}")
            ->assertJsonPath('data.review_reasons', ['exceeds_stock'])
            ->assertJsonPath('data.flags.0.reviewer_name', $this->world->admin->name)
            ->assertJsonPath('data.flags.0.reviewed_at', '2026-12-26T09:00:00+00:00')
            ->assertJsonPath('data.flags.1.reviewed_at', null);

        ($this->admin)('PUT', "invoices/{$invoice['uuid']}/review", ['reasons' => ['exceeds_stock']])->assertOk();
        ($this->admin)('GET', 'invoices?needs_review=1')->assertJsonCount(0, 'data');
    });
});

describe('debts', function (): void {
    beforeEach(function (): void {
        $this->installments = fn (array $amountsByDay): array => [
            'payment_type' => 'installments', 'paid_minor' => 0,
            'installments' => array_map(fn (int $index): array => [
                'uuid' => (string) Str::uuid(), 'sequence' => $index + 1, 'due_date' => array_keys($amountsByDay)[$index], 'amount_minor' => array_values($amountsByDay)[$index],
            ], array_keys(array_values($amountsByDay))),
        ];
    });

    it('splits what each customer owes into overdue, due today and later, after payments', function (): void {
        $invoice = ($this->sell)(($this->installments)(['2026-12-27' => 1000, '2026-12-28' => 600, '2026-12-29' => 500]));
        ($this->sellOnCredit)(['items' => [$this->company->item(1000)], 'total_minor' => 1050]);
        ($this->admin)('POST', "invoices/{$invoice['uuid']}/payments", ['uuid' => (string) Str::uuid(), 'amount_minor' => 300]);
        $this->travelTo('2026-12-28 09:00:00');
        $this->world->admin->tokens()->update(['expires_at' => now()->addHour()]);

        ($this->admin)('GET', 'debts')->assertOk()
            ->assertJsonPath('data', [[
                'customer_id' => $this->company->customer->id, 'customer_name' => 'سوبر ماركت النور', 'phone' => null, 'area_name' => 'المعادي',
                'invoice_count' => 2, 'balance_minor' => 2850, 'overdue_minor' => 700, 'due_today_minor' => 600, 'overdue_since' => '2026-12-27',
            ]])
            ->assertJsonPath('totals', ['balance_minor' => 2850, 'overdue_minor' => 700, 'due_today_minor' => 600]);
    });

    it('puts the latest payers first and filters', function (): void {
        [$late, $quiet] = $this->company->inside(function (): array {
            $area = Area::query()->first()->id;

            return [Customer::query()->create(['area_id' => $area, 'name' => 'متأخر']), Customer::query()->create(['area_id' => $area, 'name' => 'هادي'])];
        });
        ($this->sellOnCredit)(['customer_id' => $quiet->id]);
        ($this->sell)(['customer_id' => $late->id, 'items' => [$this->company->item(1000)], 'total_minor' => 1050, ...($this->installments)(['2026-12-27' => 1050])]);
        $this->travelTo('2026-12-28 09:00:00');
        $this->world->admin->tokens()->update(['expires_at' => now()->addHour()]);

        ($this->admin)('GET', 'debts')->assertJsonPath('data.*.customer_name', ['متأخر', 'هادي']);
        ($this->admin)('GET', 'debts?only_overdue=1')->assertJsonPath('data.*.customer_name', ['متأخر'])->assertJsonPath('totals.balance_minor', 1050);
        ($this->admin)('GET', 'debts?search='.urlencode('هادي'))->assertJsonPath('data.*.customer_name', ['هادي']);
        ($this->admin)('GET', "debts?seller_id={$this->company->seller->id}")->assertJsonCount(2, 'data');
        ($this->admin)('GET', "debts?seller_id={$this->world->admin->id}")->assertJsonCount(0, 'data');
        ($this->admin)('GET', 'debts?page=2')->assertJsonCount(0, 'data')->assertJsonPath('meta.last_page', 1);
    });
});

it('puts invoices with a location on the map and counts the others', function (): void {
    $placed = ($this->sell)();
    ($this->sell)(['location' => ['status' => 'permission_denied']]);

    ($this->admin)('GET', 'map?from=2026-12-26')->assertOk()
        ->assertJsonCount(1, 'data.points')
        ->assertJsonPath('data.points.0.uuid', $placed['uuid'])
        ->assertJsonPath('data.points.0.latitude', 30.0444196)
        ->assertJsonPath('data.points.0.longitude', 31.2357116)
        ->assertJsonPath('data.without_location', 1)
        ->assertJsonPath('data.is_cut', false);
    ($this->admin)('GET', 'map?from=2026-12-27')->assertJsonCount(0, 'data.points');
});

describe('ADR 0004 #9: an invoice corrected after a refusal', function (): void {
    beforeEach(function (): void {
        $this->send = fn (array $invoice): TestResponse => ($this->as)($this->company->token, 'POST', 'sync/invoices', ['invoices' => [$invoice]]);
        $this->refused = $this->company->invoice(['customer_id' => 999999, 'customer_name' => 'بقالة الحاج محمود', 'items' => [$this->company->item(3000)], 'total_minor' => 3150, 'paid_minor' => 3150]);
        $this->accepted = [...$this->refused, 'customer_id' => $this->company->customer->id, 'items' => [$this->company->item(2000)], 'total_minor' => 2100, 'paid_minor' => 2100, 'corrected_at' => '2026-12-26T08:50:00+00:00'];
    });

    it('shows the admin what it was, why it was refused and when it changed', function (): void {
        ($this->send)($this->refused)->assertJsonPath('data.0.status', 'rejected');
        ($this->send)($this->accepted)->assertJsonPath('data.0.review_reasons', ['corrected_after_refusal']);

        ($this->admin)('GET', "invoices/{$this->refused['uuid']}")->assertOk()
            ->assertJsonPath('data.corrected_at', '2026-12-26T08:50:00+00:00')
            ->assertJsonPath('data.total_minor', 2100)
            ->assertJsonPath('data.refused_versions', [[
                'refused_at' => '2026-12-26T09:00:00+00:00', 'errors' => [__('invoicing.customer')],
                'customer_id' => 999999, 'customer_name' => 'بقالة الحاج محمود', 'payment_type' => 'cash', 'total_minor' => 3150, 'paid_minor' => 3150,
                'items' => [['product_id' => $this->company->product->id, 'product_name' => 'منتج 1', 'quantity_milli' => 3000, 'unit_price_minor' => 1050]],
            ]]);
    });

    it('is found out even when the phone does not say it was corrected', function (): void {
        ($this->send)($this->refused);
        unset($this->accepted['corrected_at']);

        ($this->send)($this->accepted)->assertJsonPath('data.0.review_reasons', ['corrected_after_refusal']);
    });

    it('keeps one copy of the same refused invoice, as it arrived', function (): void {
        ($this->send)($this->refused);
        ($this->send)($this->refused);

        $this->assertDatabaseCount('invoice_refusals', 1);
        expect($this->company->inside(fn () => InvoiceRefusal::query()->sole()->data))->toEqual($this->refused);
    });

    it('is not marked when it is accepted unchanged', function (): void {
        $custody = $this->company->assignment->seller_id;
        $this->company->inside(fn () => $this->company->assignment->forceFill(['seller_id' => $this->world->admin->id])->save());
        $invoice = $this->company->invoice();
        ($this->send)($invoice)->assertJsonPath('data.0.status', 'rejected');
        $this->company->inside(fn () => $this->company->assignment->forceFill(['seller_id' => $custody])->save());

        ($this->send)($invoice)->assertJsonPath('data.0.status', 'created')->assertJsonPath('data.0.review_reasons', []);
    });

    it('keeps data that cannot be read, and shows the rest of it', function (): void {
        ($this->send)([...$this->refused, 'total_minor' => 'x', 'items' => 'none'])->assertJsonPath('data.0.status', 'rejected');
        ($this->send)($this->accepted)->assertJsonPath('data.0.status', 'created');

        ($this->admin)('GET', "invoices/{$this->refused['uuid']}")->assertOk()
            ->assertJsonPath('data.refused_versions.0.total_minor', null)
            ->assertJsonPath('data.refused_versions.0.items', [])
            ->assertJsonPath('data.refused_versions.0.paid_minor', 3150);
    });

    it('asks the phone to send it again when the copy could not be kept', function (): void {
        InvoiceRefusal::creating(fn () => throw new RuntimeException('disk full'));

        ($this->send)($this->refused)->assertJsonPath('data.0.status', 'retry');
    });
});
