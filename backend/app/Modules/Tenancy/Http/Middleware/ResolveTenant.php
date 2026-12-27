<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Middleware;

use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use App\Shared\Tenancy\TenantContext;
use App\Shared\Tenancy\TenantMember;
use App\Shared\Time\BusinessDay;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The tenant comes from the token and its owner only. Nothing in the request can choose it. */
final readonly class ResolveTenant
{
    /** For handing in sales that were already made: a company that stopped paying must not lose them with a phone (ADR 0011). */
    public const string EVEN_STOPPED = 'even-stopped';

    public function __construct(private TenantContext $context, private BusinessDay $day) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, ?string $access = null): Response
    {
        $user = $request->user();
        $tenantId = $user instanceof TenantMember ? $user->tenantId() : null;
        abort_if($tenantId === null, Response::HTTP_FORBIDDEN, __('tenancy.no_tenant'));

        $isOpen = $access === self::EVEN_STOPPED || $user->mayOpenStoppedTenant()
            || Tenant::query()->whereKey($tenantId)->open($this->day->today())->exists();
        abort_unless($isOpen, Response::HTTP_FORBIDDEN, __('tenancy.suspended'));

        $this->context->set($tenantId);

        return $next($request);
    }
}
