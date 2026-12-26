<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Domain;

final readonly class InvoiceLine
{
    private const int MILLI_PER_UNIT = 1000;

    public function __construct(
        public int $quantityMilli,
        public int $unitPriceMinor,
        public int $lineTotalMinor,
    ) {}

    /** Rounds half up, exactly like the app does. */
    public static function priced(int $quantityMilli, int $unitPriceMinor): self
    {
        $exact = $quantityMilli * $unitPriceMinor;

        return new self($quantityMilli, $unitPriceMinor, intdiv($exact + intdiv(self::MILLI_PER_UNIT, 2), self::MILLI_PER_UNIT));
    }

    public function isPricedCorrectly(): bool
    {
        return $this->lineTotalMinor === self::priced($this->quantityMilli, $this->unitPriceMinor)->lineTotalMinor;
    }
}
