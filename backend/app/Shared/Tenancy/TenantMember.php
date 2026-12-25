<?php

declare(strict_types=1);

namespace App\Shared\Tenancy;

/** An authenticated account the tenant is resolved from. Null means a platform account (super_admin). */
interface TenantMember
{
    public function tenantId(): ?int;
}
