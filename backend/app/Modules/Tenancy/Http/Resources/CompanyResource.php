<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Resources;

use App\Modules\Tenancy\Domain\TenantStatus;
use App\Modules\Tenancy\Infrastructure\Models\SubscriptionRenewal;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use App\Shared\Numbers\Decimal;
use App\Shared\Time\BusinessDay;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin Tenant */
final class CompanyResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $endsOn = $this->subscription_ends_on;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->slug,
            'is_active' => $this->status === TenantStatus::Active,
            'ends_on' => $endsOn,
            // 0 on the last paid day, negative once it ended.
            'days_left' => $endsOn === null ? null : (int) Carbon::parse(app(BusinessDay::class)->today())->diffInDays($endsOn),
            'renewals' => $this->renewals->sortByDesc('id')->values()->map(fn (SubscriptionRenewal $renewal): array => [
                'id' => $renewal->id,
                'amount_minor' => Decimal::minor($renewal->amount),
                'ends_on' => $renewal->ends_on,
                'recorded_at' => $renewal->created_at->toIso8601String(),
            ]),
        ];
    }
}
