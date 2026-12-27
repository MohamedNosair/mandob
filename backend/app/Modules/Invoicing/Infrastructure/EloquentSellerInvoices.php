<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure;

use App\Modules\Invoicing\Application\Contracts\SellerInvoices;
use App\Modules\Invoicing\Infrastructure\Models\Invoice;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceInstallment;
use App\Shared\Numbers\Decimal;
use Illuminate\Database\Eloquent\Builder;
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

    public function latest(int $sellerId, int $limit): array
    {
        $invoices = Invoice::query()->where('seller_id', $sellerId)->orderByDesc('issued_at')->orderByDesc('id')->limit($limit)->get();

        return array_values($invoices->map(fn (Invoice $invoice): array => [
            'uuid' => $invoice->uuid,
            'device_number' => $invoice->device_number,
            'customer_id' => $invoice->customer_id,
            'business_date' => $invoice->business_date,
            'issued_at' => $invoice->issued_at->toIso8601ZuluString('millisecond'),
            'payment_type' => $invoice->payment_type,
            'total_minor' => Decimal::minor($invoice->total),
            'paid_minor' => Decimal::minor($invoice->paid_at_sale),
        ])->all());
    }

    public function takenAtSale(array $sellerIds): array
    {
        return Invoice::query()->whereIn('seller_id', $sellerIds)->groupBy('seller_id')
            ->selectRaw('seller_id, SUM(paid_at_sale) AS taken')
            ->toBase()
            ->pluck('taken', 'seller_id')
            ->map(fn (mixed $sum): int => Decimal::minor((string) $sum))
            ->all();
    }

    public function takenAtSaleAfter(array $after): array
    {
        $rows = Invoice::query()
            ->whereIn('seller_id', array_keys($after))
            ->where(function (Builder $query) use ($after): void {
                foreach ($after as $sellerId => $moment) {
                    $query->orWhere(fn (Builder $own) => $own->where('seller_id', $sellerId)
                        ->when($moment, fn (Builder $late) => $late->where('received_at', '>', $moment)));
                }
            })
            ->groupBy('seller_id', 'payment_type')
            ->selectRaw('seller_id, payment_type, SUM(paid_at_sale) AS taken')
            ->toBase()
            ->get();

        $taken = [];

        foreach ($rows as $row) {
            $taken[(int) $row->seller_id][(string) $row->payment_type] = Decimal::minor((string) $row->taken);
        }

        return $taken;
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
