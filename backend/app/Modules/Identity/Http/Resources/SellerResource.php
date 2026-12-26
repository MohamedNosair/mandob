<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Domain\UserRole;
use App\Modules\Identity\Infrastructure\Models\Device;
use App\Modules\Identity\Infrastructure\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
final class SellerResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'is_active' => $this->is_active,
            'is_admin' => $this->role === UserRole::Admin,
            'devices' => $this->devices->map(fn (Device $device): array => [
                'id' => $device->id,
                'invoice_prefix' => $device->invoicePrefix(),
                'is_revoked' => $device->revoked_at !== null,
                'last_seen_at' => $device->lastSeenAt()?->toIso8601String(),
            ]),
        ];
    }
}
