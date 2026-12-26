<?php

declare(strict_types=1);

namespace App\Modules\Identity\Console;

use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Tenancy\Application\Contracts\TenantDirectory;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/** The panel adds sellers only. The password is asked for, so it never ends up in the shell's history. */
#[Signature('admin:create')]
#[Description('Add an admin to a company')]
final class CreateAdmin extends Command
{
    use AsksForAdmin;

    private const int BCRYPT_MAX_BYTES = 72;

    public function handle(TenantDirectory $tenants, TenantContext $context, Accounts $accounts): int
    {
        $tenantId = $this->askForCompany($tenants);
        $name = text('Name', required: true, validate: fn (string $value): ?string => mb_strlen($value) > 255 ? 'At most 255 characters.' : null);
        $phone = $this->askForPhone();
        $password = password('Password', required: true, validate: $this->refusePassword(...));

        try {
            $context->runAs($tenantId, fn () => $accounts->addAdmin($name, $phone, $password));
        } catch (BusinessRuleException) {
            $this->error("{$phone} already has an account in this company.");

            return self::FAILURE;
        }

        $this->info("{$phone} can log in to the panel. Switch on the second step under My account.");

        return self::SUCCESS;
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
