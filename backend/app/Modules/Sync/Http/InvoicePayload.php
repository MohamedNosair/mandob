<?php

declare(strict_types=1);

namespace App\Modules\Sync\Http;

use App\Modules\Customers\Application\Contracts\NewCustomer;
use App\Modules\Geo\Application\Contracts\LocationFix;
use App\Modules\Invoicing\Application\Contracts\SubmittedInstallment;
use App\Modules\Invoicing\Application\Contracts\SubmittedInvoice;
use App\Modules\Invoicing\Application\Contracts\SubmittedItem;
use App\Modules\Sync\Application\Data\SyncEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** Checks the shape of one invoice in a batch and turns it into typed data. */
final readonly class InvoicePayload
{
    /** Keeps every amount inside DECIMAL(12, 2) and DECIMAL(12, 3). */
    private const string AMOUNT = 'max:999999999999';

    private const string QUANTITY = 'max:999999999999';

    private const array RULES = [
        'uuid' => ['required', 'uuid'],
        'device_number' => ['required', 'string', 'regex:/^D\d{2,}-\d{6}$/D'],
        'customer_id' => ['required_without:new_customer', 'prohibits:new_customer', 'integer', 'min:1'],
        'new_customer' => ['array'],
        'new_customer.uuid' => ['required_with:new_customer', 'uuid'],
        'new_customer.name' => ['required_with:new_customer', 'string', 'max:255'],
        'new_customer.area_id' => ['exclude_without:new_customer', 'required_without:new_customer.area_name', 'prohibits:new_customer.area_name', 'nullable', 'integer', 'min:1'],
        'new_customer.area_name' => ['nullable', 'string', 'max:255'],
        'new_customer.address' => ['nullable', 'string', 'max:255'],
        'new_customer.phone' => ['nullable', 'string', 'max:30'],
        'assignment_id' => ['required', 'integer', 'min:1'],
        'business_date' => ['required', 'date_format:Y-m-d'],
        'issued_at' => ['required', 'date', 'after:2020-01-01', 'before:2038-01-01'],
        'corrected_at' => ['nullable', 'date', 'after:2020-01-01', 'before:2038-01-01'],
        'payment_type' => ['required', 'in:cash,installments,deferred'],
        'total_minor' => ['required', 'integer', 'min:0', self::AMOUNT],
        'paid_minor' => ['required', 'integer', 'min:0', self::AMOUNT],
        'items' => ['required', 'array', 'list', 'max:200'],
        'items.*.product_id' => ['required', 'integer', 'distinct', 'min:1'],
        'items.*.quantity_milli' => ['required', 'integer', 'min:1', self::QUANTITY],
        'items.*.unit_price_minor' => ['required', 'integer', 'min:0', self::AMOUNT],
        'items.*.line_total_minor' => ['required', 'integer', 'min:0', self::AMOUNT],
        'installments' => ['array', 'list', 'max:60'],
        'installments.*.uuid' => ['required', 'uuid', 'distinct'],
        'installments.*.sequence' => ['required', 'integer', 'distinct', 'min:1', 'max:60'],
        'installments.*.due_date' => ['required', 'date_format:Y-m-d'],
        'installments.*.amount_minor' => ['required', 'integer', 'min:1', self::AMOUNT],
        'location' => ['required', 'array'],
        'location.status' => ['required', 'in:captured,low_accuracy,unavailable,permission_denied,timeout'],
        'location.latitude' => ['required_if:location.status,captured,low_accuracy', 'numeric', 'between:-90,90'],
        'location.longitude' => ['required_if:location.status,captured,low_accuracy', 'numeric', 'between:-180,180'],
        'location.accuracy_m' => ['required_if:location.status,captured,low_accuracy', 'numeric', 'between:0,99999999'],
        'location.captured_at' => ['required_if:location.status,captured,low_accuracy', 'date', 'after:2020-01-01', 'before:2038-01-01'],
    ];

    /** @param array<string, mixed> $payload */
    public function __construct(private array $payload) {}

    public function toEntry(): SyncEntry
    {
        $uuid = $this->payload['uuid'] ?? null;
        $uuid = is_string($uuid) && Str::isUuid($uuid) ? $uuid : null;
        $validator = Validator::make($this->payload, self::RULES);

        return $validator->fails()
            ? new SyncEntry($uuid, null, $validator->errors()->toArray(), $this->payload)
            : new SyncEntry($uuid, $this->toInvoice($validator->validated()), payload: $this->payload);
    }

    /** @param array<string, mixed> $data */
    private function toInvoice(array $data): SubmittedInvoice
    {
        return new SubmittedInvoice(
            uuid: strtolower($data['uuid']),
            deviceNumber: $data['device_number'],
            customer: isset($data['new_customer']) ? $this->toNewCustomer($data['new_customer']) : (int) $data['customer_id'],
            assignmentId: (int) $data['assignment_id'],
            businessDate: $data['business_date'],
            issuedAt: CarbonImmutable::parse($data['issued_at'])->utc(),
            paymentType: $data['payment_type'],
            totalMinor: (int) $data['total_minor'],
            paidMinor: (int) $data['paid_minor'],
            items: array_map($this->toItem(...), $data['items']),
            installments: array_map($this->toInstallment(...), $data['installments'] ?? []),
            location: $this->toLocation($data['location']),
            correctedAt: isset($data['corrected_at']) ? CarbonImmutable::parse($data['corrected_at'])->utc() : null,
            payload: $this->payload,
        );
    }

    /** @param array<string, mixed> $customer */
    private function toNewCustomer(array $customer): NewCustomer
    {
        return new NewCustomer(
            strtolower($customer['uuid']),
            $customer['name'],
            isset($customer['area_id']) ? (int) $customer['area_id'] : Str::squish($customer['area_name']),
            $customer['phone'] ?? null,
            $customer['address'] ?? null,
        );
    }

    /** @param array<string, mixed> $item */
    private function toItem(array $item): SubmittedItem
    {
        return new SubmittedItem((int) $item['product_id'], (int) $item['quantity_milli'], (int) $item['unit_price_minor'], (int) $item['line_total_minor']);
    }

    /** @param array<string, mixed> $installment */
    private function toInstallment(array $installment): SubmittedInstallment
    {
        return new SubmittedInstallment($installment['uuid'], (int) $installment['sequence'], $installment['due_date'], (int) $installment['amount_minor']);
    }

    /** @param array<string, mixed> $location */
    private function toLocation(array $location): LocationFix
    {
        if (! isset($location['latitude'], $location['longitude'], $location['accuracy_m'], $location['captured_at'])) {
            return new LocationFix($location['status']);
        }

        return new LocationFix(
            $location['status'],
            (float) $location['latitude'],
            (float) $location['longitude'],
            (float) $location['accuracy_m'],
            CarbonImmutable::parse($location['captured_at'])->utc(),
        );
    }
}
