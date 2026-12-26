<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Ports;

use SensitiveParameter;

/** Secrets are raw bytes here; the store encrypts them. */
interface SecondFactors
{
    public function isOn(int $userId): bool;

    public function recoveryCodesLeft(int $userId): int;

    /** Replaces one that was never confirmed. */
    public function start(int $userId, #[SensitiveParameter] string $secret): void;

    /**
     * Holds the factor until the transaction ends, so one code cannot pass twice at the same moment.
     *
     * @return array{secret: string, is_on: bool, last_step: int}|null
     */
    public function lock(int $userId): ?array;

    public function rememberStep(int $userId, int $step): void;

    /** @param list<string> $recoveryHashes */
    public function turnOn(int $userId, array $recoveryHashes): void;

    /** False when there is no such code or it was used before. */
    public function useRecoveryCode(int $userId, string $hash): bool;

    public function remove(int $userId): void;
}
