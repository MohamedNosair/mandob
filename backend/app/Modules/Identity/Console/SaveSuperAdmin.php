<?php

declare(strict_types=1);

namespace App\Modules\Identity\Console;

use App\Modules\Identity\Application\Ports\PlatformAccounts;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/** Only from the console: no screen can make someone a super admin. */
#[Signature('platform:admin')]
#[Description('Add a super admin, or give one a new password')]
final class SaveSuperAdmin extends Command
{
    use AsksForAdmin;

    public function handle(PlatformAccounts $accounts): int
    {
        $name = text('Name', required: true, validate: fn (string $value): ?string => mb_strlen($value) > 255 ? 'At most 255 characters.' : null);
        $phone = $this->askForPhone();
        $accounts->saveSuperAdmin($name, $phone, password('Password', required: true, validate: $this->refusePassword(...)));
        $this->info("{$phone} can log in at /platform of the panel.");

        return self::SUCCESS;
    }
}
