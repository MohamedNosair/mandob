<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\UseCases;

use App\Modules\Invoicing\Application\Contracts\InvoiceBalances;
use App\Modules\Payments\Application\Data\Collection;
use App\Modules\Payments\Application\Ports\PaymentStore;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Time\BusinessDay;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/** An admin takes money on any invoice (ADR 0008). It never counts as cash a seller has to hand over. */
final readonly class CollectAsAdmin
{
    private const int DEADLOCK_ATTEMPTS = 3;

    public function __construct(private InvoiceBalances $invoices, private PaymentStore $payments, private BusinessDay $day) {}

    /** Safe to repeat with the same uuid. */
    public function handle(int $adminId, string $invoiceUuid, string $uuid, int $amountMinor): void
    {
        BusinessRuleException::whenTaken(
            fn () => DB::transaction(fn () => $this->store($adminId, $invoiceUuid, $uuid, $amountMinor), self::DEADLOCK_ATTEMPTS),
            'uuid',
            'payments.already_used',
        );
    }

    private function store(int $adminId, string $invoiceUuid, string $uuid, int $amountMinor): void
    {
        $invoice = $this->invoices->lock($invoiceUuid) ?? throw new ModelNotFoundException;

        if ($this->payments->has($uuid, $invoice->id)) {
            return;
        }

        // Unlike a seller's payment this one is recorded while it happens, so too much is refused instead of flagged.
        if ($amountMinor > $invoice->balanceMinor) {
            throw BusinessRuleException::because('amount_minor', 'payments.more_than_due');
        }

        $this->payments->add(new Collection($uuid, $invoice->id, $adminId, null, $amountMinor, 0, $this->day->today(), now()->toDateTimeImmutable()));
        $this->invoices->addPaid($invoice->id, $amountMinor);
    }
}
