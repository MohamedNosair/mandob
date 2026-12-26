<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * One seller on one phone. Two sellers sharing a phone get two devices, so their invoice numbers never mix.
 *
 * @property int $id
 * @property int $user_id
 * @property string $device_uuid
 * @property int $number
 * @property string|null $app_version
 * @property Carbon|null $revoked_at
 * @property-read PersonalAccessToken|null $token
 */
#[Fillable(['app_version'])]
final class Device extends Model
{
    use BelongsToTenant;

    /** @return HasOne<PersonalAccessToken, $this> */
    public function token(): HasOne
    {
        return $this->hasOne(PersonalAccessToken::class);
    }

    public function invoicePrefix(): string
    {
        return sprintf('D%02d', $this->number);
    }

    /** The login counts too, before the phone asks for anything else. Null when logged out. */
    public function lastSeenAt(): ?CarbonInterface
    {
        return $this->token->last_used_at ?? $this->token?->created_at;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['last_sync_at' => 'datetime', 'revoked_at' => 'datetime'];
    }
}
