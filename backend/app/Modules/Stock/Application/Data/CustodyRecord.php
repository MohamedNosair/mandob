<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Data;

final readonly class CustodyRecord
{
    /** @param array<int, CustodyLine> $lines by product id */
    public function __construct(
        public int $id,
        public int $sellerId,
        public string $businessDate,
        public bool $isClosed,
        public ?string $notes,
        public ?Settlement $settlement,
        public array $lines,
    ) {}
}
