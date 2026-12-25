<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Middleware;

use App\Modules\Tenancy\Domain\TenantStatus;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use App\Shared\Tenancy\TenantContext;
use App\Shared\Tenancy\TenantMember;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The tenant comes from the token's owner only. Nothing in the request can choose it. */
final readonly class ResolveTenant
{
    public function __construct(private TenantContext $context) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $tenantId = $user instanceof TenantMember ? $user->tenantId() : null;
        abort_if($tenantId === null, Response::HTTP_FORBIDDEN, __('tenancy.no_tenant'));

        $isActive = Tenant::query()->whereKey($tenantId)->where('status', TenantStatus::Active)->exists();
        abort_unless($isActive, Response::HTTP_FORBIDDEN, __('tenancy.suspended'));

        $this->context->set($tenantId);

        return $next($request);
    }
}
