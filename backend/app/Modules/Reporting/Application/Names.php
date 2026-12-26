<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Application;

use App\Modules\Customers\Application\Contracts\CustomerDirectory;
use App\Modules\Identity\Application\Contracts\SellerDirectory;
use App\Modules\Invoicing\Application\Contracts\InvoiceSummary;

/** Puts names next to the ids other modules answer with. */
final readonly class Names
{
    public function __construct(private CustomerDirectory $customers, private SellerDirectory $sellers) {}

    /**
     * @param  list<InvoiceSummary>  $invoices
     * @return list<array<string, mixed>>
     */
    public function onInvoices(array $invoices): array
    {
        $customers = $this->customers->names(array_values(array_unique(array_column($invoices, 'customerId'))));
        $sellers = $this->people(array_column($invoices, 'sellerId'));
        $areas = $this->areas();

        return array_map(fn (InvoiceSummary $invoice): array => [
            'uuid' => $invoice->uuid,
            'invoice_number' => $invoice->invoiceNumber,
            'device_number' => $invoice->deviceNumber,
            'customer_id' => $invoice->customerId,
            'customer_name' => $customers[$invoice->customerId],
            'seller_name' => $sellers[$invoice->sellerId],
            'area_name' => $areas[$invoice->areaId],
            'business_date' => $invoice->businessDate,
            'payment_type' => $invoice->paymentType,
            'payment_status' => $invoice->paymentStatus,
            'total_minor' => $invoice->totalMinor,
            'balance_minor' => $invoice->balanceMinor,
            'review_reasons' => $invoice->reviewReasons,
        ], $invoices);
    }

    /** @return array<int, string> by id */
    public function areas(): array
    {
        return array_column($this->customers->areas(), 'name', 'id');
    }

    /**
     * @param  array<int|null>  $userIds
     * @return array<int, string> by id
     */
    public function people(array $userIds): array
    {
        return $this->sellers->names(array_values(array_unique(array_filter($userIds))));
    }
}
