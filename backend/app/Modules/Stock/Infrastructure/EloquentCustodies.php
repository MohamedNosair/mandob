<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure;

use App\Modules\Stock\Application\Data\CustodyChange;
use App\Modules\Stock\Application\Data\CustodyRecord;
use App\Modules\Stock\Application\Data\NewCustody;
use App\Modules\Stock\Application\Data\Settlement;
use App\Modules\Stock\Application\Ports\Custodies;
use App\Modules\Stock\Domain\AssignmentStatus;
use App\Modules\Stock\Domain\MovementType;
use App\Modules\Stock\Infrastructure\Models\StockAssignment;
use App\Modules\Stock\Infrastructure\Models\StockAssignmentItem;
use App\Modules\Stock\Infrastructure\Models\StockMovement;
use App\Shared\Numbers\Decimal;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentCustodies implements Custodies
{
    private const int PER_PAGE = 30;

    public function __construct(private CustodyLines $lines) {}

    public function hand(NewCustody $custody): void
    {
        $assignment = StockAssignment::query()->create([
            'seller_id' => $custody->sellerId,
            'business_date' => $custody->businessDate,
            'assigned_by' => $custody->adminId,
            'assigned_at' => now(),
            'notes' => $custody->notes,
        ]);

        foreach ($custody->quantitiesMilli as $productId => $milli) {
            StockAssignmentItem::query()->create(['assignment_id' => $assignment->id, 'product_id' => $productId, 'quantity_assigned' => Decimal::quantity($milli)]);
            $this->move($assignment->id, $custody->sellerId, $custody->adminId, [MovementType::Assign, $productId, $milli]);
        }
    }

    public function get(int $custodyId): CustodyRecord
    {
        return $this->describe([StockAssignment::query()->findOrFail($custodyId)])[0];
    }

    public function lock(int $custodyId): CustodyRecord
    {
        $sellerId = StockAssignment::query()->findOrFail($custodyId, ['seller_id'])->seller_id;
        $custodies = StockAssignment::query()->where('seller_id', $sellerId)->orderBy('id')->lockForUpdate()->get();

        return $this->describe([$custodies->findOrFail($custodyId)])[0];
    }

    public function onDate(string $businessDate): array
    {
        return $this->describe(array_values(StockAssignment::query()->where('business_date', $businessDate)->orderBy('id')->get()->all()));
    }

    public function openBefore(string $businessDate): array
    {
        return $this->describe(array_values($this->open()->where('business_date', '<', $businessDate)->orderBy('business_date')->orderBy('id')->get()->all()));
    }

    public function ofSeller(int $sellerId, int $page): array
    {
        $found = StockAssignment::query()->where('seller_id', $sellerId)->orderByDesc('business_date')->orderByDesc('id')->paginate(self::PER_PAGE, page: $page);

        return [
            'custodies' => $this->describe(array_values($found->items())),
            'meta' => ['current_page' => $found->currentPage(), 'last_page' => $found->lastPage(), 'total' => $found->total()],
        ];
    }

    public function hasOpenBefore(int $sellerId, string $businessDate): bool
    {
        return $this->open()->where('seller_id', $sellerId)->where('business_date', '<', $businessDate)->exists();
    }

    public function correct(CustodyRecord $custody, array $deltasMilli, int $adminId): void
    {
        foreach ($deltasMilli as $productId => $milli) {
            $total = ($custody->lines[$productId]->assignedMilli ?? 0) + $milli;
            StockAssignmentItem::query()->updateOrCreate(['assignment_id' => $custody->id, 'product_id' => $productId], ['quantity_assigned' => Decimal::quantity($total)]);
            $this->move($custody->id, $custody->sellerId, $adminId, [MovementType::Correction, $productId, $milli]);
        }
    }

    public function changes(int $custodyId): array
    {
        return array_values(StockMovement::query()
            ->where(['assignment_id' => $custodyId, 'type' => MovementType::Correction->value])
            ->orderBy('id')
            ->get()
            ->map(fn (StockMovement $movement): CustodyChange => new CustodyChange(
                $movement->product_id,
                Decimal::milli($movement->quantity),
                (int) $movement->created_by,
                $movement->created_at->toDateTimeImmutable(),
            ))
            ->all());
    }

    public function settle(CustodyRecord $custody, array $returnedMilli, Settlement $settlement): void
    {
        foreach ($custody->lines as $productId => $line) {
            $returned = $returnedMilli[$productId];
            $short = $line->balanceMilli - $returned;
            $this->move($custody->id, $custody->sellerId, $settlement->adminId, [MovementType::Return, $productId, -$returned]);
            $this->move($custody->id, $custody->sellerId, $settlement->adminId, [MovementType::Adjustment, $productId, -$short]);
            StockAssignmentItem::query()->where(['assignment_id' => $custody->id, 'product_id' => $productId])
                ->update(['quantity_returned' => Decimal::quantity($returned), 'quantity_short' => Decimal::quantity($short)]);
        }

        StockAssignment::query()->findOrFail($custody->id)->forceFill([
            'status' => AssignmentStatus::Closed->value,
            'closed_at' => now(),
            'closed_by' => $settlement->adminId,
            'cash_expected' => Decimal::money($settlement->cashExpectedMinor),
            'cash_received' => Decimal::money($settlement->cashReceivedMinor),
            'settlement_notes' => $settlement->notes,
        ])->save();
    }

    public function settledCash(array $sellerIds): array
    {
        return StockAssignment::query()->whereIn('seller_id', $sellerIds)->whereNotNull('cash_expected')->groupBy('seller_id')
            ->selectRaw('seller_id, SUM(cash_expected) AS cash, MAX(closed_at) AS last_at')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row): array => [(int) $row->seller_id => [
                'cash_minor' => Decimal::minor((string) $row->cash),
                'last_at' => new DateTimeImmutable((string) $row->last_at),
            ]])
            ->all();
    }

    /** @param array{MovementType, int, int} $movement type, product id and signed thousandths */
    private function move(int $assignmentId, int $sellerId, int $adminId, array $movement): void
    {
        [$type, $productId, $milli] = $movement;

        if ($milli === 0) {
            return;
        }

        StockMovement::query()->create([
            'assignment_id' => $assignmentId,
            'seller_id' => $sellerId,
            'product_id' => $productId,
            'type' => $type->value,
            'quantity' => Decimal::quantity($milli),
            'created_by' => $adminId,
            'occurred_at' => now(),
            'created_at' => now(),
        ]);
    }

    /** @return Builder<StockAssignment> */
    private function open(): Builder
    {
        return StockAssignment::query()->where('status', '!=', AssignmentStatus::Closed->value);
    }

    /**
     * @param  list<StockAssignment>  $assignments
     * @return list<CustodyRecord>
     */
    private function describe(array $assignments): array
    {
        $lines = $this->lines->of(array_map(fn (StockAssignment $assignment): int => $assignment->id, $assignments));

        return array_map(fn (StockAssignment $assignment): CustodyRecord => new CustodyRecord(
            $assignment->id,
            $assignment->seller_id,
            $assignment->business_date,
            $assignment->status === AssignmentStatus::Closed->value,
            $assignment->notes,
            $this->settlementOf($assignment),
            $lines[$assignment->id],
        ), $assignments);
    }

    private function settlementOf(StockAssignment $assignment): ?Settlement
    {
        return $assignment->cash_expected === null ? null : new Settlement(
            (int) $assignment->closed_by,
            Decimal::minor($assignment->cash_expected),
            Decimal::minor((string) $assignment->cash_received),
            $assignment->settlement_notes,
        );
    }
}
