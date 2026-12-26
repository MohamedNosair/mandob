<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\UseCases;

use App\Modules\Customers\Application\Contracts\CustomerDirectory;
use App\Modules\Invoicing\Application\Ports\InvoiceStore;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/** One shop was registered twice (ADR 0005). Its invoices go to the customer that is kept. */
final readonly class MergeCustomers
{
    private const int DEADLOCK_ATTEMPTS = 3;

    public function __construct(private CustomerDirectory $customers, private InvoiceStore $invoices) {}

    public function handle(int $duplicateId, int $keptId, int $adminId): void
    {
        DB::transaction(function () use ($duplicateId, $keptId, $adminId): void {
            // Waits for invoices being stored for either customer, so none is left behind on the duplicate.
            $found = $this->customers->lockUnmerged([$duplicateId, $keptId]);

            if (! in_array($duplicateId, $found, true)) {
                throw new ModelNotFoundException;
            }

            if (! in_array($keptId, $found, true)) {
                throw BusinessRuleException::because('into_id', 'customers.kept_not_found');
            }

            $this->customers->merge($duplicateId, $keptId, $adminId);
            $this->invoices->changeCustomer($duplicateId, $keptId);
        }, self::DEADLOCK_ATTEMPTS);
    }
}
