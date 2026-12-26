<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Data;

/** One product of a custody, added up from the ledger. All in thousandths. */
final readonly class CustodyLine
{
    public function __construct(
        public int $productId,
        public int $assignedMilli,
        public int $soldMilli,
        public int $returnedMilli,
        /** Neither sold nor returned at the settlement. Negative when more came back than expected. */
        public int $shortMilli,
        public int $balanceMilli,
    ) {}
}
