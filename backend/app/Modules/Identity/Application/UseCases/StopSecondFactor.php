<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Application\Ports\SecondFactors;
use App\Modules\Identity\Application\SecondFactorCheck;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

/** Needs both the password and a code: an open browser alone must not weaken the account. */
final readonly class StopSecondFactor
{
    public function __construct(private Accounts $accounts, private SecondFactors $factors, private SecondFactorCheck $check) {}

    public function handle(int $userId, #[SensitiveParameter] string $password, #[SensitiveParameter] string $code): void
    {
        if (! $this->accounts->hasPassword($userId, $password)) {
            throw BusinessRuleException::because('current_password', 'identity.current_password');
        }

        $this->check->verify($userId, $code);
        DB::transaction(fn () => $this->factors->remove($userId));
    }
}
