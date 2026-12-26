<?php

declare(strict_types=1);

namespace App\Modules\Identity\Console;

use App\Modules\Identity\Domain\PhoneNumber;
use App\Modules\Tenancy\Application\Contracts\TenantDirectory;

use function Laravel\Prompts\text;

trait AsksForAdmin
{
    private const int BCRYPT_MAX_BYTES = 72;

    private function askForCompany(TenantDirectory $tenants): int
    {
        $code = text('Company code', required: true, validate: fn (string $value): ?string => $tenants->findActiveId($value) === null ? 'No active company has this code.' : null);

        return (int) $tenants->findActiveId($code);
    }

    private function askForPhone(): string
    {
        $read = fn (string $value): ?PhoneNumber => PhoneNumber::tryFrom($value, config('identity.default_country_code'));

        return (string) $read(text('Phone number', required: true, validate: fn (string $value): ?string => $read($value) === null ? 'This is not a phone number.' : null))?->e164;
    }

    private function refusePassword(string $password): ?string
    {
        $min = config('identity.min_admin_password_length');

        return match (true) {
            mb_strlen($password) < $min => "At least {$min} characters.",
            strlen($password) > self::BCRYPT_MAX_BYTES => 'Too long.',
            default => null,
        };
    }
}
