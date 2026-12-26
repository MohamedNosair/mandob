<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Contracts;

interface CurrentSellerDevice
{
    /** Null when the request does not come from a seller on a registered, unrevoked device. */
    public function resolve(): ?SellerDevice;
}
