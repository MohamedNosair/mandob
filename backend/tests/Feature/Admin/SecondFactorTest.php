<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Domain\Totp;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\AdminWorld;

/** What an authenticator app does with the secret it was given. */
function appCode(string $base32, int $drift = 0): string
{
    $bits = implode('', array_map(fn (string $c): string => sprintf('%05b', strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567', $c)), str_split($base32)));
    $bytes = implode('', array_map(fn (string $byte): string => chr((int) bindec($byte)), str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8)));

    return Totp::code($bytes, now()->getTimestamp() + $drift);
}

beforeEach(function (): void {
    $this->travelTo('2026-12-26 09:00:00');
    $this->world = new AdminWorld;
    $this->admin = function (string $method, string $path, array $data = [], ?string $token = null): TestResponse {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token ?? $this->world->token)->json($method, "api/v1/admin/{$path}", $data);
    };
    $this->logIn = function (?string $code = null, string $password = 'secret-for-tests'): TestResponse {
        // The per-minute login limit has its own test.
        $this->travel(1)->minutes();

        return $this->flushHeaders()->postJson('api/v1/auth/admin-login', ['phone' => $this->world->admin->phone, 'password' => $password, 'code' => $code]);
    };
    $this->turnOn = function (): array {
        $this->secret = ($this->admin)('POST', 'second-factor', ['current_password' => 'secret-for-tests'])->assertOk()->json('data.secret');

        return ($this->admin)('POST', 'second-factor/confirmation', ['code' => appCode($this->secret)])->assertOk()->json('data.recovery_codes');
    };
});

it('asks for the code at login once it was confirmed', function (): void {
    $uri = ($this->admin)('POST', 'second-factor', ['current_password' => 'secret-for-tests'])->json('data.uri');
    expect($uri)->toStartWith('otpauth://totp/Mandoob%3A%2B')->toContain('issuer=Mandoob');
    ($this->logIn)()->assertOk();

    expect(($this->turnOn)())->toHaveCount(8);
    ($this->admin)('GET', 'second-factor')->assertExactJson(['data' => ['is_on' => true, 'recovery_codes_left' => 8]]);
    ($this->logIn)()->assertUnprocessable()->assertJsonPath('errors.code.0', __('identity.code_needed'));
    ($this->logIn)('000000')->assertUnprocessable()->assertJsonPath('errors.code.0', __('identity.code_wrong'));
    ($this->logIn)(null, 'wrong')->assertUnprocessable()->assertJsonMissingPath('errors.code');
    $this->travel(1)->minutes();
    $arabic = strtr(appCode($this->secret, 60), array_combine(range('0', '9'), mb_str_split('٠١٢٣٤٥٦٧٨٩')));
    ($this->logIn)(mb_substr($arabic, 0, 3).' '.mb_substr($arabic, 3))->assertOk()->assertJsonStructure(['data' => ['token']]);
});

it('asks for the code in the seller app too, so a password alone opens nothing', function (): void {
    ($this->turnOn)();
    $onPhone = function (?string $code): TestResponse {
        $this->travel(1)->minutes();

        return $this->flushHeaders()->postJson('api/v1/auth/login', ['phone' => $this->world->admin->phone, 'password' => 'secret-for-tests', 'device_uuid' => '7f3e8a52-6a0b-4a51-9a53-0d6f3c1d2e4b', 'code' => $code]);
    };

    $onPhone(null)->assertUnprocessable()->assertJsonPath('errors.code.0', __('identity.code_needed'));
    $onPhone(appCode($this->secret, 60))->assertOk();
});

it('accepts a code once', function (): void {
    ($this->turnOn)();
    $code = appCode($this->secret, 60);

    ($this->logIn)($code)->assertOk();
    $this->travel(-1)->minutes();
    ($this->logIn)($code)->assertUnprocessable()->assertJsonPath('errors.code.0', __('identity.code_wrong'));
});

it('lets each recovery code in once', function (): void {
    [$first, $second] = ($this->turnOn)();

    ($this->logIn)(strtolower($first))->assertOk();
    ($this->logIn)($first)->assertUnprocessable();
    ($this->logIn)($second)->assertOk();
    ($this->admin)('GET', 'second-factor')->assertJsonPath('data.recovery_codes_left', 6);
});

it('stops guessing, even with a right code, until the time is over', function (): void {
    ($this->turnOn)();
    foreach (range(1, 5) as $_) {
        ($this->logIn)('000000')->assertJsonPath('errors.code.0', __('identity.code_wrong'));
    }

    ($this->logIn)(appCode($this->secret, 60))->assertUnprocessable()->assertJsonPath('errors.code.0', __('identity.code_locked', ['minutes' => 15]));
    $this->travel(15)->minutes();
    ($this->logIn)(appCode($this->secret, 60))->assertOk();
});

it('ends sessions that were opened with the password alone', function (): void {
    $other = $this->world->company->inside(fn (): string => app(Accounts::class)->issueExpiringToken($this->world->admin->id));
    ($this->turnOn)();

    ($this->admin)('GET', 'second-factor', [], $other)->assertUnauthorized();
    ($this->admin)('GET', 'second-factor')->assertOk();
});

it('needs the password to start, and the password and a code to stop', function (): void {
    ($this->admin)('POST', 'second-factor', ['current_password' => 'wrong'])->assertUnprocessable()->assertJsonValidationErrorFor('current_password');
    ($this->turnOn)();
    ($this->admin)('POST', 'second-factor', ['current_password' => 'secret-for-tests'])->assertUnprocessable()->assertJsonPath('errors.current_password.0', __('identity.code_already_on'));

    $this->travel(1)->minutes();
    ($this->admin)('POST', 'second-factor/removal', ['current_password' => 'wrong', 'code' => appCode($this->secret)])->assertUnprocessable();
    ($this->admin)('POST', 'second-factor/removal', ['current_password' => 'secret-for-tests', 'code' => '000000'])->assertUnprocessable();
    $this->travel(1)->minutes();
    ($this->admin)('POST', 'second-factor/removal', ['current_password' => 'secret-for-tests', 'code' => appCode($this->secret)])->assertOk();

    ($this->logIn)()->assertOk();
    $this->assertDatabaseCount('recovery_codes', 0);
});

it('stores neither the secret nor the recovery codes in a readable form', function (): void {
    $codes = ($this->turnOn)();
    $stored = json_encode([DB::table('second_factors')->get(), DB::table('recovery_codes')->get()]);

    expect($stored)->not->toContain($this->secret)->not->toContain($codes[0]);
});
