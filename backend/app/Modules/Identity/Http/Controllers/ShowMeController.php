<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Http\Resources\MeResource;
use Illuminate\Http\Request;

final class ShowMeController
{
    public function __invoke(Request $request): MeResource
    {
        return new MeResource($request->user());
    }
}
