<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Identity\Infrastructure\Models\PersonalAccessToken;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\SellerWorld;

beforeEach(function (): void {
    $this->world = new SellerWorld;
    $this->world->inside(fn () => $this->world->seller->fill(['password' => 'old-secret'])->save());
    $this->otherPhone = $this->world->inside(fn () => app(Devices::class)->grantAccess($this->world->seller->id, (string) Str::uuid(), null)->token);
    $this->change = fn (string $current, string $new): TestResponse => $this->withToken($this->world->token)
        ->putJson('api/v1/me/password', ['current_password' => $current, 'password' => $new]);
    $this->logIn = fn (string $password): TestResponse => $this->postJson('api/v1/auth/login', [
        'phone' => $this->world->seller->phone, 'password' => $password, 'device_uuid' => (string) Str::uuid(), 'tenant_code' => $this->world->tenant->slug,
    ]);
    $this->meStatus = function (string $token): int {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->getJson('api/v1/me')->status();
    };
});

it('changes the password, keeps this phone logged in and logs the others out', function (): void {
    $stranger = new SellerWorld;
    ($this->change)('old-secret', 'new-secret')->assertOk();

    expect([($this->meStatus)($this->world->token), ($this->meStatus)($this->otherPhone), ($this->meStatus)($stranger->token)])->toBe([200, 401, 200]);
    ($this->logIn)('old-secret')->assertUnprocessable();
    ($this->logIn)('new-secret')->assertOk();
});

it('changes nothing when the current password is wrong', function (): void {
    ($this->change)('guess', 'new-secret')->assertUnprocessable()->assertJsonValidationErrors(['current_password' => 'الباسورد الحالي غلط.']);

    expect(($this->meStatus)($this->otherPhone))->toBe(200);
    ($this->logIn)('old-secret')->assertOk();
});

it('refuses a short or unchanged password', function (string $new, string $message): void {
    ($this->change)('old-secret', $new)->assertUnprocessable()->assertJsonValidationErrors(['password' => $message]);
})->with([['12345', '6 حروف'], ['old-secret', 'مختلف']]);

it('stops guessing the current password', function (): void {
    foreach (range(1, 5) as $_) {
        ($this->change)('guess', 'new-secret')->assertUnprocessable();
    }

    ($this->change)('old-secret', 'new-secret')->assertTooManyRequests();
});

it('logs out this phone only, even for a deactivated seller', function (): void {
    $this->world->inside(fn () => $this->world->seller->forceFill(['is_active' => false])->save());
    $before = PersonalAccessToken::query()->count();

    $this->withToken($this->world->token)->postJson('api/v1/auth/logout')->assertOk();

    expect(PersonalAccessToken::query()->count())->toBe($before - 1)
        ->and(($this->meStatus)($this->world->token))->toBe(401)
        ->and(($this->meStatus)($this->otherPhone))->toBe(403);
});
