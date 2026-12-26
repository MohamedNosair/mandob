<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Ports;

use App\Modules\Identity\Application\Data\Account;
use SensitiveParameter;

interface Accounts
{
    /** Null for an unknown phone and for a wrong password alike. */
    public function verify(string $phone, #[SensitiveParameter] string $password): ?Account;

    /** False when the current password is wrong. */
    public function changePassword(int $userId, #[SensitiveParameter] string $current, #[SensitiveParameter] string $new): bool;

    public function issueExpiringToken(int $userId): string;
}
