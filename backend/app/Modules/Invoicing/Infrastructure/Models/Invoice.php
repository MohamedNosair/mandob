<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $uuid
 * @property string $invoice_number
 * @property int $seller_id
 * @property int $collector_id
 * @property int $customer_id
 * @property int $area_id
 * @property int $assignment_id
 * @property string $device_number
 * @property string $business_date
 * @property string $payment_type
 * @property string $payment_status
 * @property string $total
 * @property string $paid_at_sale
 * @property string $paid_amount
 * @property string $balance_due
 * @property Carbon $issued_at
 * @property Carbon $received_at
 * @property Carbon|null $corrected_at
 */
#[Fillable(['uuid', 'device_number', 'seller_id', 'collector_id', 'device_id', 'customer_id', 'area_id', 'assignment_id', 'business_date', 'payment_type', 'total', 'issued_at', 'received_at', 'corrected_at'])]
final class Invoice extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'paid_at_sale' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'issued_at' => 'datetime',
            'received_at' => 'datetime',
            'corrected_at' => 'datetime',
        ];
    }

    /** @return HasMany<InvoiceItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /** @return HasMany<InvoiceInstallment, $this> */
    public function installments(): HasMany
    {
        return $this->hasMany(InvoiceInstallment::class);
    }

    /** @return HasMany<InvoiceTransfer, $this> */
    public function transfers(): HasMany
    {
        return $this->hasMany(InvoiceTransfer::class);
    }

    /** @return HasMany<InvoiceCorrection, $this> */
    public function corrections(): HasMany
    {
        return $this->hasMany(InvoiceCorrection::class);
    }

    /** @return HasMany<InvoiceReviewFlag, $this> */
    public function reviewFlags(): HasMany
    {
        return $this->hasMany(InvoiceReviewFlag::class);
    }
}
