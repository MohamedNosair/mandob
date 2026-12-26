<?php

declare(strict_types=1);

namespace App\Modules\Sync\Http\Requests;

use App\Modules\Identity\Application\Contracts\CurrentSellerDevice;
use App\Modules\Identity\Application\Contracts\SellerDevice;
use App\Modules\Sync\Application\Data\SyncEntry;
use App\Modules\Sync\Http\InvoicePayload;
use Illuminate\Foundation\Http\FormRequest;

final class SyncInvoicesRequest extends FormRequest
{
    private ?SellerDevice $sellerDevice = null;

    public function authorize(CurrentSellerDevice $current): bool
    {
        $this->sellerDevice = $current->resolve();

        return $this->sellerDevice !== null;
    }

    /**
     * Only the envelope. Each invoice is checked on its own, so one bad invoice does not fail the batch.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'invoices' => ['required', 'array', 'list', 'min:1', 'max:'.config('sync.max_batch_size')],
            'invoices.*' => ['required', 'array'],
        ];
    }

    public function sellerDevice(): SellerDevice
    {
        return $this->sellerDevice ?? abort(403);
    }

    /** @return list<SyncEntry> */
    public function entries(): array
    {
        return array_map(fn (array $payload): SyncEntry => new InvoicePayload($payload)->toEntry(), $this->input('invoices'));
    }
}
