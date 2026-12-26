<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application;

use App\Modules\Invoicing\Application\Contracts\SellerInvoices;
use App\Modules\Payments\Application\Contracts\Collections;
use App\Modules\Stock\Application\Ports\Custodies;

/**
 * The cash a seller still has to hand over: everything ever taken, less everything already asked for.
 * Counting by balance and not by date means an invoice that arrives late is neither lost nor counted twice.
 */
final readonly class SellerCash
{
    public function __construct(private SellerInvoices $invoices, private Collections $collections, private Custodies $custodies) {}

    public function dueMinor(int $sellerId): int
    {
        return $this->invoices->takenAtSale($sellerId) + $this->collections->collectedBy($sellerId) - $this->custodies->cashAlreadySettled($sellerId);
    }
}
