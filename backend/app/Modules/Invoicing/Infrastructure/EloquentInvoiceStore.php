<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure;

use App\Modules\Customers\Application\Contracts\CustomerRef;
use App\Modules\Invoicing\Application\Contracts\IngestedInvoice;
use App\Modules\Invoicing\Application\Data\NewInvoice;
use App\Modules\Invoicing\Application\Data\ReviewFlag;
use App\Modules\Invoicing\Application\Ports\InvoiceStore;
use App\Modules\Invoicing\Infrastructure\Models\Invoice;
use App\Shared\Numbers\Decimal;

final readonly class EloquentInvoiceStore implements InvoiceStore
{
    public function __construct(private InvoiceNumbers $numbers) {}

    public function findDuplicate(string $uuid, int $sellerId): ?IngestedInvoice
    {
        $invoice = Invoice::query()->where(['uuid' => $uuid, 'seller_id' => $sellerId])->first();

        return $invoice === null ? null : $this->describe($invoice, isDuplicate: true);
    }

    public function add(NewInvoice $invoice, CustomerRef $customer): int
    {
        $submitted = $invoice->submitted;

        $record = new Invoice([
            'uuid' => $submitted->uuid,
            'device_number' => $submitted->deviceNumber,
            'seller_id' => $invoice->device->sellerId,
            'collector_id' => $invoice->device->sellerId,
            'device_id' => $invoice->device->deviceId,
            'customer_id' => $customer->id,
            'area_id' => $customer->areaId,
            'assignment_id' => $submitted->assignmentId,
            'business_date' => $submitted->businessDate,
            'payment_type' => $submitted->paymentType,
            'total' => Decimal::money($submitted->totalMinor),
            'issued_at' => $submitted->issuedAt,
            'received_at' => now(),
            'corrected_at' => $submitted->correctedAt,
        ])->forceFill([
            'invoice_number' => $this->numbers->next((int) substr($submitted->businessDate, 0, 4)),
            'payment_status' => $invoice->paymentStatus,
            'paid_at_sale' => Decimal::money($submitted->paidMinor),
            'paid_amount' => Decimal::money($submitted->paidMinor),
        ]);
        $record->save();

        $this->addLines($record, $invoice);

        return $record->id;
    }

    public function changeCustomer(int $fromId, int $toId): void
    {
        Invoice::query()->where('customer_id', $fromId)->update(['customer_id' => $toId]);
    }

    public function flag(int $invoiceId, array $flags): IngestedInvoice
    {
        $invoice = Invoice::query()->findOrFail($invoiceId);
        $invoice->reviewFlags()->createMany(array_map(fn (ReviewFlag $flag): array => [
            'reason' => $flag->reason->value,
            'details' => $flag->details,
            'created_at' => now(),
        ], $flags));

        return $this->describe($invoice, isDuplicate: false);
    }

    private function addLines(Invoice $record, NewInvoice $invoice): void
    {
        foreach ($invoice->submitted->items as $item) {
            $record->items()->create([
                'product_id' => $item->productId,
                'product_name' => $invoice->products[$item->productId]->name,
                'quantity' => Decimal::quantity($item->quantityMilli),
                'unit_price' => Decimal::money($item->unitPriceMinor),
                'line_total' => Decimal::money($item->lineTotalMinor),
            ]);
        }

        foreach ($invoice->submitted->installments as $installment) {
            $record->installments()->create([
                'uuid' => $installment->uuid,
                'sequence' => $installment->sequence,
                'due_date' => $installment->dueDate,
                'amount' => Decimal::money($installment->amountMinor),
            ]);
        }
    }

    private function describe(Invoice $invoice, bool $isDuplicate): IngestedInvoice
    {
        $reasons = $invoice->reviewFlags()->orderBy('id')->pluck('reason')->all();

        return new IngestedInvoice($invoice->id, $invoice->customer_id, $invoice->invoice_number, array_values($reasons), $isDuplicate);
    }
}
