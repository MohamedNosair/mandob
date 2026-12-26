<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\UseCases;

use App\Modules\Stock\Application\Data\CustodyRecord;
use App\Modules\Stock\Application\Ports\Custodies;
use App\Modules\Stock\Application\ProductCheck;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Time\BusinessDay;
use Illuminate\Support\Facades\DB;

/** Adds goods to today's custody or fixes a wrong count. Every change stays in the ledger with its admin. */
final readonly class CorrectCustody
{
    private const int DEADLOCK_ATTEMPTS = 3;

    public function __construct(private Custodies $custodies, private ProductCheck $products, private BusinessDay $day) {}

    /**
     * @param  array<int, int>  $seenMilli  what the admin saw as handed over, by product id
     * @param  array<int, int>  $wantedMilli  what it should be, by product id
     */
    public function handle(int $custodyId, int $adminId, array $seenMilli, array $wantedMilli): void
    {
        DB::transaction(function () use ($custodyId, $adminId, $seenMilli, $wantedMilli): void {
            $custody = $this->custodies->lock($custodyId);

            if ($custody->isClosed || $custody->businessDate !== $this->day->today()) {
                throw BusinessRuleException::because('custody', 'stock.not_today');
            }

            $deltas = [];

            foreach ($wantedMilli as $productId => $wanted) {
                $deltas[$productId] = $this->delta($custody, $productId, $seenMilli[$productId], $wanted);
            }

            $this->products->refuseUnavailable(array_keys(array_filter($deltas, fn (int $delta): bool => $delta > 0)));
            $this->custodies->correct($custody, array_filter($deltas), $adminId);
        }, self::DEADLOCK_ATTEMPTS);
    }

    private function delta(CustodyRecord $custody, int $productId, int $seen, int $wanted): int
    {
        $line = $custody->lines[$productId] ?? null;
        $assigned = $line->assignedMilli ?? 0;

        // Someone else changed it meanwhile, or this same request arrived twice.
        if ($seen !== $assigned) {
            throw BusinessRuleException::because('custody', 'stock.changed');
        }

        if ($line !== null && $wanted < $line->soldMilli) {
            throw BusinessRuleException::because('items', 'stock.below_sold', ['name' => $this->products->name($productId)]);
        }

        return $wanted - $assigned;
    }
}
