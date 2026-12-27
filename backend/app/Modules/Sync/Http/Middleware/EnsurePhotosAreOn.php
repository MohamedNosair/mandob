<?php

declare(strict_types=1);

namespace App\Modules\Sync\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Invoice photos are switched off by default (ADR 0016): then their endpoints do not exist. */
final class EnsurePhotosAreOn
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('media.enabled'), Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}
