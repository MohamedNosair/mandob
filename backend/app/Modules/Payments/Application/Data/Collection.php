<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Data;

use DateTimeImmutable;

/** Money somebody took from a customer. */
final readonly class Collection
{
    /** @param int|null $deviceId null when an admin collected */
    public function __construct(
        public string $uuid,
        public int $invoiceId,
        public int $collectedBy,
        public ?int $deviceId,
        public int $amountMinor,
        public int $excessMinor,
        public string $businessDate,
        public DateTimeImmutable $collectedAt,
    ) {}
}
