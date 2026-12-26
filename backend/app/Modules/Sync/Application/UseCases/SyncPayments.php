<?php

declare(strict_types=1);

namespace App\Modules\Sync\Application\UseCases;

use App\Modules\Identity\Application\Contracts\SellerDevice;
use App\Modules\Payments\Application\Contracts\PaymentIntake;
use App\Modules\Payments\Application\Contracts\PaymentRejected;
use App\Modules\Sync\Application\Data\PaymentEntry;
use App\Modules\Sync\Application\Data\SyncResult;
use App\Modules\Sync\Application\Data\SyncStatus;
use Throwable;

/** Each payment stands alone: one bad payment never holds back the others. */
final readonly class SyncPayments
{
    public function __construct(private PaymentIntake $intake) {}

    /**
     * @param  list<PaymentEntry>  $entries
     * @return list<SyncResult>
     */
    public function handle(SellerDevice $device, array $entries): array
    {
        return array_map(fn (PaymentEntry $entry): SyncResult => $this->sync($device, $entry), $entries);
    }

    private function sync(SellerDevice $device, PaymentEntry $entry): SyncResult
    {
        if ($entry->payment === null) {
            return new SyncResult($entry->uuid, SyncStatus::Rejected, errors: $entry->errors);
        }

        try {
            $isNew = $this->intake->record($device, $entry->payment);

            return new SyncResult($entry->uuid, $isNew ? SyncStatus::Created : SyncStatus::Duplicate);
        } catch (PaymentRejected $rejection) {
            return new SyncResult($entry->uuid, SyncStatus::Rejected, errors: [$rejection->field => [(string) __($rejection->messageKey)]]);
        } catch (Throwable $failure) {
            report($failure);

            return new SyncResult($entry->uuid, SyncStatus::Retry);
        }
    }
}
