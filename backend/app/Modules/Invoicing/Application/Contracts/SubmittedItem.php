<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

final readonly class SubmittedItem
{
    public function __construct(
        public int $productId,
        public int $quantityMilli,
        public int $unitPriceMinor,
        public int $lineTotalMinor,
    ) {}
}
