<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure;

use App\Modules\Invoicing\Application\Contracts\SellerInvoices;
use App\Modules\Invoicing\Infrastructure\Models\Invoice;

final class EloquentSellerInvoices implements SellerInvoices
{
    public function idOf(string $invoiceUuid, int $sellerId): ?int
    {
        return Invoice::query()->where(['uuid' => $invoiceUuid, 'seller_id' => $sellerId])->first(['id'])?->id;
    }
}
