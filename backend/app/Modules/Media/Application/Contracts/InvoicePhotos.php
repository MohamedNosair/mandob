<?php

declare(strict_types=1);

namespace App\Modules\Media\Application\Contracts;

/** Stored photos, for the admin. One still waiting for its file counts as missing. */
interface InvoicePhotos
{
    /** Every invoice needs one photo of each type. */
    public const int PER_INVOICE = 2;

    /**
     * @param  list<int>  $invoiceIds
     * @return array<int, int> how many each invoice has; one without photos is left out
     */
    public function counts(array $invoiceIds): array;

    /** @return list<array{type: string, url: string, captured_at: string}> with links that expire soon */
    public function of(int $invoiceId): array;
}
