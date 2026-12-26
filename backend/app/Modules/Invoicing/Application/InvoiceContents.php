<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application;

use Illuminate\Support\Arr;

/** Compares two versions of one invoice as they were sent. */
final class InvoiceContents
{
    /**
     * @param  array<string, mixed>  $one
     * @param  array<string, mixed>  $other
     */
    public static function areSame(array $one, array $other): bool
    {
        return self::fingerprint($one) === self::fingerprint($other);
    }

    /** @param array<string, mixed> $payload */
    private static function fingerprint(array $payload): string
    {
        $contents = Arr::except($payload, ['corrected_at', 'customer_name']);
        // The phone makes new ones each time it saves the plan.
        Arr::forget($contents, array_map(fn (int $index): string => "installments.{$index}.uuid", array_keys(Arr::wrap($contents['installments'] ?? []))));

        // Sorted because MySQL does not keep the order of the keys in a JSON column.
        return json_encode(Arr::sortRecursive($contents), JSON_THROW_ON_ERROR);
    }
}
