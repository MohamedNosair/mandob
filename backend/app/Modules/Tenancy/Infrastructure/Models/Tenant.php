<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Infrastructure\Models;

use App\Modules\Tenancy\Domain\TenantStatus;
use App\Modules\Tenancy\Infrastructure\Database\Factories\TenantFactory;
use App\Shared\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property TenantStatus $status
 * @property string|null $subscription_ends_on YYYY-MM-DD, the last paid day; null never ends
 * @property array<string, mixed>|null $settings
 */
#[Fillable(['name', 'slug', 'settings'])]
#[UseFactory(TenantFactory::class)]
final class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    /**
     * For the platform's own screens, which no company can reach.
     *
     * @return HasMany<SubscriptionRenewal, $this>
     */
    public function renewals(): HasMany
    {
        $renewals = $this->hasMany(SubscriptionRenewal::class);
        $renewals->withoutGlobalScope(TenantScope::class);

        return $renewals;
    }

    /**
     * Neither stopped nor past its last paid day.
     *
     * @param  Builder<Tenant>  $query
     */
    #[Scope]
    protected function open(Builder $query, string $today): void
    {
        $query->where('status', TenantStatus::Active)
            ->where(fn (Builder $paid) => $paid->whereNull('subscription_ends_on')->orWhere('subscription_ends_on', '>=', $today));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'settings' => 'array',
        ];
    }
}
