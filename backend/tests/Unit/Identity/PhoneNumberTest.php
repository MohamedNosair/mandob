<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\PhoneNumber;

it('gives every way of typing a number the same form', function (string $typed): void {
    expect(PhoneNumber::tryFrom($typed, '20')?->e164)->toBe('+201012345678');
})->with(['+201012345678', '00201012345678', '01012345678', '010 1234-5678', '٠١٠١٢٣٤٥٦٧٨', '201012345678', "\u{202A}01012345678\u{202C}", "\u{200E}+201012345678"]);

it('refuses what is not a phone number', function (string $typed): void {
    expect(PhoneNumber::tryFrom($typed, '20'))->toBeNull();
})->with(['', '123', 'abc', '+0101234567', '+2010123456789012']);
