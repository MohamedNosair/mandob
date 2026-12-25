<?php

declare(strict_types=1);

return [
    // Bearer tokens only: no cookie or session authentication, so no stateful domains, guards or CSRF route.
    'stateful' => [],
    'guard' => [],
    'routes' => false,

    // Device tokens must outlive days offline. They end by revocation until a lifetime is decided.
    'expiration' => null,

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', 'mandoob_'),
];
