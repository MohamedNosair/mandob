<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Contracts;

interface Collections
{
    /** All the money this person ever took on earlier invoices, any excess included. */
    public function collectedBy(int $userId): int;
}
