<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Ports;

use App\Modules\Payments\Application\Data\Collection;

interface PaymentStore
{
    public function has(string $uuid, int $invoiceId): bool;

    public function add(Collection $collection): void;
}
