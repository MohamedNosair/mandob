<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

final readonly class InvoiceBalance
{
    public function __construct(public int $id, public int $balanceMinor) {}
}
