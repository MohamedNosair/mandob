<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Ports;

/** Which seller has to collect an open invoice. */
interface Collectors
{
    /** @return array{count: int, balance_minor: int} */
    public function open(int $collectorId): array;

    /**
     * Moves every open invoice and records each move. Belongs in a transaction.
     *
     * @return int how many moved
     */
    public function move(int $fromId, int $toId, int $adminId): int;
}
