<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain;

enum UserRole: string
{
    case Admin = 'admin';
    case Seller = 'seller';

    /** Reserved for the SaaS phase. Lives outside every tenant. */
    case SuperAdmin = 'super_admin';
}
