<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Models;

use App\Modules\Identity\Domain\UserRole;
use App\Modules\Identity\Infrastructure\Database\Factories\UserFactory;
use App\Shared\Tenancy\BelongsToTenant;
use App\Shared\Tenancy\TenantMember;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property string $name
 * @property string $phone
 * @property string $password
 * @property UserRole $role
 * @property bool $may_sell read it through maySell()
 * @property bool $is_active
 * @property Carbon|null $deactivated_at
 * @property-read Collection<int, Device> $devices
 */
#[Fillable(['name', 'phone', 'password'])]
#[Hidden(['password'])]
#[UseFactory(UserFactory::class)]
final class User extends Authenticatable implements TenantMember
{
    use BelongsToTenant;

    /** @use HasApiTokens<PersonalAccessToken> */
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /** @return HasMany<Device, $this> */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    /**
     * Sellers, and admins chosen to sell, so one can get a custody before the first login on a phone.
     * An admin who stopped selling but had a phone stays too: those sales and that cash remain.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function whoSell(Builder $query): void
    {
        $query->where(fn (Builder $who) => $who
            ->where('role', UserRole::Seller)
            ->orWhere(fn (Builder $admin) => $admin->where('role', UserRole::Admin)
                ->where(fn (Builder $sells) => $sells->where('may_sell', true)->orWhereHas('devices'))));
    }

    public function maySell(): bool
    {
        return $this->role->maySell($this->may_sell);
    }

    public function tenantId(): ?int
    {
        return $this->tenant_id ?? $this->enteredTenantId();
    }

    public function mayOpenStoppedTenant(): bool
    {
        return $this->enteredTenantId() !== null;
    }

    /** The company a super admin entered (ADR 0014). It is written on the token, so a request cannot choose another. */
    public function enteredTenantId(): ?int
    {
        $token = $this->role === UserRole::SuperAdmin ? $this->currentAccessToken() : null;

        return $token instanceof PersonalAccessToken ? $token->entered_tenant_id : null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'role' => UserRole::class,
            'may_sell' => 'boolean',
            'is_active' => 'boolean',
            'deactivated_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
