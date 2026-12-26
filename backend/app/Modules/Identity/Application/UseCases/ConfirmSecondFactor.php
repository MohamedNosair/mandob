<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Identity\Application\Ports\SecondFactors;
use App\Modules\Identity\Application\SecondFactorCheck;
use App\Modules\Identity\Domain\RecoveryCode;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

/** A first right code proves the app holds the secret. Sessions opened with the password alone end. */
final readonly class ConfirmSecondFactor
{
    public function __construct(private SecondFactors $factors, private SecondFactorCheck $check, private Devices $devices) {}

    /** @return list<string> recovery codes, readable only now */
    public function handle(int $userId, int $tokenId, #[SensitiveParameter] string $code): array
    {
        $recovery = array_map(fn (): string => RecoveryCode::make(), range(1, config('identity.second_factor.recovery_codes')));

        DB::transaction(function () use ($userId, $tokenId, $code, $recovery): void {
            if ($this->factors->isOn($userId)) {
                throw BusinessRuleException::because('code', 'identity.code_already_on');
            }

            if (! $this->check->acceptsAppCode($userId, $code)) {
                throw BusinessRuleException::because('code', 'identity.code_wrong');
            }

            $this->factors->turnOn($userId, array_map(RecoveryCode::hash(...), $recovery));
            $this->devices->revokeOtherTokens($userId, $tokenId);
        });

        return $recovery;
    }
}
