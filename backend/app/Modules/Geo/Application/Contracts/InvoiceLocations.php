<?php

declare(strict_types=1);

namespace App\Modules\Geo\Application\Contracts;

interface InvoiceLocations
{
    public function record(int $invoiceId, LocationFix $fix): void;
}
