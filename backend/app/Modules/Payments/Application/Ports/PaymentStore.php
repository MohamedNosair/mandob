<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Ports;

use App\Modules\Identity\Application\Contracts\SellerDevice;
use App\Modules\Payments\Application\Contracts\SubmittedPayment;

interface PaymentStore
{
    public function has(string $uuid, int $invoiceId): bool;

    public function add(SubmittedPayment $payment, SellerDevice $device, int $invoiceId, int $excessMinor): void;
}
