<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Application\Ports\SecondFactors;
use App\Modules\Identity\Domain\RecoveryCode;
use App\Modules\Identity\Domain\Totp;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

/** Asks for a code from the authenticator app, or a recovery code, where the account has one switched on. */
final readonly class SecondFactorCheck
{
    public function __construct(private SecondFactors $factors, private RateLimiter $limiter) {}

    public function verify(int $userId, #[SensitiveParameter] ?string $code): void
    {
        if (! $this->factors->isOn($userId)) {
            return;
        }

        if ($code === null) {
            throw BusinessRuleException::because('code', 'identity.code_needed');
        }

        // The login limit is per minute. Whoever knows the password must not get to try codes all day.
        $key = "second-factor:{$userId}";
        $minutes = config('identity.second_factor.lock_minutes');

        if ($this->limiter->tooManyAttempts($key, config('identity.second_factor.wrong_codes'))) {
            throw BusinessRuleException::because('code', 'identity.code_locked', ['minutes' => $minutes]);
        }

        if (! DB::transaction(fn (): bool => $this->accepts($userId, $code))) {
            $this->limiter->hit($key, $minutes * 60);

            throw BusinessRuleException::because('code', 'identity.code_wrong');
        }

        $this->limiter->clear($key);
    }

    /** Only a code of the app, and it is used up. Belongs in a transaction. */
    public function acceptsAppCode(int $userId, #[SensitiveParameter] string $code): bool
    {
        $factor = $this->factors->lock($userId);
        $step = $factor === null ? null : Totp::stepOf($code, $factor['secret'], now()->getTimestamp());

        if ($factor === null || $step === null || $step <= $factor['last_step']) {
            return false;
        }

        $this->factors->rememberStep($userId, $step);

        return true;
    }

    private function accepts(int $userId, #[SensitiveParameter] string $code): bool
    {
        return $this->acceptsAppCode($userId, $code) || $this->factors->useRecoveryCode($userId, RecoveryCode::hash($code));
    }
}
