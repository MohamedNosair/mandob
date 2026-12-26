<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Contracts;

use App\Modules\Identity\Application\Contracts\SellerDevice;

interface PaymentIntake
{
    /**
     * Safe to repeat. False when this payment was already recorded.
     *
     * @throws PaymentRejected
     */
    public function record(SellerDevice $device, SubmittedPayment $payment): bool;
}
