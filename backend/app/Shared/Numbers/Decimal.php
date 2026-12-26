<?php

declare(strict_types=1);

namespace App\Shared\Numbers;

/** Converts between the integers used by the app and the exact DECIMAL strings used by the database. */
final class Decimal
{
    private const int MONEY_SCALE = 2;

    private const int QUANTITY_SCALE = 3;

    public static function money(int $minor): string
    {
        return bcdiv((string) $minor, '100', self::MONEY_SCALE);
    }

    public static function minor(string $money): int
    {
        return (int) bcmul($money, '100', 0);
    }

    public static function quantity(int $milli): string
    {
        return bcdiv((string) $milli, '1000', self::QUANTITY_SCALE);
    }

    public static function milli(string $quantity): int
    {
        return (int) bcmul($quantity, '1000', 0);
    }
}
