<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\SecondFactor;

use App\Modules\Identity\Application\Ports\SecondFactors;
use App\Modules\Identity\Infrastructure\Models\RecoveryCode;
use App\Modules\Identity\Infrastructure\Models\SecondFactor;
use SensitiveParameter;

final class EloquentSecondFactors implements SecondFactors
{
    public function isOn(int $userId): bool
    {
        return SecondFactor::query()->where('user_id', $userId)->whereNotNull('confirmed_at')->exists();
    }

    public function recoveryCodesLeft(int $userId): int
    {
        return RecoveryCode::query()->where('user_id', $userId)->whereNull('used_at')->count();
    }

    public function start(int $userId, #[SensitiveParameter] string $secret): void
    {
        // Base64, because the encrypted cast stores text and the secret is raw bytes.
        SecondFactor::query()->firstOrNew(['user_id' => $userId])->fill(['secret' => base64_encode($secret)])->save();
    }

    public function lock(int $userId): ?array
    {
        $factor = SecondFactor::query()->where('user_id', $userId)->lockForUpdate()->first();

        return $factor === null ? null : [
            'secret' => (string) base64_decode($factor->secret, true),
            'is_on' => $factor->confirmed_at !== null,
            'last_step' => $factor->last_step,
        ];
    }

    public function rememberStep(int $userId, int $step): void
    {
        SecondFactor::query()->where('user_id', $userId)->update(['last_step' => $step]);
    }

    public function turnOn(int $userId, array $recoveryHashes): void
    {
        SecondFactor::query()->where('user_id', $userId)->update(['confirmed_at' => now()]);
        RecoveryCode::query()->where('user_id', $userId)->delete();

        foreach ($recoveryHashes as $hash) {
            RecoveryCode::query()->create(['user_id' => $userId, 'code_hash' => $hash]);
        }
    }

    public function useRecoveryCode(int $userId, string $hash): bool
    {
        return RecoveryCode::query()->where(['user_id' => $userId, 'code_hash' => $hash])->whereNull('used_at')->update(['used_at' => now()]) === 1;
    }

    public function remove(int $userId): void
    {
        RecoveryCode::query()->where('user_id', $userId)->delete();
        SecondFactor::query()->where('user_id', $userId)->delete();
    }
}
