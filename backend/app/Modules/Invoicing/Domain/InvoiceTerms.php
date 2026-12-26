<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Domain;

/** The amounts of an invoice and the rules that must hold between them. */
final readonly class InvoiceTerms
{
    /**
     * @param  list<InvoiceLine>  $lines
     * @param  list<int>  $installmentsMinor
     */
    public function __construct(
        public PaymentType $paymentType,
        public int $totalMinor,
        public int $paidMinor,
        public array $lines,
        public array $installmentsMinor,
    ) {}

    /** @return array<string, string> message keys by field; empty when everything adds up */
    public function violations(): array
    {
        return array_filter([
            'items' => $this->hasWrongLine() ? 'invoicing.line_total' : null,
            'total_minor' => $this->isTotalWrong() ? 'invoicing.total' : null,
            ...$this->paymentViolations(),
        ]);
    }

    private function hasWrongLine(): bool
    {
        return array_any($this->lines, fn (InvoiceLine $line): bool => ! $line->isPricedCorrectly());
    }

    private function isTotalWrong(): bool
    {
        return $this->totalMinor !== array_sum(array_map(fn (InvoiceLine $line): int => $line->lineTotalMinor, $this->lines));
    }

    /** @return array<string, string|null> */
    private function paymentViolations(): array
    {
        if ($this->paymentType === PaymentType::Installments) {
            $isBalanced = $this->installmentsMinor !== []
                && $this->paidMinor + array_sum($this->installmentsMinor) === $this->totalMinor;

            return ['installments' => $isBalanced ? null : 'invoicing.installments_sum'];
        }

        $expectedPaid = $this->paymentType === PaymentType::Cash ? $this->totalMinor : 0;

        return [
            'paid_minor' => $this->paidMinor === $expectedPaid ? null : "invoicing.paid_{$this->paymentType->value}",
            'installments' => $this->installmentsMinor === [] ? null : 'invoicing.installments_not_allowed',
        ];
    }
}
