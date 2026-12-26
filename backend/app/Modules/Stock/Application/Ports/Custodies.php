<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Ports;

use App\Modules\Stock\Application\Data\NewCustody;

interface Custodies
{
    /** Writes the custody, its items and their ledger movements. Belongs in one transaction. */
    public function hand(NewCustody $custody): void;

    /** @return list<array{id: int, seller_id: int, status: string, notes: string|null, lines: list<array{product_id: int, assigned_milli: int, balance_milli: int}>}> */
    public function onDate(string $businessDate): array;
}
