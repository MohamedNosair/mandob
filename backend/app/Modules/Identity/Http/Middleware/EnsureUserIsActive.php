<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Modules\Identity\Infrastructure\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserIsActive
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->is_active, Response::HTTP_FORBIDDEN, __('identity.inactive'));

        // The phone of an admin who no longer sells: what it holds still arrives through the sync routes.
        $isPhone = $user->currentAccessToken()->device_id !== null;
        abort_if($isPhone && ! $user->maySell(), Response::HTTP_FORBIDDEN, __('identity.not_allowed_here'));

        return $next($request);
    }
}
