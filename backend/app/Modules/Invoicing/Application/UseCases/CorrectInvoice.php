<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\UseCases;

use App\Modules\Catalog\Application\Contracts\ProductCatalog;
use App\Modules\Customers\Application\Contracts\CustomerDirectory;
use App\Modules\Invoicing\Application\Contracts\SubmittedItem;
use App\Modules\Invoicing\Application\Data\InvoiceChange;
use App\Modules\Invoicing\Application\Data\StoredInvoice;
use App\Modules\Invoicing\Application\Ports\InvoiceEditor;
use App\Modules\Invoicing\Domain\InvoiceLine;
use App\Modules\Invoicing\Domain\InvoiceTerms;
use App\Modules\Payments\Application\Contracts\PaymentCover;
use App\Modules\Stock\Application\Contracts\Custody;
use App\Modules\Stock\Application\Contracts\Sale;
use App\Modules\Stock\Application\Contracts\StockLedger;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * An admin fixes an accepted invoice (ADR 0013). The custody, the seller's cash and the customer's debt follow in the same
 * step, and what the invoice was stays next to it.
 */
final readonly class CorrectInvoice
{
    private const int DEADLOCK_ATTEMPTS = 3;

    /** What DECIMAL(12, 2) holds. */
    private const int MAX_TOTAL_MINOR = 999999999999;

    public function __construct(
        private InvoiceEditor $invoices,
        private ProductCatalog $catalog,
        private CustomerDirectory $customers,
        private StockLedger $stock,
        private PaymentCover $payments,
    ) {}

    public function handle(string $uuid, InvoiceChange $change): void
    {
        $this->refuseWrongTerms($change);
        ['assignment_id' => $assignmentId, 'seller_id' => $sellerId] = $this->invoices->custodyOf($uuid);

        DB::transaction(function () use ($uuid, $change, $assignmentId, $sellerId): void {
            // Lock order: custody, then the invoice, as when an invoice arrives.
            $custody = $this->stock->lockCustody($assignmentId, $sellerId) ?? throw new ModelNotFoundException;
            $before = $this->invoices->lock($uuid);
            $this->refuseStale($before, $change);

            $customer = $this->customers->hold($change->customerId) ?? throw BusinessRuleException::because('customer_id', 'invoicing.customer');
            $debtMinor = $change->totalMinor() - $change->paidAtSaleMinor();
            $collectedMinor = $this->payments->cover($before->id, $debtMinor, $change->adminId, $change->reason);

            $this->moveStock($custody, $before, $change);
            $this->invoices->change($before, $change, $customer, $collectedMinor);
        }, self::DEADLOCK_ATTEMPTS);
    }

    private function refuseWrongTerms(InvoiceChange $change): void
    {
        $lines = array_map(fn (SubmittedItem $item): InvoiceLine => new InvoiceLine($item->quantityMilli, $item->unitPriceMinor, $item->lineTotalMinor), $change->items);
        $terms = new InvoiceTerms($change->paymentType, $change->totalMinor(), $change->paidAtSaleMinor(), $lines, array_column($change->installments, 'amount_minor'));
        $violations = $terms->violations();

        if ($change->totalMinor() > self::MAX_TOTAL_MINOR) {
            $violations = ['items' => 'invoicing.too_large'];
        } elseif (count($this->catalog->find(array_column($change->items, 'productId'))) !== count($change->items)) {
            $violations = ['items' => 'invoicing.product'];
        }

        foreach ($violations as $field => $messageKey) {
            throw BusinessRuleException::because($field, $messageKey);
        }
    }

    private function refuseStale(StoredInvoice $before, InvoiceChange $change): void
    {
        // A repeated click ends here too: the first one already corrected it.
        if ($before->corrections !== $change->seenCorrections) {
            throw BusinessRuleException::because('invoice', 'invoicing.changed');
        }

        if ($before->isAlready($change)) {
            throw BusinessRuleException::because('invoice', 'invoicing.nothing_changed');
        }
    }

    private function moveStock(Custody $custody, StoredInvoice $before, InvoiceChange $change): void
    {
        $missing = $this->stock->correctSale($custody, new Sale($before->id, $before->soldMore($change), now()->toDateTimeImmutable()), $change->adminId);

        if ($missing !== []) {
            $productId = array_key_first($missing);

            throw BusinessRuleException::because('items', 'invoicing.beyond_custody', ['name' => $this->catalog->find([$productId])[$productId]->name]);
        }
    }
}
