<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure;

use App\Modules\Catalog\Application\Contracts\ProductCatalog;
use App\Modules\Customers\Application\Contracts\CustomerDirectory;
use App\Modules\Customers\Application\Contracts\CustomerRef;
use App\Modules\Invoicing\Application\Data\InvoiceChange;
use App\Modules\Invoicing\Application\Data\StoredInvoice;
use App\Modules\Invoicing\Application\Ports\InvoiceEditor;
use App\Modules\Invoicing\Domain\PaymentStatus;
use App\Modules\Invoicing\Infrastructure\Models\Invoice;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceInstallment;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceItem;
use App\Shared\Numbers\Decimal;
use Illuminate\Support\Str;

final readonly class EloquentInvoiceEditor implements InvoiceEditor
{
    public function __construct(private CustomerDirectory $customers, private ProductCatalog $catalog) {}

    public function custodyOf(string $uuid): array
    {
        $invoice = Invoice::query()->where('uuid', $uuid)->firstOrFail(['assignment_id', 'seller_id']);

        return ['assignment_id' => $invoice->assignment_id, 'seller_id' => $invoice->seller_id];
    }

    public function lock(string $uuid): StoredInvoice
    {
        $invoice = Invoice::query()->where('uuid', $uuid)->lockForUpdate()->firstOrFail();

        return new StoredInvoice(
            $invoice->id,
            $invoice->corrections()->count(),
            $invoice->customer_id,
            $invoice->payment_type,
            Decimal::minor($invoice->total),
            Decimal::minor($invoice->paid_at_sale),
            array_values($invoice->items()->orderBy('id')->get()->map($this->item(...))->all()),
            array_values($invoice->installments()->orderBy('sequence')->get()->map(fn (InvoiceInstallment $installment): array => [
                'due_date' => $installment->due_date,
                'amount_minor' => Decimal::minor($installment->amount),
            ])->all()),
        );
    }

    public function change(StoredInvoice $before, InvoiceChange $change, CustomerRef $customer, int $collectedMinor): void
    {
        $invoice = Invoice::query()->findOrFail($before->id);
        $paidMinor = $change->paidAtSaleMinor() + $collectedMinor;

        $this->keep($invoice, $before, $change);
        $invoice->forceFill([
            'customer_id' => $customer->id,
            'area_id' => $customer->areaId,
            'payment_type' => $change->paymentType->value,
            'payment_status' => PaymentStatus::for($change->totalMinor(), $paidMinor),
            'total' => Decimal::money($change->totalMinor()),
            'paid_at_sale' => Decimal::money($change->paidAtSaleMinor()),
            'paid_amount' => Decimal::money($paidMinor),
        ])->save();
        $this->replaceItems($invoice, $before, $change);
        $this->replaceInstallments($invoice, $change);
    }

    private function keep(Invoice $invoice, StoredInvoice $before, InvoiceChange $change): void
    {
        $invoice->corrections()->create([
            'corrected_by' => $change->adminId,
            'reason' => $change->reason,
            'corrected_at' => now(),
            'data' => [
                'customer_id' => $before->customerId,
                'customer_name' => $this->customers->names([$before->customerId])[$before->customerId],
                'payment_type' => $before->paymentType,
                'total_minor' => $before->totalMinor,
                'paid_minor' => $before->paidAtSaleMinor,
                'items' => $before->items,
                'installments' => $before->installments,
            ],
        ]);
    }

    private function replaceItems(Invoice $invoice, StoredInvoice $before, InvoiceChange $change): void
    {
        // A product that stays keeps the name it was sold under.
        $names = array_column($before->items, 'product_name', 'product_id')
            + array_column($this->catalog->find(array_column($change->items, 'productId')), 'name', 'id');
        $invoice->items()->delete();

        foreach ($change->items as $item) {
            $invoice->items()->create([
                'product_id' => $item->productId,
                'product_name' => $names[$item->productId],
                'quantity' => Decimal::quantity($item->quantityMilli),
                'unit_price' => Decimal::money($item->unitPriceMinor),
                'line_total' => Decimal::money($item->lineTotalMinor),
            ]);
        }
    }

    private function replaceInstallments(Invoice $invoice, InvoiceChange $change): void
    {
        $invoice->installments()->delete();

        foreach ($change->installments as $index => $installment) {
            $invoice->installments()->create([
                'uuid' => (string) Str::uuid(),
                'sequence' => $index + 1,
                'due_date' => $installment['due_date'],
                'amount' => Decimal::money($installment['amount_minor']),
            ]);
        }
    }

    /** @return array{product_id: int, product_name: string, quantity_milli: int, unit_price_minor: int} */
    private function item(InvoiceItem $item): array
    {
        return [
            'product_id' => $item->product_id,
            'product_name' => $item->product_name,
            'quantity_milli' => Decimal::milli($item->quantity),
            'unit_price_minor' => Decimal::minor($item->unit_price),
        ];
    }
}
