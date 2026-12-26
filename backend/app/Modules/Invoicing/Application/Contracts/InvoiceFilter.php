<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

/** Which invoices the admin wants. Null means any. */
final readonly class InvoiceFilter
{
    /** @param list<int> $searchCustomerIds customers whose name matches the search */
    public function __construct(
        public ?string $from = null,
        public ?string $to = null,
        public ?int $sellerId = null,
        public ?int $areaId = null,
        public ?int $customerId = null,
        public ?string $search = null,
        public array $searchCustomerIds = [],
        public ?bool $isPaid = null,
        public bool $needsReview = false,
        public ?string $paymentType = null,
    ) {}
}
