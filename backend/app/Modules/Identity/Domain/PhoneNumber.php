<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain;

/** Turns what a person types or pastes (Arabic digits, spaces, invisible direction marks, 010..., 0020...) into one E.164 form. */
final readonly class PhoneNumber
{
    private const array ARABIC_DIGITS = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ];

    private function __construct(public string $e164) {}

    public static function tryFrom(string $input, string $countryCode): ?self
    {
        $compact = (string) preg_replace('/[\s().\p{Cf}-]/u', '', strtr($input, self::ARABIC_DIGITS));

        $e164 = match (true) {
            str_starts_with($compact, '+') => $compact,
            str_starts_with($compact, '00') => '+'.substr($compact, 2),
            str_starts_with($compact, '0') => '+'.$countryCode.substr($compact, 1),
            default => '+'.$compact,
        };

        return preg_match('/^\+[1-9]\d{6,14}$/D', $e164) === 1 ? new self($e164) : null;
    }
}
