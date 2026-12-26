<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\RecoveryCode;
use App\Modules\Identity\Domain\Totp;

// The SHA-1 examples of RFC 6238, appendix B, cut to 6 digits.
it('makes the codes of the standard', function (int $time, string $code): void {
    expect(Totp::code('12345678901234567890', $time))->toBe($code);
})->with([[59, '287082'], [1111111109, '081804'], [1111111111, '050471'], [1234567890, '005924'], [2000000000, '279037'], [20000000000, '353130']]);

it('accepts the neighbouring steps and no others', function (int $drift, ?int $step): void {
    $code = Totp::code('12345678901234567890', 3000 + $drift);

    expect(Totp::stepOf($code, '12345678901234567890', 3000))->toBe($step);
})->with([[-60, null], [-30, 99], [0, 100], [30, 101], [60, null]]);

// RFC 4648, section 10.
it('writes the secret in base32', function (): void {
    expect(array_map(Totp::base32(...), ['f', 'fo', 'foo', 'foobar']))->toBe(['MY', 'MZXQ', 'MZXW6', 'MZXW6YTBOI']);
});

it('reads a recovery code however it is typed', function (): void {
    $code = RecoveryCode::make();

    expect($code)->toMatch('/^[A-Z2-9]{5}-[A-Z2-9]{5}$/')->and(RecoveryCode::hash(strtolower(str_replace('-', '', $code))))->toBe(RecoveryCode::hash($code));
});
