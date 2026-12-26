<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure;

use App\Modules\Stock\Application\Data\NewCustody;
use App\Modules\Stock\Application\Ports\Custodies;
use App\Modules\Stock\Domain\MovementType;
use App\Modules\Stock\Infrastructure\Models\StockAssignment;
use App\Modules\Stock\Infrastructure\Models\StockAssignmentItem;
use App\Modules\Stock\Infrastructure\Models\StockMovement;
use App\Shared\Numbers\Decimal;

final readonly class EloquentCustodies implements Custodies
{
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
            $line = ['assignment_id' => $assignment->id, 'product_id' => $productId];
            StockAssignmentItem::query()->create([...$line, 'quantity_assigned' => Decimal::quantity($milli)]);
            StockMovement::query()->create([
                ...$line,
                'seller_id' => $custody->sellerId,
                'type' => MovementType::Assign->value,
                'quantity' => Decimal::quantity($milli),
                'occurred_at' => now(),
                'created_at' => now(),
            ]);
        }
    }

    public function onDate(string $businessDate): array
    {
        $assignments = StockAssignment::query()->where('business_date', $businessDate)->orderBy('id')->get();
        $lines = $this->lines->of(array_values($assignments->modelKeys()));

        return array_values($assignments->map(fn (StockAssignment $assignment): array => [
            'id' => $assignment->id,
            'seller_id' => $assignment->seller_id,
            'status' => $assignment->status,
            'notes' => $assignment->notes,
            'lines' => $lines[$assignment->id],
        ])->all());
    }
}
