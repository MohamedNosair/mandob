<?php

declare(strict_types=1);

return [
    // Used when a phone is typed in its local form, such as 010...
    'default_country_code' => env('DEFAULT_COUNTRY_CODE', '20'),

    // Per minute. Sellers on one office network share an IP, so its limit is higher.
    'login_attempts' => ['per_phone' => 5, 'per_ip' => 20],
];
