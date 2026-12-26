<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Application\UseCases;

use App\Modules\Customers\Application\Contracts\CustomerDirectory;
use App\Modules\Invoicing\Application\Contracts\CustomerDebt;
use App\Modules\Invoicing\Application\Contracts\Debts;
use App\Modules\Reporting\Application\Names;
use App\Shared\Time\BusinessDay;

/** Who owes what, and what is late. */
final readonly class ListDebts
{
    private const int PER_PAGE = 50;

    public function __construct(
        private Debts $debts,
        private CustomerDirectory $customers,
        private Names $names,
        private BusinessDay $day,
    ) {}

    /** @return array{data: list<array<string, mixed>>, meta: array<string, int>, totals: array<string, int>} */
    public function handle(?int $collectorId, ?string $search, bool $onlyOverdue, int $page): array
    {
        $debts = $this->debts->byCustomer($this->day->today(), $collectorId);

        if ($search !== null) {
            $matching = array_flip($this->customers->matching($search));
            $debts = array_filter($debts, fn (CustomerDebt $debt): bool => isset($matching[$debt->customerId]));
        }

        if ($onlyOverdue) {
            $debts = array_filter($debts, fn (CustomerDebt $debt): bool => $debt->overdueMinor > 0);
        }

        return [
            'data' => $this->describe(array_slice($debts, ($page - 1) * self::PER_PAGE, self::PER_PAGE)),
            'meta' => ['current_page' => $page, 'last_page' => max(1, (int) ceil(count($debts) / self::PER_PAGE)), 'total' => count($debts)],
            'totals' => [
                'balance_minor' => array_sum(array_column($debts, 'balanceMinor')),
                'overdue_minor' => array_sum(array_column($debts, 'overdueMinor')),
                'due_today_minor' => array_sum(array_column($debts, 'dueTodayMinor')),
            ],
        ];
    }

    /**
     * @param  array<CustomerDebt>  $debts
     * @return list<array<string, mixed>>
     */
    private function describe(array $debts): array
    {
        $contacts = $this->customers->contacts(array_column($debts, 'customerId'));
        $areas = $this->names->areas();

        return array_map(fn (CustomerDebt $debt): array => [
            'customer_id' => $debt->customerId,
            'customer_name' => $contacts[$debt->customerId]['name'],
            'phone' => $contacts[$debt->customerId]['phone'],
            'area_name' => $areas[$contacts[$debt->customerId]['area_id']],
            'invoice_count' => $debt->invoiceCount,
            'balance_minor' => $debt->balanceMinor,
            'overdue_minor' => $debt->overdueMinor,
            'due_today_minor' => $debt->dueTodayMinor,
            'overdue_since' => $debt->overdueSince,
        ], array_values($debts));
    }
}
