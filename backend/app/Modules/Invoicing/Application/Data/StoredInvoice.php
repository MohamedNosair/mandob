<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Data;

/** A stored invoice, held until the transaction ends. */
final readonly class StoredInvoice
{
    /**
     * @param  list<array{product_id: int, product_name: string, quantity_milli: int, unit_price_minor: int}>  $items
     * @param  list<array{due_date: string, amount_minor: int}>  $installments
     */
    public function __construct(
        public int $id,
        public int $corrections,
        public int $customerId,
        public string $paymentType,
        public int $totalMinor,
        public int $paidAtSaleMinor,
        public array $items,
        public array $installments,
    ) {}

    public function isAlready(InvoiceChange $change): bool
    {
        $items = array_map(fn (array $item): array => [$item['quantity_milli'], $item['unit_price_minor']], array_column($this->items, null, 'product_id'));
        $wanted = [];

        foreach ($change->items as $item) {
            $wanted[$item->productId] = [$item->quantityMilli, $item->unitPriceMinor];
        }

        return [$this->customerId, $this->paymentType, $this->paidAtSaleMinor] === [$change->customerId, $change->paymentType->value, $change->paidAtSaleMinor()]
            && $items == $wanted
            && $this->installments == $change->installments;
    }

    /** @return array<int, int> how much more of each product was sold than the invoice said, below zero for less */
    public function soldMore(InvoiceChange $change): array
    {
        $more = array_map(fn (int $milli): int => -$milli, array_column($this->items, 'quantity_milli', 'product_id'));

        foreach ($change->items as $item) {
            $more[$item->productId] = ($more[$item->productId] ?? 0) + $item->quantityMilli;
        }

        return array_filter($more);
    }
}
