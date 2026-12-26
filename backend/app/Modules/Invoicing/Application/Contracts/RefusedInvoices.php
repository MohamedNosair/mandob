<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

use App\Modules\Identity\Application\Contracts\SellerDevice;

/** What the server refused, kept as it arrived, so a seller cannot change a sale without the admin seeing what it was. */
interface RefusedInvoices
{
    /**
     * Sending the same thing again adds nothing.
     *
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $errors
     */
    public function record(SellerDevice $device, string $uuid, array $payload, array $errors): void;

    /** Whether the seller sent this invoice before with other contents. */
    public function hasOtherVersion(int $sellerId, SubmittedInvoice $invoice): bool;

    /**
     * Oldest first.
     *
     * @return list<array{refused_at: string, errors: list<string>, data: array<string, mixed>}>
     */
    public function versionsOf(int $sellerId, string $uuid): array;
}
