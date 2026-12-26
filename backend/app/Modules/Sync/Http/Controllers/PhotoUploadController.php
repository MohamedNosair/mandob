<?php

declare(strict_types=1);

namespace App\Modules\Sync\Http\Controllers;

use App\Modules\Media\Application\Contracts\PhotoIntake;
use App\Modules\Sync\Http\Requests\CompletePhotoRequest;
use App\Modules\Sync\Http\Requests\PhotoUploadRequest;
use Illuminate\Http\JsonResponse;

final readonly class PhotoUploadController
{
    public function __construct(private PhotoIntake $photos) {}

    public function store(PhotoUploadRequest $request): JsonResponse
    {
        $ticket = $this->photos->requestUpload($request->sellerDevice(), $request->photo());

        return new JsonResponse(['data' => [
            'status' => $ticket === null ? 'uploaded' : 'pending',
            'upload' => $ticket === null ? null : ['url' => $ticket->url, 'headers' => $ticket->headers],
        ]]);
    }

    public function complete(CompletePhotoRequest $request, string $invoice, string $photo): JsonResponse
    {
        $this->photos->complete($request->sellerDevice(), $invoice, $photo);

        return new JsonResponse(['data' => ['status' => 'uploaded']]);
    }
}
