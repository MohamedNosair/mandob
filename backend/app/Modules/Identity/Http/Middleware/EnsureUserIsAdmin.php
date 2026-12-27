<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Modules\Identity\Domain\UserRole;
use App\Modules\Identity\Infrastructure\Models\PersonalAccessToken;
use App\Modules\Identity\Infrastructure\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserIsAdmin
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $mayManage = $user instanceof User && ($user->role === UserRole::Admin || $user->enteredTenantId() !== null);
        $token = $mayManage ? $user->currentAccessToken() : null;

        // An admin's phone stays logged in and can get lost on the road, so its token only sells.
        $isFromPanel = $token instanceof PersonalAccessToken && $token->device_id === null;
        abort_unless($isFromPanel, Response::HTTP_FORBIDDEN, __('identity.admins_only'));

        return $next($request);
    }
}
