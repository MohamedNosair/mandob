<?php

declare(strict_types=1);

namespace App\Modules\Sync\Http\Requests;

use App\Modules\Identity\Application\Contracts\CurrentSellerDevice;
use App\Modules\Identity\Application\Contracts\SellerDevice;
use Illuminate\Foundation\Http\FormRequest;

/** A request only a seller's registered, unrevoked device may make. */
abstract class SellerDeviceRequest extends FormRequest
{
    private ?SellerDevice $sellerDevice = null;

    public function authorize(CurrentSellerDevice $current): bool
    {
        $this->sellerDevice = $current->resolve();

        return $this->sellerDevice !== null;
    }

    public function sellerDevice(): SellerDevice
    {
        return $this->sellerDevice ?? abort(403);
    }
}
