<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Contracts;

interface SellerDirectory
{
    /** False for an unknown user, and for an admin who does not sell or never logged in to the seller app. */
    public function isActiveSeller(int $userId): bool;

    /**
     * Every phone that may still hold work the server has not heard of, each on its own: one that synced says nothing about another.
     *
     * @return list<array{invoice_prefix: string, last_seen_at: string|null}> null when logged out; revoked phones are left out
     */
    public function phones(int $sellerId): array;

    /** @return array<int, string> names by id of all who sell, deactivated ones and selling admins too */
    public function all(): array;

    /**
     * Deactivated sellers too: their earlier work stays. Admins too, for who did what, and super admins, who may enter a company and work in it (ADR 0014).
     *
     * @param  list<int>  $userIds
     * @return array<int, string> names by id
     */
    public function names(array $userIds): array;
}
