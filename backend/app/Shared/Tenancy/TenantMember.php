<?php

declare(strict_types=1);

namespace App\Shared\Tenancy;

/** An authenticated account the tenant is resolved from. Null means a platform account (super_admin) that entered no company. */
interface TenantMember
{
    public function tenantId(): ?int;

    /** A company that stopped paying is closed to its own people, not to the one who runs the platform. */
    public function mayOpenStoppedTenant(): bool;
}
