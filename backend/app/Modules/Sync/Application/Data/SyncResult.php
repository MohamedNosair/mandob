<?php

declare(strict_types=1);

namespace App\Modules\Sync\Application\Data;

use App\Modules\Invoicing\Application\Contracts\IngestedInvoice;

final readonly class SyncResult
{
    /** @param array<string, list<string>> $errors */
    public function __construct(
        public ?string $uuid,
        public SyncStatus $status,
        public ?IngestedInvoice $invoice = null,
        public array $errors = [],
    ) {}
}
