<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure;

use App\Modules\Invoicing\Application\Contracts\InvoiceBook;
use App\Modules\Invoicing\Application\Contracts\InvoiceDetails;
use App\Modules\Invoicing\Application\Contracts\InvoiceFilter;
use App\Modules\Invoicing\Application\Contracts\InvoicePage;
use App\Modules\Invoicing\Application\Contracts\InvoiceSummary;
use App\Modules\Invoicing\Domain\InstallmentPlan;
use App\Modules\Invoicing\Infrastructure\Models\Invoice;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceCorrection;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceInstallment;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceItem;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceReviewFlag;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceTransfer;
use App\Shared\Numbers\Decimal;
use Illuminate\Database\Eloquent\Builder;

final class EloquentInvoiceBook implements InvoiceBook
{
    private const int PER_PAGE = 50;

    public function page(InvoiceFilter $filter, int $page): InvoicePage
    {
        $found = $this->newest($filter)->paginate(self::PER_PAGE, page: $page);

        return new InvoicePage(array_map($this->summarize(...), array_values($found->items())), $found->currentPage(), $found->lastPage(), $found->total());
    }

    public function latest(InvoiceFilter $filter, int $limit): array
    {
        return array_values($this->newest($filter)->limit($limit)->get()->map($this->summarize(...))->all());
    }

    public function totals(InvoiceFilter $filter): array
    {
        return $this->matching($filter)
            ->groupBy('payment_type')
            ->selectRaw('payment_type, COUNT(*) AS invoices, SUM(total) AS total, SUM(balance_due) AS balance')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row): array => [(string) $row->payment_type => [
                'count' => (int) $row->invoices,
                'total_minor' => Decimal::minor((string) $row->total),
                'balance_minor' => Decimal::minor((string) $row->balance),
            ]])
            ->all();
    }

    public function get(string $uuid): InvoiceDetails
    {
        $invoice = Invoice::query()->where('uuid', $uuid)->with(['items', 'installments', 'reviewFlags', 'transfers', 'corrections'])->firstOrFail();

        return new InvoiceDetails(
            $this->summarize($invoice),
            $invoice->collector_id,
            $invoice->issued_at->toDateTimeImmutable(),
            $invoice->received_at->toDateTimeImmutable(),
            Decimal::minor($invoice->paid_at_sale),
            array_values($invoice->items->sortBy('id')->map($this->item(...))->all()),
            $this->installments($invoice),
            array_values($invoice->reviewFlags->sortBy('id')->map($this->flag(...))->all()),
            array_values($invoice->transfers->sortBy('id')->map($this->transfer(...))->all()),
            $invoice->corrected_at?->toDateTimeImmutable(),
            array_values($invoice->corrections->sortBy('id')->map(fn (InvoiceCorrection $correction): array => [
                'corrected_by' => $correction->corrected_by,
                'corrected_at' => $correction->corrected_at->format(DATE_ATOM),
                'reason' => $correction->reason,
                'before' => $correction->data,
            ])->all()),
        );
    }

    /** @return Builder<Invoice> */
    private function newest(InvoiceFilter $filter): Builder
    {
        return $this->matching($filter)->with('reviewFlags')->orderByDesc('business_date')->orderByDesc('id');
    }

    /** @return Builder<Invoice> */
    private function matching(InvoiceFilter $filter): Builder
    {
        $like = '%'.addcslashes((string) $filter->search, '%_\\').'%';

        return Invoice::query()
            ->where(array_filter(['seller_id' => $filter->sellerId, 'area_id' => $filter->areaId, 'customer_id' => $filter->customerId, 'payment_type' => $filter->paymentType]))
            ->when($filter->from, fn (Builder $query, string $from) => $query->where('business_date', '>=', $from))
            ->when($filter->to, fn (Builder $query, string $to) => $query->where('business_date', '<=', $to))
            ->when($filter->search, fn (Builder $query) => $query->where(fn (Builder $either) => $either
                ->whereAny(['invoice_number', 'device_number'], 'like', $like)
                ->orWhereIn('customer_id', $filter->searchCustomerIds)))
            ->when($filter->isPaid !== null, fn (Builder $query) => $query->where('balance_due', $filter->isPaid ? '=' : '>', 0))
            ->when($filter->needsReview, fn (Builder $query) => $query->whereHas('reviewFlags', fn (Builder $flags) => $flags->whereNull('reviewed_at')));
    }

    private function summarize(Invoice $invoice): InvoiceSummary
    {
        return new InvoiceSummary(
            $invoice->id,
            $invoice->uuid,
            $invoice->invoice_number,
            $invoice->device_number,
            $invoice->seller_id,
            $invoice->customer_id,
            $invoice->area_id,
            $invoice->business_date,
            $invoice->payment_type,
            $invoice->payment_status,
            Decimal::minor($invoice->total),
            Decimal::minor($invoice->balance_due),
            array_values($invoice->reviewFlags->whereNull('reviewed_at')->sortBy('id')->pluck('reason')->all()),
        );
    }

    /** @return list<array{due_date: string, amount_minor: int, remaining_minor: int}> */
    private function installments(Invoice $invoice): array
    {
        $installments = $invoice->installments->sortBy('sequence')->values();
        $amounts = array_values($installments->map(fn (InvoiceInstallment $installment): int => Decimal::minor($installment->amount))->all());
        $remaining = InstallmentPlan::remaining($amounts, Decimal::minor($invoice->paid_amount) - Decimal::minor($invoice->paid_at_sale));

        return array_values($installments->map(fn (InvoiceInstallment $installment, int $index): array => [
            'due_date' => $installment->due_date,
            'amount_minor' => $amounts[$index],
            'remaining_minor' => $remaining[$index],
        ])->all());
    }

    /** @return array{product_id: int, product_name: string, quantity_milli: int, unit_price_minor: int, line_total_minor: int} */
    private function item(InvoiceItem $item): array
    {
        return [
            'product_id' => $item->product_id,
            'product_name' => $item->product_name,
            'quantity_milli' => Decimal::milli($item->quantity),
            'unit_price_minor' => Decimal::minor($item->unit_price),
            'line_total_minor' => Decimal::minor($item->line_total),
        ];
    }

    /** @return array{reason: string, details: list<array<string, int>>|null, reviewed_at: string|null, reviewed_by: int|null} */
    private function flag(InvoiceReviewFlag $flag): array
    {
        return ['reason' => $flag->reason, 'details' => $flag->details, 'reviewed_at' => $flag->reviewed_at?->format(DATE_ATOM), 'reviewed_by' => $flag->reviewed_by];
    }

    /** @return array{from_id: int, to_id: int, moved_by: int, moved_at: string} */
    private function transfer(InvoiceTransfer $transfer): array
    {
        return ['from_id' => $transfer->from_id, 'to_id' => $transfer->to_id, 'moved_by' => $transfer->moved_by, 'moved_at' => $transfer->moved_at->format(DATE_ATOM)];
    }
}
