<?php

declare(strict_types=1);

namespace App\Modules\Sync\Http\Requests;

use App\Modules\Sync\Application\Data\PaymentEntry;
use App\Modules\Sync\Http\PaymentPayload;

final class SyncPaymentsRequest extends SellerDeviceRequest
{
    /**
     * Only the envelope. Each payment is checked on its own, so one bad payment does not fail the batch.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'payments' => ['required', 'array', 'list', 'min:1', 'max:'.config('sync.max_batch_size')],
            'payments.*' => ['required', 'array'],
        ];
    }

    /** @return list<PaymentEntry> */
    public function entries(): array
    {
        return array_map(fn (array $payload): PaymentEntry => new PaymentPayload($payload)->toEntry(), $this->input('payments'));
    }
}
