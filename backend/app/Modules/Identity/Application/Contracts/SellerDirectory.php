<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Contracts;

use DateTimeImmutable;

interface SellerDirectory
{
    /** False for an unknown user and for an admin too. */
    public function isActiveSeller(int $userId): bool;

    /** When one of the seller's phones last reached the server. Null when none is logged in. */
    public function lastSeenAt(int $sellerId): ?DateTimeImmutable;

    /**
     * Deactivated sellers too: their earlier work stays. Admins too, for who did what.
     *
     * @param  list<int>  $userIds
     * @return array<int, string> names by id
     */
    public function names(array $userIds): array;
}
