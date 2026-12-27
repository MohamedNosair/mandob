<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Ports;

use App\Modules\Identity\Application\Data\Account;
use SensitiveParameter;

/** Super admins: they run the platform and belong to no company. */
interface PlatformAccounts
{
    /** Null for an unknown phone and for a wrong password alike. */
    public function verifySuperAdmin(string $phone, #[SensitiveParameter] string $password): ?Account;

    /** A known phone gets the new password and is logged out everywhere. */
    public function saveSuperAdmin(string $name, string $phone, #[SensitiveParameter] string $password): void;

    public function issueSuperAdminToken(int $userId): string;

    /** Opens the panel of this company and nothing else (ADR 0014). */
    public function issueEntryToken(int $userId, int $companyId): string;
}
