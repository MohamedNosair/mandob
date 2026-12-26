<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure;

use App\Modules\Invoicing\Application\Contracts\CustomerDebt;
use App\Modules\Invoicing\Application\Contracts\Debts;
use App\Modules\Invoicing\Domain\InstallmentPlan;
use App\Modules\Invoicing\Infrastructure\Models\Invoice;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceInstallment;
use App\Shared\Numbers\Decimal;
use Illuminate\Support\Collection;

/** Reads every open invoice, so that the oldest-first rule lives in InstallmentPlan only. */
final class EloquentDebts implements Debts
{
    public function byCustomer(string $today, ?int $collectorId): array
    {
        $debts = Invoice::query()
            ->where('balance_due', '>', 0)
            ->where(array_filter(['collector_id' => $collectorId]))
            ->with('installments')
            ->get()
            ->groupBy('customer_id')
            ->map(fn (Collection $invoices, int $customerId): CustomerDebt => $this->debtOf($customerId, $invoices, $today))
            ->all();

        usort($debts, fn (CustomerDebt $a, CustomerDebt $b): int => [$b->overdueMinor, $b->balanceMinor, $a->customerId] <=> [$a->overdueMinor, $a->balanceMinor, $b->customerId]);

        return $debts;
    }

    /** @param Collection<int, Invoice> $invoices */
    private function debtOf(int $customerId, Collection $invoices, string $today): CustomerDebt
    {
        $owed = $invoices->flatMap($this->owedByDate(...));
        $overdue = $owed->filter(fn (array $installment): bool => $installment['due_date'] < $today);

        return new CustomerDebt(
            $customerId,
            $invoices->count(),
            (int) $invoices->sum(fn (Invoice $invoice): int => Decimal::minor($invoice->balance_due)),
            (int) $overdue->sum('owed_minor'),
            (int) $owed->where('due_date', $today)->sum('owed_minor'),
            $overdue->min('due_date'),
        );
    }

    /** @return list<array{due_date: string, owed_minor: int}> */
    private function owedByDate(Invoice $invoice): array
    {
        $installments = $invoice->installments->sortBy('sequence')->values();
        $remaining = InstallmentPlan::remaining(
            array_values($installments->map(fn (InvoiceInstallment $installment): int => Decimal::minor($installment->amount))->all()),
            Decimal::minor($invoice->paid_amount) - Decimal::minor($invoice->paid_at_sale),
        );
        $owed = $installments->map(fn (InvoiceInstallment $installment, int $index): array => ['due_date' => $installment->due_date, 'owed_minor' => $remaining[$index]]);

        return array_values($owed->where('owed_minor', '>', 0)->all());
    }
}
