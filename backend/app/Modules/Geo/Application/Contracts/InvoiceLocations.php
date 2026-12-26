<?php

declare(strict_types=1);

namespace App\Modules\Geo\Application\Contracts;

interface InvoiceLocations
{
    public function record(int $invoiceId, LocationFix $fix): void;

    /**
     * @param  list<int>  $invoiceIds
     * @return array<int, LocationFix> by invoice id
     */
    public function of(array $invoiceIds): array;
}
