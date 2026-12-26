<?php

declare(strict_types=1);

return [
    // Used when a phone is typed in its local form, such as 010...
    'default_country_code' => env('DEFAULT_COUNTRY_CODE', '20'),

    'min_password_length' => 6,

    // An admin sees and changes everything, from any computer.
    'min_admin_password_length' => 12,

    // A browser is shared and left open more easily than a phone, so an admin logs in again every day.
    'admin_token_hours' => 12,

    // Per user and minute: whoever holds an unlocked phone must not be able to guess the password.
    'password_change_attempts' => 5,

    // Per minute. Sellers on one office network share an IP, so its limit is higher.
    'login_attempts' => ['per_phone' => 5, 'per_ip' => 20],

    // The admin's code from an authenticator app. Wrong codes are counted per account, apart from the login limits.
    'second_factor' => ['issuer' => 'Mandoob', 'wrong_codes' => 5, 'lock_minutes' => 15, 'recovery_codes' => 8],
];
