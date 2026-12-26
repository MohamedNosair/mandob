<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Ports;

use App\Modules\Identity\Application\Data\SellerProfile;
use SensitiveParameter;

/** What an admin does to sellers. An id that is not a seller of this tenant is a 404 everywhere. */
interface Sellers
{
    public function add(SellerProfile $profile, #[SensitiveParameter] string $password, int $adminId): int;

    public function update(int $sellerId, SellerProfile $profile): void;

    /** Deactivating keeps the tokens: the phone may still hold sales to hand in (ADR 0004). */
    public function setActive(int $sellerId, bool $isActive): void;

    /** False for a deactivated seller, whose password stays as it is. */
    public function resetPassword(int $sellerId, #[SensitiveParameter] string $password): bool;
}
