<?php

declare(strict_types=1);

namespace App\Shared\Http;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Answers in the language the app is showing. The first supported locale is the default. */
final class SetLocale
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale((string) $request->getPreferredLanguage(config('app.supported_locales')));

        return $next($request);
    }
}
