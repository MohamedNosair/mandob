<?php

declare(strict_types=1);

namespace App\Modules\Sync\Application\UseCases;

use App\Modules\Identity\Application\Contracts\SellerDevice;
use App\Modules\Invoicing\Application\Contracts\InvoiceIntake;
use App\Modules\Invoicing\Application\Contracts\InvoiceRejected;
use App\Modules\Sync\Application\Data\SyncEntry;
use App\Modules\Sync\Application\Data\SyncResult;
use App\Modules\Sync\Application\Data\SyncStatus;
use App\Modules\Sync\Application\Ports\SyncLog;
use Throwable;

/** Each invoice stands alone: one bad invoice never holds back the others. */
final readonly class SyncInvoices
{
    public function __construct(private InvoiceIntake $intake, private SyncLog $log) {}

    /**
     * @param  list<SyncEntry>  $entries
     * @return list<SyncResult>
     */
    public function handle(SellerDevice $device, array $entries): array
    {
        $results = array_map(fn (SyncEntry $entry): SyncResult => $this->sync($device, $entry), $entries);
        $this->log->record($device->deviceId, $results);

        return $results;
    }

    private function sync(SellerDevice $device, SyncEntry $entry): SyncResult
    {
        if ($entry->invoice === null) {
            return new SyncResult($entry->uuid, SyncStatus::Rejected, errors: $entry->errors);
        }

        try {
            $ingested = $this->intake->ingest($device, $entry->invoice);

            return new SyncResult($entry->uuid, $ingested->isDuplicate ? SyncStatus::Duplicate : SyncStatus::Created, $ingested);
        } catch (InvoiceRejected $rejection) {
            $errors = array_map(fn (string $key): array => [(string) __($key)], $rejection->messageKeys);

            return new SyncResult($entry->uuid, SyncStatus::Rejected, errors: $errors);
        } catch (Throwable $failure) {
            report($failure);

            return new SyncResult($entry->uuid, SyncStatus::Retry);
        }
    }
}
