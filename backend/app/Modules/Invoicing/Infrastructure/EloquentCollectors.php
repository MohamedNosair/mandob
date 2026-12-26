<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure;

use App\Modules\Invoicing\Application\Ports\Collectors;
use App\Modules\Invoicing\Infrastructure\Models\Invoice;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceTransfer;
use App\Shared\Numbers\Decimal;
use Illuminate\Database\Eloquent\Builder;

final class EloquentCollectors implements Collectors
{
    public function open(int $collectorId): array
    {
        return [
            'count' => $this->openOf($collectorId)->count(),
            'balance_minor' => Decimal::minor((string) $this->openOf($collectorId)->sum('balance_due')),
        ];
    }

    public function move(int $fromId, int $toId, int $adminId): int
    {
        // Locked in one order, so two moves at once take turns, and so do payments on these invoices.
        $invoices = $this->openOf($fromId)->orderBy('id')->lockForUpdate()->get(['id']);

        foreach ($invoices as $invoice) {
            InvoiceTransfer::query()->create(['invoice_id' => $invoice->id, 'from_id' => $fromId, 'to_id' => $toId, 'moved_by' => $adminId, 'moved_at' => now()]);
        }

        Invoice::query()->whereKey($invoices->modelKeys())->update(['collector_id' => $toId]);

        return $invoices->count();
    }

    /** @return Builder<Invoice> */
    private function openOf(int $collectorId): Builder
    {
        return Invoice::query()->where('collector_id', $collectorId)->where('balance_due', '>', 0);
    }
}
