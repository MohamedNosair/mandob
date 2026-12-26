<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Identity\Infrastructure\Models\Device;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\AdminWorld;

beforeEach(function (): void {
    $this->travelTo('2026-12-26 09:00:00');
    $this->world = new AdminWorld;
    $this->company = $this->world->company;
    $this->second = $this->company->inside(fn () => app(Devices::class)->grantAccess($this->company->seller->id, (string) Str::uuid(), null));
    $this->as = function (string $token): static {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    };
    // The seller holds 5 units.
    $this->sell = fn (string $token, string $number, int $milli): TestResponse => ($this->as)($token)->postJson('api/v1/sync/invoices', ['invoices' => [
        $this->company->invoice(['device_number' => $number, 'items' => [$this->company->item($milli)], 'total_minor' => $milli * 1050 / 1000, 'paid_minor' => $milli * 1050 / 1000]),
    ]]);
});

it('ADR 0010: two phones work at once, and only the sale above the shared custody is marked', function (): void {
    ($this->sell)($this->company->token, "{$this->company->prefix}-000001", 4000)->assertJsonPath('data.0.status', 'created')->assertJsonPath('data.0.review_reasons', []);
    ($this->sell)($this->second->token, "{$this->second->invoicePrefix}-000001", 3000)->assertJsonPath('data.0.status', 'created')->assertJsonPath('data.0.review_reasons', ['exceeds_stock']);

    expect($this->second->invoicePrefix)->not->toBe($this->company->prefix)->and($this->company->stockBalance())->toBe('-2.000');
});

it('ADR 0010: a phone that syncs is offered only what the other phone left', function (): void {
    ($this->sell)($this->company->token, "{$this->company->prefix}-000001", 4000);

    ($this->as)($this->second->token)->getJson('api/v1/route-data')->assertJsonPath('data.custody.lines.0.balance_milli', 1000);
});

it('ADR 0010: the admin sees each phone, so one that synced does not hide one that did not', function (): void {
    // The second phone logged in at 09:00 and did nothing since.
    $this->travelTo('2026-12-26 18:00:00');
    ($this->as)($this->company->token)->getJson('api/v1/route-data')->assertOk();
    $custody = "api/v1/admin/custodies/{$this->company->assignment->id}";
    $late = ['invoice_prefix' => $this->second->invoicePrefix, 'last_seen_at' => '2026-12-26T09:00:00+00:00'];

    ($this->as)($this->world->token)->getJson($custody)->assertOk()
        ->assertJsonPath('data.seller_phones', [['invoice_prefix' => $this->company->prefix, 'last_seen_at' => '2026-12-26T18:00:00+00:00'], $late]);

    $this->company->inside(fn () => Device::query()->orderBy('number')->firstOrFail()->forceFill(['revoked_at' => now()])->save());
    ($this->as)($this->world->token)->getJson($custody)->assertJsonPath('data.seller_phones', [$late]);
});

it('ADR 0010: keeps showing a phone that logged out', function (): void {
    ($this->as)($this->second->token)->postJson('api/v1/auth/logout')->assertSuccessful();

    ($this->as)($this->world->token)->getJson("api/v1/admin/custodies/{$this->company->assignment->id}")
        ->assertJsonPath('data.seller_phones.1', ['invoice_prefix' => $this->second->invoicePrefix, 'last_seen_at' => null]);
});
