<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Data;

use DateTimeImmutable;

final readonly class CustodyChange
{
    public function __construct(
        public int $productId,
        public int $deltaMilli,
        public int $adminId,
        public DateTimeImmutable $changedAt,
    ) {}
}
