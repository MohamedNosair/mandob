<?php

declare(strict_types=1);

namespace App\Modules\Sync\Application\Data;

use App\Modules\Invoicing\Application\Contracts\SubmittedInvoice;

/** One invoice of a batch: readable, or carrying the reasons it is not. */
final readonly class SyncEntry
{
    /**
     * @param  array<string, list<string>>  $errors
     * @param  array<string, mixed>  $payload  as it arrived
     */
    public function __construct(
        public ?string $uuid,
        public ?SubmittedInvoice $invoice,
        public array $errors = [],
        public array $payload = [],
    ) {}
}
