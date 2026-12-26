<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure;

use App\Modules\Stock\Application\Contracts\Custody;
use App\Modules\Stock\Application\Contracts\CustodyBalance;
use App\Modules\Stock\Application\Contracts\Sale;
use App\Modules\Stock\Application\Contracts\StockLedger;
use App\Modules\Stock\Application\Data\CustodyLine;
use App\Modules\Stock\Domain\AssignmentStatus;
use App\Modules\Stock\Domain\MovementType;
use App\Modules\Stock\Infrastructure\Models\StockAssignment;
use App\Modules\Stock\Infrastructure\Models\StockMovement;
use App\Shared\Numbers\Decimal;

final readonly class EloquentStockLedger implements StockLedger
{
    public function __construct(private CustodyLines $lines) {}

    public function lockCustody(int $assignmentId, int $sellerId): ?Custody
    {
        $assignment = StockAssignment::query()->where('seller_id', $sellerId)->lockForUpdate()->find($assignmentId);

        return $assignment === null
            ? null
            : new Custody($assignment->id, $sellerId, $assignment->status === AssignmentStatus::Closed->value);
    }

    public function recordSale(Custody $custody, Sale $sale): array
    {
        return $this->record($custody, $sale, null);
    }

    public function correctSale(Custody $custody, Sale $difference, int $adminId): array
    {
        return $this->record($custody, $difference, $adminId);
    }

    /** @return array<int, int> */
    private function record(Custody $custody, Sale $sale, ?int $adminId): array
    {
        // A closed custody was already counted and settled, so its balance says nothing about this sale.
        $missing = $custody->isClosed ? [] : $this->missingQuantities($custody, $sale);

        foreach ($sale->quantitiesMilli as $productId => $milli) {
            $this->move($custody, $sale, $adminId, [MovementType::Sale, $productId, -$milli]);

            if ($custody->isClosed) {
                // The goods were settled as returned or short; take that back now that a sale explains them.
                $this->move($custody, $sale, $adminId, [MovementType::Adjustment, $productId, $milli]);
            }
        }

        return $missing;
    }

    public function currentCustody(int $sellerId): ?CustodyBalance
    {
        $assignment = StockAssignment::query()
            ->where('seller_id', $sellerId)
            ->where('status', '!=', AssignmentStatus::Closed->value)
            ->orderByDesc('business_date')
            ->first();

        if ($assignment === null) {
            return null;
        }

        return new CustodyBalance($assignment->id, $assignment->business_date, array_map(fn (CustodyLine $line): array => [
            'product_id' => $line->productId,
            'assigned_milli' => $line->assignedMilli,
            'balance_milli' => $line->balanceMilli,
        ], array_values($this->lines->of([$assignment->id])[$assignment->id])));
    }

    /** @return array<int, int> */
    private function missingQuantities(Custody $custody, Sale $sale): array
    {
        $balances = StockMovement::query()
            ->where('assignment_id', $custody->assignmentId)
            ->whereIn('product_id', array_keys($sale->quantitiesMilli))
            ->groupBy('product_id')
            ->selectRaw('product_id, SUM(quantity) AS balance')
            ->toBase()
            ->pluck('balance', 'product_id');

        $missing = [];

        foreach ($sale->quantitiesMilli as $productId => $milli) {
            $held = max(0, Decimal::milli((string) ($balances[$productId] ?? '0')));

            if ($milli > $held) {
                $missing[$productId] = $milli - $held;
            }
        }

        return $missing;
    }

    /** @param array{MovementType, int, int} $movement type, product id and signed thousandths */
    private function move(Custody $custody, Sale $sale, ?int $adminId, array $movement): void
    {
        [$type, $productId, $milli] = $movement;

        StockMovement::query()->create([
            'seller_id' => $custody->sellerId,
            'product_id' => $productId,
            'assignment_id' => $custody->assignmentId,
            'invoice_id' => $sale->invoiceId,
            'type' => $type->value,
            'quantity' => Decimal::quantity($milli),
            'created_by' => $adminId,
            'occurred_at' => $sale->occurredAt,
            'created_at' => now(),
        ]);
    }
}
