<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure;

use App\Modules\Stock\Domain\MovementType;
use App\Modules\Stock\Infrastructure\Models\StockMovement;
use App\Shared\Numbers\Decimal;

/** Adds up the ledger: what was handed over and what is left, per product. */
final class CustodyLines
{
    /**
     * @param  list<int>  $assignmentIds
     * @return array<int, list<array{product_id: int, assigned_milli: int, balance_milli: int}>> keyed by assignment id
     */
    public function of(array $assignmentIds): array
    {
        $rows = StockMovement::query()
            ->whereIn('assignment_id', $assignmentIds)
            ->groupBy('assignment_id', 'product_id')
            ->orderBy('product_id')
            ->selectRaw('assignment_id, product_id, SUM(quantity) AS balance, SUM(CASE WHEN type = ? THEN quantity ELSE 0 END) AS assigned', [MovementType::Assign->value])
            ->toBase()
            ->get();

        $lines = array_fill_keys($assignmentIds, []);

        foreach ($rows as $row) {
            $lines[(int) $row->assignment_id][] = [
                'product_id' => (int) $row->product_id,
                'assigned_milli' => Decimal::milli((string) $row->assigned),
                'balance_milli' => Decimal::milli((string) $row->balance),
            ];
        }

        return $lines;
    }
}
