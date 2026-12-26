<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Contracts;

use DateTimeImmutable;

final readonly class SubmittedPayment
{
    public function __construct(
        public string $uuid,
        public string $invoiceUuid,
        public int $amountMinor,
        public string $businessDate,
        public DateTimeImmutable $collectedAt,
    ) {}
}
