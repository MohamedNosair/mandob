<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\UseCases;

use App\Modules\Identity\Application\Contracts\SellerDirectory;
use App\Modules\Invoicing\Application\Ports\Collectors;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;

/** Gives a seller's open invoices to another seller to collect. Who sold them does not change (ADR 0008). */
final readonly class MoveInvoices
{
    private const int DEADLOCK_ATTEMPTS = 3;

    public function __construct(private Collectors $collectors, private SellerDirectory $sellers) {}

    /** @return int how many moved */
    public function handle(int $fromId, int $toId, int $adminId): int
    {
        if (! $this->sellers->isActiveSeller($toId)) {
            throw BusinessRuleException::because('to_seller_id', 'invoicing.active_collector');
        }

        $moved = DB::transaction(fn (): int => $this->collectors->move($fromId, $toId, $adminId), self::DEADLOCK_ATTEMPTS);

        return $moved > 0 ? $moved : throw BusinessRuleException::because('from_seller_id', 'invoicing.nothing_to_move');
    }
}
