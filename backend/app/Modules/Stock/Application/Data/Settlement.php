<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Data;

/** The money side of closing a custody. The goods are in the ledger. */
final readonly class Settlement
{
    public function __construct(
        public int $adminId,
        public int $cashExpectedMinor,
        public int $cashReceivedMinor,
        public ?string $notes,
    ) {}
}
