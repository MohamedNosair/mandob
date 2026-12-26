<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\UseCases;

use App\Modules\Catalog\Application\Contracts\ProductCatalog;
use App\Modules\Customers\Application\Contracts\CustomerDirectory;
use App\Modules\Customers\Application\Contracts\NewCustomer;
use App\Modules\Geo\Application\Contracts\InvoiceLocations;
use App\Modules\Identity\Application\Contracts\SellerDevice;
use App\Modules\Invoicing\Application\Contracts\IngestedInvoice;
use App\Modules\Invoicing\Application\Contracts\InvoiceIntake;
use App\Modules\Invoicing\Application\Contracts\InvoiceRejected;
use App\Modules\Invoicing\Application\Contracts\RefusedInvoices;
use App\Modules\Invoicing\Application\Contracts\SubmittedInvoice;
use App\Modules\Invoicing\Application\Contracts\SubmittedItem;
use App\Modules\Invoicing\Application\Data\NewInvoice;
use App\Modules\Invoicing\Application\Ports\InvoiceStore;
use App\Modules\Invoicing\Application\ReviewPolicy;
use App\Modules\Invoicing\Domain\InvoiceLine;
use App\Modules\Invoicing\Domain\InvoiceTerms;
use App\Modules\Invoicing\Domain\PaymentStatus;
use App\Modules\Invoicing\Domain\PaymentType;
use App\Modules\Stock\Application\Contracts\Sale;
use App\Modules\Stock\Application\Contracts\StockLedger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final readonly class IngestInvoice implements InvoiceIntake
{
    private const int DEADLOCK_ATTEMPTS = 3;

    public function __construct(
        private ProductCatalog $catalog,
        private CustomerDirectory $customers,
        private StockLedger $stock,
        private InvoiceLocations $locations,
        private InvoiceStore $invoices,
        private ReviewPolicy $review,
        private RefusedInvoices $refused,
    ) {}

    public function ingest(SellerDevice $device, SubmittedInvoice $invoice): IngestedInvoice
    {
        // Asked first: a retry must succeed even if a customer or product changed since the first attempt.
        $duplicate = $this->invoices->findDuplicate($invoice->uuid, $device->sellerId);

        if ($duplicate !== null) {
            return $duplicate;
        }

        $new = $this->prepare($device, $invoice);

        try {
            return DB::transaction(fn (): IngestedInvoice => $this->store($new), self::DEADLOCK_ATTEMPTS);
        } catch (UniqueConstraintViolationException) {
            return $this->invoices->findDuplicate($invoice->uuid, $device->sellerId)
                ?? throw new InvoiceRejected(['device_number' => 'invoicing.already_used']);
        }
    }

    private function prepare(SellerDevice $device, SubmittedInvoice $invoice): NewInvoice
    {
        $products = $this->catalog->find(array_map(fn (SubmittedItem $item): int => $item->productId, $invoice->items));

        $violations = [...$this->termsOf($invoice)->violations(), ...array_filter([
            'device_number' => str_starts_with($invoice->deviceNumber, "{$device->invoicePrefix}-") ? null : 'invoicing.device_number',
            ...$this->customerViolations($invoice->customer),
            'items' => count($products) === count($invoice->items) ? null : 'invoicing.product',
        ])];

        if ($violations !== []) {
            throw new InvoiceRejected($violations);
        }

        return new NewInvoice($invoice, $device, $products, PaymentStatus::for($invoice->totalMinor, $invoice->paidMinor));
    }

    /** @return array<string, string|null> */
    private function customerViolations(int|NewCustomer $customer): array
    {
        if (! $customer instanceof NewCustomer) {
            return ['customer_id' => $this->customers->find($customer) === null ? 'invoicing.customer' : null];
        }

        // An area sent by name is added with the customer.
        return ['new_customer.area_id' => is_string($customer->area) || $this->customers->hasArea($customer->area) ? null : 'invoicing.area'];
    }

    private function termsOf(SubmittedInvoice $invoice): InvoiceTerms
    {
        return new InvoiceTerms(
            PaymentType::from($invoice->paymentType),
            $invoice->totalMinor,
            $invoice->paidMinor,
            array_map(fn (SubmittedItem $item): InvoiceLine => new InvoiceLine($item->quantityMilli, $item->unitPriceMinor, $item->lineTotalMinor), $invoice->items),
            array_column($invoice->installments, 'amountMinor'),
        );
    }

    private function store(NewInvoice $new): IngestedInvoice
    {
        $invoice = $new->submitted;

        // Lock order: custody, then the invoice counter. Two copies of one invoice share a custody,
        // so the second waits here and then finds the first.
        $custody = $this->stock->lockCustody($invoice->assignmentId, $new->device->sellerId)
            ?? throw new InvoiceRejected(['assignment_id' => 'invoicing.assignment']);

        $duplicate = $this->invoices->findDuplicate($invoice->uuid, $new->device->sellerId);

        if ($duplicate !== null) {
            return $duplicate;
        }

        $customer = $invoice->customer instanceof NewCustomer
            ? $this->customers->register($invoice->customer, $new->device->sellerId)
            : $this->customers->hold($invoice->customer);

        $invoiceId = $this->invoices->add($new, $customer ?? throw new InvoiceRejected(['customer_id' => 'invoicing.customer']));
        $this->locations->record($invoiceId, $invoice->location);
        $missing = $this->stock->recordSale($custody, new Sale(
            $invoiceId,
            array_column($invoice->items, 'quantityMilli', 'productId'),
            $invoice->issuedAt,
        ));

        $isCorrected = $this->refused->hasOtherVersion($new->device->sellerId, $invoice);

        return $this->invoices->flag($invoiceId, $this->review->flagsFor($new, $custody, $missing, $isCorrected));
    }
}
