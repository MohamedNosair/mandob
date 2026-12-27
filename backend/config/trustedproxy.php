<?php

declare(strict_types=1);

return [
    // "*" only where the host itself overwrites X-Forwarded-For, as Vercel does. Elsewhere a caller could fake an address and escape the login limit.
    'proxies' => env('TRUSTED_PROXIES'),
];
