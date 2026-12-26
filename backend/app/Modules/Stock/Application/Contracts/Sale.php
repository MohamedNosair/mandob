<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Contracts;

use DateTimeImmutable;

final readonly class Sale
{
    /** @param array<int, int> $quantitiesMilli keyed by product id */
    public function __construct(
        public int $invoiceId,
        public array $quantitiesMilli,
        public DateTimeImmutable $occurredAt,
    ) {}
}
