<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Http\Resources\CompanyResource;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use App\Shared\Tenancy\TenantContext;

/** What a company's own admin sees of its subscription. Only the platform changes it. */
final class ShowSubscriptionController
{
    public function __invoke(TenantContext $context): CompanyResource
    {
        return new CompanyResource(Tenant::query()->with('renewals')->findOrFail($context->id()));
    }
}
