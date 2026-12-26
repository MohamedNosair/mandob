<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Application\UseCases;

use App\Modules\Tenancy\Application\Ports\Companies;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Time\BusinessDay;
use Illuminate\Support\Facades\DB;

/** An earlier end than the current one is allowed, to put a mistyped date right. The history keeps both. */
final readonly class RenewSubscription
{
    private const int DEADLOCK_ATTEMPTS = 3;

    public function __construct(private Companies $companies, private BusinessDay $day) {}

    public function handle(int $companyId, string $endsOn, int $amountMinor, int $superAdminId): void
    {
        if ($endsOn < $this->day->today()) {
            throw BusinessRuleException::because('ends_on', 'tenancy.end_in_past');
        }

        DB::transaction(function () use ($companyId, $endsOn, $amountMinor, $superAdminId): void {
            // A repeated click asks for the same day again, and must not record the money twice.
            if ($this->companies->lockEnd($companyId) === $endsOn) {
                throw BusinessRuleException::because('ends_on', 'tenancy.same_end');
            }

            $this->companies->renew($companyId, $endsOn, $amountMinor, $superAdminId);
        }, self::DEADLOCK_ATTEMPTS);
    }
}
