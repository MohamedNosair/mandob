<?php

declare(strict_types=1);

namespace App\Modules\Sync\Http;

use App\Modules\Payments\Application\Contracts\SubmittedPayment;
use App\Modules\Sync\Application\Data\PaymentEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** Checks the shape of one payment in a batch and turns it into typed data. */
final readonly class PaymentPayload
{
    private const array RULES = [
        'uuid' => ['required', 'uuid'],
        'invoice_uuid' => ['required', 'uuid'],
        // Stays inside DECIMAL(12, 2).
        'amount_minor' => ['required', 'integer', 'min:1', 'max:999999999999'],
        'business_date' => ['required', 'date_format:Y-m-d'],
        'collected_at' => ['required', 'date', 'after:2020-01-01', 'before:2038-01-01'],
    ];

    /** @param array<string, mixed> $payload */
    public function __construct(private array $payload) {}

    public function toEntry(): PaymentEntry
    {
        $uuid = $this->payload['uuid'] ?? null;
        $uuid = is_string($uuid) && Str::isUuid($uuid) ? $uuid : null;
        $validator = Validator::make($this->payload, self::RULES);

        return $validator->fails()
            ? new PaymentEntry($uuid, null, $validator->errors()->toArray())
            : new PaymentEntry($uuid, $this->toPayment($validator->validated()));
    }

    /** @param array<string, mixed> $data */
    private function toPayment(array $data): SubmittedPayment
    {
        return new SubmittedPayment(
            strtolower($data['uuid']),
            strtolower($data['invoice_uuid']),
            (int) $data['amount_minor'],
            $data['business_date'],
            CarbonImmutable::parse($data['collected_at'])->utc(),
        );
    }
}
