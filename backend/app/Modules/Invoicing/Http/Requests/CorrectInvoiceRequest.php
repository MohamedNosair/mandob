<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Http\Requests;

use App\Modules\Invoicing\Application\Contracts\SubmittedItem;
use App\Modules\Invoicing\Application\Data\InvoiceChange;
use App\Modules\Invoicing\Domain\InvoiceLine;
use App\Modules\Invoicing\Domain\PaymentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

final class CorrectInvoiceRequest extends FormRequest
{
    /** Keeps a quantity times a price inside an integer. */
    private const string AMOUNT = 'max:999999999';

    /** @return array<string, list<string|Enum>> */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:255'],
            'seen_corrections' => ['required', 'integer', 'min:0'],
            'customer_id' => ['required', 'integer', 'min:1'],
            'payment_type' => ['required', Rule::enum(PaymentType::class)],
            'down_payment_minor' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'items' => ['required', 'array', 'list', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'min:1'],
            'items.*.quantity_milli' => ['required', 'integer', 'min:1', self::AMOUNT],
            'items.*.unit_price_minor' => ['required', 'integer', 'min:0', self::AMOUNT],
            'installments' => ['present', 'array', 'list', 'max:60'],
            'installments.*.due_date' => ['required', 'date_format:Y-m-d'],
            'installments.*.amount_minor' => ['required', 'integer', 'min:1', 'max:999999999999'],
        ];
    }

    public function change(): InvoiceChange
    {
        return new InvoiceChange(
            $this->user()->id,
            $this->validated('reason'),
            $this->integer('seen_corrections'),
            $this->integer('customer_id'),
            PaymentType::from($this->validated('payment_type')),
            $this->integer('down_payment_minor'),
            array_map($this->item(...), $this->validated('items')),
            $this->installments(),
        );
    }

    /** @param array<string, mixed> $item */
    private function item(array $item): SubmittedItem
    {
        $line = InvoiceLine::priced((int) $item['quantity_milli'], (int) $item['unit_price_minor']);

        return new SubmittedItem((int) $item['product_id'], $line->quantityMilli, $line->unitPriceMinor, $line->lineTotalMinor);
    }

    /** @return list<array{due_date: string, amount_minor: int}> oldest first */
    private function installments(): array
    {
        $installments = array_map(fn (array $installment): array => [
            'due_date' => (string) $installment['due_date'],
            'amount_minor' => (int) $installment['amount_minor'],
        ], $this->validated('installments'));
        usort($installments, fn (array $one, array $other): int => $one['due_date'] <=> $other['due_date']);

        return $installments;
    }
}
