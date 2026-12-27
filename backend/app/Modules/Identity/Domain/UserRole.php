<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain;

enum UserRole: string
{
    case Admin = 'admin';
    case Seller = 'seller';

    /** Runs the platform: companies and their subscriptions. Lives outside every tenant. */
    case SuperAdmin = 'super_admin';

    /** In a small company the admin also goes out selling, with the same account. That is chosen for each admin. */
    public function maySell(bool $isChosen): bool
    {
        return $this === self::Seller || ($this === self::Admin && $isChosen);
    }
}
