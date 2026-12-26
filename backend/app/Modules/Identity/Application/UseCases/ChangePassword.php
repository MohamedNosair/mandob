<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Application\Ports\Devices;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

final readonly class ChangePassword
{
    public function __construct(private Accounts $accounts, private Devices $devices) {}

    /** The other phones are logged out with it: the usual reason to change a password is that someone else knows it. */
    public function handle(int $userId, int $tokenId, #[SensitiveParameter] string $current, #[SensitiveParameter] string $new): void
    {
        DB::transaction(function () use ($userId, $tokenId, $current, $new): void {
            if (! $this->accounts->changePassword($userId, $current, $new)) {
                throw BusinessRuleException::because('current_password', 'identity.current_password');
            }

            $this->devices->revokeOtherTokens($userId, $tokenId);
        });
    }
}
