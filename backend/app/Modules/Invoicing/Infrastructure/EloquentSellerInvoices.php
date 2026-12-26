<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure;

use App\Modules\Invoicing\Application\Contracts\SellerInvoices;
use App\Modules\Invoicing\Infrastructure\Models\Invoice;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceInstallment;
use App\Shared\Numbers\Decimal;
use Illuminate\Database\Eloquent\Relations\Relation;

final class EloquentSellerInvoices implements SellerInvoices
{
    public function idOf(string $invoiceUuid, int $sellerId): ?int
    {
        return Invoice::query()->where(['uuid' => $invoiceUuid, 'seller_id' => $sellerId])->first(['id'])?->id;
    }

    public function unpaid(int $sellerId): array
    {
        $invoices = Invoice::query()
            ->where('collector_id', $sellerId)
            ->where('balance_due', '>', 0)
            ->with(['installments' => fn (Relation $query) => $query->orderBy('sequence')])
            ->orderBy('business_date')->orderBy('id')
            ->get();

        return array_values($invoices->map($this->describe(...))->all());
    }

    public function takenAtSale(int $sellerId): int
    {
        return Decimal::minor((string) Invoice::query()->where('seller_id', $sellerId)->sum('paid_at_sale'));
    }

    /** @return array{uuid: string, device_number: string, customer_id: int, business_date: string, total_minor: int, paid_minor: int, installments: list<array{due_date: string, amount_minor: int}>} */
    private function describe(Invoice $invoice): array
    {
        return [
            'uuid' => $invoice->uuid,
            'device_number' => $invoice->device_number,
            'customer_id' => $invoice->customer_id,
            'business_date' => $invoice->business_date,
            'total_minor' => Decimal::minor($invoice->total),
            'paid_minor' => Decimal::minor($invoice->paid_amount),
            'installments' => array_values($invoice->installments->map(fn (InvoiceInstallment $installment): array => [
                'due_date' => $installment->due_date,
                'amount_minor' => Decimal::minor($installment->amount),
            ])->all()),
        ];
    }
}
