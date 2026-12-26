<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\Contracts;

interface CustomerDirectory
{
    /** Null when the current tenant has no such customer. */
    public function areaIdOf(int $customerId): ?int;
}
