<?php

declare(strict_types=1);

use App\Modules\Invoicing\Domain\InstallmentPlan;

it('covers the oldest installments first', function (int $collected, array $remaining): void {
    expect(InstallmentPlan::remaining([1000, 500, 700], $collected))->toBe($remaining);
})->with([
    'nothing yet' => [0, [1000, 500, 700]],
    'part of the first' => [400, [600, 500, 700]],
    'exactly the first' => [1000, [0, 500, 700]],
    'into the second' => [1200, [0, 300, 700]],
    'everything' => [2200, [0, 0, 0]],
]);

it('has nothing to say about an invoice without installments', function (): void {
    expect(InstallmentPlan::remaining([], 500))->toBe([]);
});
