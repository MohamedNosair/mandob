<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Data;

final readonly class NewCustody
{
    /** @param non-empty-array<int, int> $quantitiesMilli keyed by product id */
    public function __construct(
        public int $sellerId,
        public int $adminId,
        public string $businessDate,
        public array $quantitiesMilli,
        public ?string $notes,
    ) {}
}
