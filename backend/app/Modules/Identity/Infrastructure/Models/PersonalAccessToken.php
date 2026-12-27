<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Models;

use App\Shared\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Laravel\Sanctum\PersonalAccessToken as SanctumToken;

/**
 * @property int|null $device_id
 * @property int|null $entered_tenant_id the one company a super admin entered with this token (ADR 0014)
 */
final class PersonalAccessToken extends SanctumToken
{
    /**
     * The tenant is read from the token's owner, so the owner must be loadable before a tenant is known.
     *
     * @return MorphTo<Model, $this>
     */
    public function tokenable(): MorphTo
    {
        $owner = $this->morphTo('tokenable');
        $owner->withoutGlobalScope(TenantScope::class);

        return $owner;
    }

    /** @return array<string, string> added to Sanctum's own */
    protected function casts(): array
    {
        return ['entered_tenant_id' => 'integer'];
    }
}
