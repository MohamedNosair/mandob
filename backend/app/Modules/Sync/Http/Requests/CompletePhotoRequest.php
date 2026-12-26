<?php

declare(strict_types=1);

namespace App\Modules\Sync\Http\Requests;

final class CompletePhotoRequest extends SellerDeviceRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [];
    }
}
