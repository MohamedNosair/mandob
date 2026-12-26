<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure;

use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/** Official invoice numbers: one gapless sequence per tenant, taken inside the invoice's transaction. */
final readonly class InvoiceNumbers
{
    public function __construct(private TenantContext $context) {}

    public function next(int $year): string
    {
        $counter = DB::table('invoice_counters')->where('tenant_id', $this->context->id());

        if (! (clone $counter)->lockForUpdate()->exists()) {
            DB::table('invoice_counters')->insertOrIgnore(['tenant_id' => $this->context->id(), 'last_number' => 0]);
        }

        (clone $counter)->increment('last_number');

        return sprintf('INV-%d-%06d', $year, (int) $counter->lockForUpdate()->value('last_number'));
    }
}
