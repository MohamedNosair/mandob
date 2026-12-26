<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Application\Ports\SecondFactors;
use App\Modules\Identity\Domain\Totp;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

/** Makes the secret an authenticator app keeps. Nothing changes at login until a first code is confirmed. */
final readonly class StartSecondFactor
{
    /** RFC 4226 asks for 160 bits. */
    private const int SECRET_BYTES = 20;

    public function __construct(private Accounts $accounts, private SecondFactors $factors) {}

    /** @return string the secret in the form an app takes */
    public function handle(int $userId, #[SensitiveParameter] string $password): string
    {
        if (! $this->accounts->hasPassword($userId, $password)) {
            throw BusinessRuleException::because('current_password', 'identity.current_password');
        }

        $secret = random_bytes(self::SECRET_BYTES);

        DB::transaction(function () use ($userId, $secret): void {
            if ($this->factors->lock($userId)['is_on'] ?? false) {
                throw BusinessRuleException::because('current_password', 'identity.code_already_on');
            }

            $this->factors->start($userId, $secret);
        });

        return Totp::base32($secret);
    }
}
