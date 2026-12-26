<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure;

use App\Modules\Stock\Application\Data\CustodyLine;
use App\Modules\Stock\Domain\MovementType;
use App\Modules\Stock\Infrastructure\Models\StockMovement;
use App\Shared\Numbers\Decimal;

/** Adds up the ledger of custodies, per product. */
final class CustodyLines
{
    /**
     * @param  list<int>  $assignmentIds
     * @return array<int, array<int, CustodyLine>> by assignment id, then by product id
     */
    public function of(array $assignmentIds): array
    {
        $rows = StockMovement::query()
            ->whereIn('assignment_id', $assignmentIds)
            ->groupBy('assignment_id', 'product_id', 'type')
            ->orderBy('product_id')
            ->selectRaw('assignment_id, product_id, type, SUM(quantity) AS quantity')
            ->toBase()
            ->get();

        $lines = array_fill_keys($assignmentIds, []);

        foreach ($rows->groupBy(['assignment_id', 'product_id']) as $assignmentId => $products) {
            foreach ($products as $productId => $movements) {
                $line = $this->line((int) $productId, $movements->pluck('quantity', 'type')->map(fn (mixed $sum): int => Decimal::milli((string) $sum))->all());

                // A product that was handed over by mistake and corrected to nothing.
                if ($line->assignedMilli !== 0 || $line->soldMilli !== 0) {
                    $lines[(int) $assignmentId][(int) $productId] = $line;
                }
            }
        }

        return $lines;
    }

    /** @param array<string, int> $sums by movement type */
    private function line(int $productId, array $sums): CustodyLine
    {
        $sum = fn (MovementType $type): int => $sums[$type->value] ?? 0;

        return new CustodyLine(
            $productId,
            $sum(MovementType::Assign) + $sum(MovementType::Correction),
            -$sum(MovementType::Sale),
            -$sum(MovementType::Return),
            -$sum(MovementType::Adjustment),
            array_sum($sums),
        );
    }
}
