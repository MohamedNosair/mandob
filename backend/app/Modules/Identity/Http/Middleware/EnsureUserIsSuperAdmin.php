<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Modules\Identity\Domain\UserRole;
use App\Modules\Identity\Infrastructure\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserIsSuperAdmin
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        // A token that entered a company opens that company only.
        $isOnPlatform = $user instanceof User && $user->role === UserRole::SuperAdmin && $user->enteredTenantId() === null;
        abort_unless($isOnPlatform, Response::HTTP_FORBIDDEN, __('identity.not_allowed_here'));

        return $next($request);
    }
}
