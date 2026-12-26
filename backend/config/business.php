<?php

declare(strict_types=1);

return [
    // Decides which day a custody or an admin's collection belongs to. The server itself runs in UTC.
    'timezone' => env('BUSINESS_TIMEZONE', 'Africa/Cairo'),
];
