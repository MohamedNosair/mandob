<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain;

/** For the day the phone with the authenticator app is lost. Each one works once. */
final class RecoveryCode
{
    /** Without characters that look alike on paper. */
    private const string ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const int LENGTH = 10;

    public static function make(): string
    {
        $characters = array_map(fn (): string => self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)], range(1, self::LENGTH));

        return implode('-', str_split(implode('', $characters), intdiv(self::LENGTH, 2)));
    }

    /** A plain hash is enough: the code is random, not chosen by a person. */
    public static function hash(string $code): string
    {
        return hash('sha256', strtoupper(str_replace('-', '', $code)));
    }
}
