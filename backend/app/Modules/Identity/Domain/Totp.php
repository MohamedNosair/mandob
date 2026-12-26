<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain;

/** Time-based one-time codes as authenticator apps make them: RFC 6238 with SHA-1, 6 digits and 30 seconds. */
final class Totp
{
    private const int STEP_SECONDS = 30;

    private const int DIGITS = 6;

    /** A phone's clock may be a little off, and typing takes time. */
    private const int STEPS_AROUND = 1;

    private const string BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** The step the code belongs to, or null when it is wrong. */
    public static function stepOf(string $code, string $secret, int $timestamp): ?int
    {
        $now = intdiv($timestamp, self::STEP_SECONDS);

        foreach (range($now - self::STEPS_AROUND, $now + self::STEPS_AROUND) as $step) {
            if (hash_equals(self::codeAt($step, $secret), $code)) {
                return $step;
            }
        }

        return null;
    }

    public static function code(string $secret, int $timestamp): string
    {
        return self::codeAt(intdiv($timestamp, self::STEP_SECONDS), $secret);
    }

    /** How authenticator apps expect the secret, without padding. */
    public static function base32(string $bytes): string
    {
        $bits = implode('', array_map(fn (string $byte): string => sprintf('%08b', ord($byte)), str_split($bytes)));

        return implode('', array_map(fn (string $five): string => self::BASE32[(int) bindec(str_pad($five, 5, '0'))], str_split($bits, 5)));
    }

    private static function codeAt(int $step, string $secret): string
    {
        $hash = hash_hmac('sha1', pack('J', $step), $secret, true);
        $offset = ord($hash[19]) & 0x0F;
        /** @var array{1: int} $word */
        $word = unpack('N', $hash, $offset);

        return str_pad((string) (($word[1] & 0x7FFFFFFF) % 10 ** self::DIGITS), self::DIGITS, '0', STR_PAD_LEFT);
    }
}
