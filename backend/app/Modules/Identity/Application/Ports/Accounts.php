<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Ports;

use App\Modules\Identity\Application\Data\Membership;
use App\Modules\Identity\Application\Data\NewAdmin;
use SensitiveParameter;

interface Accounts
{
    /**
     * The accounts that this phone and password open, in every company or in one. Empty for an unknown phone and for a wrong password alike.
     *
     * @return list<Membership>
     */
    public function matching(string $phone, #[SensitiveParameter] string $password, ?int $companyId): array;

    public function hasPassword(int $userId, #[SensitiveParameter] string $password): bool;

    /** False when the current password is wrong. */
    public function changePassword(int $userId, #[SensitiveParameter] string $current, #[SensitiveParameter] string $new): bool;

    /** Fails when the phone already has an account in this company. */
    public function addAdmin(NewAdmin $admin): void;

    /** Whether an admin of this company also sells from a phone. */
    public function letAdminSell(int $adminId, bool $maySell): void;

    public function findAdmin(string $phone): ?int;

    public function issueExpiringToken(int $userId): string;
}
