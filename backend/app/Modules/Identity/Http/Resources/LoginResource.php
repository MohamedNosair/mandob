<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Application\Data\LoginResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property LoginResult $resource */
final class LoginResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $account = $this->resource->account;

        return [
            'token' => $this->resource->access->token,
            'invoice_prefix' => $this->resource->access->invoicePrefix,
            'user' => [
                'id' => $account->id,
                'name' => $account->name,
                'phone' => $account->phone,
                'role' => $account->role,
            ],
        ];
    }
}
