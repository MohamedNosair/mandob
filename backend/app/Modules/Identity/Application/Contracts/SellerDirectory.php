<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Contracts;

interface SellerDirectory
{
    /** False for an unknown user and for an admin too. */
    public function isActiveSeller(int $userId): bool;

    /**
     * Deactivated sellers too: their earlier work stays.
     *
     * @param  list<int>  $sellerIds
     * @return array<int, string> names by id
     */
    public function names(array $sellerIds): array;
}
