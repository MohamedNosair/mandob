<?php

declare(strict_types=1);

use App\Modules\Invoicing\Domain\InvoiceLine;
use App\Modules\Invoicing\Domain\InvoiceTerms;
use App\Modules\Invoicing\Domain\PaymentStatus;
use App\Modules\Invoicing\Domain\PaymentType;

function terms(PaymentType $type, int $paid, array $installments = [], int $total = 2100, int $lineTotal = 2100): array
{
    return array_keys(new InvoiceTerms($type, $total, $paid, [new InvoiceLine(2000, 1050, $lineTotal)], $installments)->violations());
}

it('accepts amounts that add up', function (PaymentType $type, int $paid, array $installments): void {
    expect(terms($type, $paid, $installments))->toBe([]);
})->with([
    'cash paid in full' => [PaymentType::Cash, 2100, []],
    'deferred with nothing paid' => [PaymentType::Deferred, 0, []],
    'installments with a down payment' => [PaymentType::Installments, 100, [1000, 1000]],
    'installments without a down payment' => [PaymentType::Installments, 0, [2100]],
]);

it('reports amounts that do not add up', function (array $violations, string $field): void {
    expect($violations)->toBe([$field]);
})->with([
    'cash not fully paid' => [fn () => terms(PaymentType::Cash, 2000), 'paid_minor'],
    'deferred with a payment' => [fn () => terms(PaymentType::Deferred, 5), 'paid_minor'],
    'installments one short' => [fn () => terms(PaymentType::Installments, 100, [1000, 999]), 'installments'],
    'installments missing' => [fn () => terms(PaymentType::Installments, 2100), 'installments'],
    'installments on a cash sale' => [fn () => terms(PaymentType::Cash, 2100, [1]), 'installments'],
    'wrong total' => [fn () => terms(PaymentType::Cash, 2000, total: 2000), 'total_minor'],
    'wrong line' => [fn () => terms(PaymentType::Cash, 2000, total: 2000, lineTotal: 2000), 'items'],
]);

it('rounds a fractional quantity half up', function (): void {
    expect(new InvoiceLine(1500, 333, 500)->isPricedCorrectly())->toBeTrue()
        ->and(new InvoiceLine(1500, 333, 499)->isPricedCorrectly())->toBeFalse();
});

it('derives the payment status', function (int $paid, PaymentStatus $status): void {
    expect(PaymentStatus::for(100, $paid))->toBe($status);
})->with([[0, PaymentStatus::Unpaid], [40, PaymentStatus::Partial], [100, PaymentStatus::Paid]]);
