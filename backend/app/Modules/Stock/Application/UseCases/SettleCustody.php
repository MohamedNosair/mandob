<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\UseCases;

use App\Modules\Stock\Application\Data\Count;
use App\Modules\Stock\Application\Data\CustodyLine;
use App\Modules\Stock\Application\Data\Settlement;
use App\Modules\Stock\Application\Ports\Custodies;
use App\Modules\Stock\Application\SellerCash;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;

/** Closes a custody for good: goods and cash are compared with the count, and the differences are recorded. */
final readonly class SettleCustody
{
    private const int DEADLOCK_ATTEMPTS = 3;

    public function __construct(private Custodies $custodies, private SellerCash $cash) {}

    public function handle(int $custodyId, int $adminId, Count $count): void
    {
        DB::transaction(function () use ($custodyId, $adminId, $count): void {
            $custody = $this->custodies->lock($custodyId);

            if ($custody->isClosed) {
                throw BusinessRuleException::because('custody', 'stock.closed');
            }

            $balances = array_map(fn (CustodyLine $line): int => $line->balanceMilli, $custody->lines);
            $cashDue = $this->cash->dueMinor($custody->sellerId);

            // Sales arrived since the page was opened, so the count would be compared with old figures.
            if ($count->expectedMilli != $balances || $count->cashExpectedMinor !== $cashDue) {
                throw BusinessRuleException::because('custody', 'stock.changed');
            }

            $this->custodies->settle($custody, $count->returnedMilli, new Settlement($adminId, $cashDue, $count->cashReceivedMinor, $count->notes));
        }, self::DEADLOCK_ATTEMPTS);
    }
}
