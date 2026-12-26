<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Ports;

use App\Modules\Payments\Application\Data\Collection;
use App\Modules\Payments\Application\Data\Correction;
use App\Modules\Payments\Application\Data\Taken;

interface PaymentStore
{
    public function has(string $uuid, int $invoiceId): bool;

    public function add(Collection $collection): void;

    /** @return array<int, Taken> by payment id, in the order the server received them */
    public function takenOn(int $invoiceId): array;

    /**
     * Records the difference on every payment that changed.
     *
     * @param  array<int, Taken>  $before
     * @param  array<int, Taken>  $after
     */
    public function correct(array $before, array $after, Correction $correction): void;
}
