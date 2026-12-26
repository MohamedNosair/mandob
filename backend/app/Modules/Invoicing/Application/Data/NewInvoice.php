<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Data;

use App\Modules\Catalog\Application\Contracts\CatalogProduct;
use App\Modules\Identity\Application\Contracts\SellerDevice;
use App\Modules\Invoicing\Application\Contracts\SubmittedInvoice;
use App\Modules\Invoicing\Domain\PaymentStatus;

final readonly class NewInvoice
{
    /** @param array<int, CatalogProduct> $products */
    public function __construct(
        public SubmittedInvoice $submitted,
        public SellerDevice $device,
        public int $areaId,
        public array $products,
        public PaymentStatus $paymentStatus,
    ) {}
}
