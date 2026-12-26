<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

use App\Modules\Identity\Application\Contracts\SellerDevice;

interface InvoiceIntake
{
    /**
     * Safe to repeat: the same uuid is stored once and later calls return the stored invoice.
     *
     * @throws InvoiceRejected
     */
    public function ingest(SellerDevice $device, SubmittedInvoice $invoice): IngestedInvoice;
}
