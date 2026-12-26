<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure;

use App\Modules\Stock\Application\Ports\Store;
use App\Modules\Stock\Domain\MovementType;
use App\Modules\Stock\Infrastructure\Models\StockMovement;
use App\Modules\Stock\Infrastructure\Models\StoreEntry;
use App\Shared\Numbers\Decimal;
use Illuminate\Database\Eloquent\Builder;

final class EloquentStore implements Store
{
    /** Sales and shortages happen outside: the goods had already left the store. */
    private const array THROUGH_THE_STORE = [MovementType::Assign->value, MovementType::Correction->value, MovementType::Return->value];

    public function balances(): array
    {
        $out = $this->sums(StockMovement::query()->whereIn('type', self::THROUGH_THE_STORE));
        $balances = $this->sums(StoreEntry::query());

        foreach ($balances as $productId => $entered) {
            $balances[$productId] = $entered - ($out[$productId] ?? 0);
        }

        return $balances;
    }

    public function count(int $productId, int $quantityMilli, int $adminId): void
    {
        $entered = $this->sums(StoreEntry::query()->where('product_id', $productId))[$productId] ?? 0;
        $out = $this->sums(StockMovement::query()->whereIn('type', self::THROUGH_THE_STORE)->where('product_id', $productId))[$productId] ?? 0;

        StoreEntry::query()->create(['product_id' => $productId, 'quantity' => Decimal::quantity($quantityMilli - $entered + $out), 'created_by' => $adminId]);
    }

    /**
     * @param  Builder<StockMovement>|Builder<StoreEntry>  $rows
     * @return array<int, int> thousandths by product id
     */
    private function sums(Builder $rows): array
    {
        return $rows->groupBy('product_id')->selectRaw('product_id, SUM(quantity) AS total')->toBase()->pluck('total', 'product_id')
            ->map(fn (mixed $sum): int => Decimal::milli((string) $sum))->all();
    }
}
