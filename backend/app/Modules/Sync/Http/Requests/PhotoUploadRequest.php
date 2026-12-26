<?php

declare(strict_types=1);

namespace App\Modules\Sync\Http\Requests;

use App\Modules\Media\Application\Contracts\SubmittedPhoto;
use Illuminate\Validation\Rule;

final class PhotoUploadRequest extends SellerDeviceRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $side = ['required', 'integer:strict', 'min:1', 'max:'.config('media.max_photo_side_px')];

        return [
            'type' => ['required', Rule::in(['paper_invoice', 'place'])],
            'mime' => ['required', Rule::in(['image/webp', 'image/jpeg'])],
            'size_bytes' => ['required', 'integer:strict', 'min:1', 'max:'.config('media.max_photo_bytes')],
            'width' => $side,
            'height' => $side,
            'sha256' => ['required', 'string', 'regex:/^[0-9a-f]{64}$/D'],
            'captured_at' => ['required', 'string', 'date'],
        ];
    }

    public function photo(): SubmittedPhoto
    {
        return SubmittedPhoto::fromArray([
            ...$this->validated(),
            'uuid' => (string) $this->route('photo'),
            'invoice_uuid' => (string) $this->route('invoice'),
        ]);
    }
}
