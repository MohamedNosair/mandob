<?php

declare(strict_types=1);

namespace App\Modules\Identity\Console;

use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Identity\Application\Ports\SecondFactors;
use App\Modules\Tenancy\Application\Contracts\TenantDirectory;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** The last way back in for an admin who lost both the phone and the recovery codes. Make sure who is asking. */
#[Signature('admin:reset-second-factor')]
#[Description('Let an admin log in with the password alone again')]
final class ResetSecondFactor extends Command
{
    use AsksForAdmin;

    public function handle(TenantDirectory $tenants, TenantContext $context, Accounts $accounts, SecondFactors $factors, Devices $devices): int
    {
        $tenantId = $this->askForCompany($tenants);
        $phone = $this->askForPhone();

        $isDone = $context->runAs($tenantId, function () use ($phone, $accounts, $factors, $devices): bool {
            $adminId = $accounts->findAdmin($phone);

            if ($adminId === null) {
                return false;
            }

            DB::transaction(function () use ($adminId, $factors, $devices): void {
                $factors->remove($adminId);
                $devices->revokeTokens($adminId);
            });

            return true;
        });

        $isDone ? $this->info("{$phone} can log in with the password alone and was logged out everywhere.") : $this->error("No admin of this company has {$phone}.");

        return $isDone ? self::SUCCESS : self::FAILURE;
    }
}
