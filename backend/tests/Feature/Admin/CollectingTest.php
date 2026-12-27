<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Identity\Infrastructure\Models\User;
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
    $this->invoice = $this->company->invoice(['payment_type' => 'deferred', 'paid_minor' => 0]);
    ($this->as)($this->company->token, 'POST', 'sync/invoices', ['invoices' => [$this->invoice]])->assertJsonPath('data.0.status', 'created');
    $this->collect = fn (int $amount, ?string $uuid = null): TestResponse => ($this->admin)('POST', "invoices/{$this->invoice['uuid']}/payments", ['uuid' => $uuid ?? (string) Str::uuid(), 'amount_minor' => $amount]);
    $this->collectOnPhone = fn (string $token, int $amount): TestResponse => ($this->as)($token, 'POST', 'sync/payments', ['payments' => [[
        'uuid' => (string) Str::uuid(), 'invoice_uuid' => $this->invoice['uuid'], 'amount_minor' => $amount, 'business_date' => '2026-12-26', 'collected_at' => '2026-12-26T08:00:00.000Z',
    ]]])->assertOk();
    $this->debtsOn = fn (string $token): array => ($this->as)($token, 'GET', 'route-data')->assertOk()->json('data.open_invoices.*.uuid');
});

describe('an admin collecting', function (): void {
    it("lowers the debt but not the seller's cash", function (): void {
        ($this->collect)(600)->assertCreated();

        $this->assertDatabaseHas('payments', ['collected_by' => $this->world->admin->id, 'device_id' => null, 'amount' => '6.00', 'excess_amount' => '0.00', 'business_date' => '2026-12-26']);
        $this->assertDatabaseHas('invoices', ['uuid' => $this->invoice['uuid'], 'balance_due' => '15.00', 'payment_status' => 'partial']);
        ($this->admin)('GET', "custodies/{$this->company->assignment->id}")->assertJsonPath('data.cash_due_minor', 0);
        ($this->as)($this->company->token, 'GET', 'route-data')->assertJsonPath('data.open_invoices.0.paid_minor', 600);
    });

    it('counts a repeated request once', function (): void {
        $uuid = (string) Str::uuid();
        ($this->collect)(600, $uuid)->assertCreated();
        ($this->collect)(600, $uuid)->assertCreated();

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('invoices', ['uuid' => $this->invoice['uuid'], 'paid_amount' => '6.00']);
    });

    it('refuses more than the customer owes', function (): void {
        ($this->collect)(2101)->assertUnprocessable()->assertJsonPath('errors.amount_minor.0', __('payments.more_than_due'));
        ($this->collect)(0)->assertUnprocessable();
        ($this->collect)(2100)->assertCreated();
        ($this->collect)(1)->assertUnprocessable();

        $this->assertDatabaseCount('payments', 1);
    });

    it('is told when a phone collected the same debt again', function (): void {
        ($this->collect)(2000)->assertCreated();
        ($this->collectOnPhone)($this->company->token, 500)->assertJsonPath('data.0.status', 'created');
        ($this->admin)('GET', "invoices/{$this->invoice['uuid']}")
            ->assertJsonPath('data.review_reasons', ['overpaid'])
            ->assertJsonPath('data.flags.0.details', [['excess_minor' => 400]]);

        ($this->admin)('PUT', "invoices/{$this->invoice['uuid']}/review", ['reasons' => ['overpaid']])->assertOk();
        ($this->collectOnPhone)($this->company->token, 100);
        ($this->admin)('GET', "invoices/{$this->invoice['uuid']}")
            ->assertJsonPath('data.review_reasons', ['overpaid'])
            ->assertJsonPath('data.flags.0.details', [['excess_minor' => 400], ['excess_minor' => 100]]);
    });
});

describe("moving a seller's invoices", function (): void {
    beforeEach(function (): void {
        $this->phone = fn (): array => $this->company->inside(function (): array {
            $seller = User::factory()->create();

            return [$seller, app(Devices::class)->grantAccess($seller->id, (string) Str::uuid(), null)->token];
        });
        [$this->colleague, $this->colleagueToken] = ($this->phone)();
        $this->move = fn (int $from, int $to): TestResponse => ($this->admin)('POST', 'invoice-transfers', ['from_seller_id' => $from, 'to_seller_id' => $to]);
    });

    it('moves the debts to the other phone and keeps who sold', function (): void {
        ($this->admin)('GET', "sellers/{$this->company->seller->id}/open-invoices")->assertOk()
            ->assertJsonPath('data.count', 1)->assertJsonPath('data.balance_minor', 2100)
            ->assertJsonPath('data.phones', [['invoice_prefix' => $this->company->prefix, 'last_seen_at' => '2026-12-26T09:00:00+00:00']]);

        ($this->move)($this->company->seller->id, $this->colleague->id)->assertCreated()->assertJsonPath('data.moved', 1);

        expect(($this->debtsOn)($this->colleagueToken))->toBe([$this->invoice['uuid']])->and(($this->debtsOn)($this->company->token))->toBe([]);
        ($this->admin)('GET', "invoices/{$this->invoice['uuid']}")
            ->assertJsonPath('data.seller_name', $this->company->seller->name)
            ->assertJsonPath('data.collector_name', $this->colleague->name)
            ->assertJsonPath('data.transfers', [['from_name' => $this->company->seller->name, 'to_name' => $this->colleague->name, 'admin_name' => $this->world->admin->name, 'moved_at' => '2026-12-26T09:00:00+00:00']]);
        ($this->collectOnPhone)($this->colleagueToken, 500)->assertJsonPath('data.0.status', 'created');
    });

    it('still accepts money an earlier collector took before the phone knew', function (): void {
        [$third, $thirdToken] = ($this->phone)();
        ($this->move)($this->company->seller->id, $this->colleague->id);
        ($this->move)($this->colleague->id, $third->id)->assertCreated();

        ($this->collectOnPhone)($this->company->token, 100)->assertJsonPath('data.0.status', 'created');
        ($this->collectOnPhone)($this->colleagueToken, 100)->assertJsonPath('data.0.status', 'created');
        ($this->collectOnPhone)($thirdToken, 100)->assertJsonPath('data.0.status', 'created');
        [, $strangerToken] = ($this->phone)();
        ($this->collectOnPhone)($strangerToken, 100)->assertJsonPath('data.0.status', 'rejected');
    });

    it('leaves paid invoices where they are', function (): void {
        ($this->collect)(2100)->assertCreated();

        ($this->move)($this->company->seller->id, $this->colleague->id)->assertUnprocessable()->assertJsonPath('errors.from_seller_id.0', __('invoicing.nothing_to_move'));
        $this->assertDatabaseCount('invoice_transfers', 0);
    });

    it('moves only to another active seller of the company', function (): void {
        $from = $this->company->seller->id;
        $foreign = new AdminWorld()->company->seller;
        $this->world->admin->forceFill(['may_sell' => false])->save();

        ($this->move)($from, $from)->assertUnprocessable()->assertJsonValidationErrorFor('to_seller_id');
        foreach ([$foreign->id, $this->world->admin->id] as $to) {
            ($this->move)($from, $to)->assertUnprocessable()->assertJsonPath('errors.to_seller_id.0', __('invoicing.active_collector'));
        }
        $this->colleague->forceFill(['is_active' => false])->save();
        ($this->move)($from, $this->colleague->id)->assertUnprocessable();
        $this->assertDatabaseCount('invoice_transfers', 0);
    });
});
