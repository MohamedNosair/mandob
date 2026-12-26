<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Application\UseCases;

use App\Modules\Geo\Application\Contracts\InvoiceLocations;
use App\Modules\Invoicing\Application\Contracts\InvoiceBook;
use App\Modules\Invoicing\Application\Contracts\InvoiceDetails;
use App\Modules\Media\Application\Contracts\InvoicePhotos;
use App\Modules\Payments\Application\Contracts\Collections;
use App\Modules\Reporting\Application\Names;
use App\Modules\Reporting\Application\RefusedVersions;

/** One invoice with everything known about it. */
final readonly class ShowInvoice
{
    public function __construct(
        private InvoiceBook $invoices,
        private Collections $payments,
        private InvoicePhotos $photos,
        private InvoiceLocations $locations,
        private Names $names,
        private RefusedVersions $refused,
    ) {}

    /** @return array<string, mixed> */
    public function handle(string $uuid): array
    {
        $invoice = $this->invoices->get($uuid);
        $id = $invoice->summary->id;
        $payments = $this->payments->onInvoice($id);
        $people = $this->peopleOn($invoice, $payments);
        $location = $this->locations->of([$id])[$id];

        return [
            ...$this->names->onInvoices([$invoice->summary])[0],
            'collector_name' => $people[$invoice->collectorId],
            'issued_at' => $invoice->issuedAt->format(DATE_ATOM),
            'received_at' => $invoice->receivedAt->format(DATE_ATOM),
            'corrected_at' => $invoice->correctedAt?->format(DATE_ATOM),
            'refused_versions' => $this->refused->of($invoice->summary),
            'corrections' => array_map(fn (array $correction): array => [
                ...$correction['before'],
                'admin_name' => $people[$correction['corrected_by']],
                'corrected_at' => $correction['corrected_at'],
                'reason' => $correction['reason'],
            ], $invoice->corrections),
            'paid_at_sale_minor' => $invoice->paidAtSaleMinor,
            'items' => $invoice->items,
            'installments' => $invoice->installments,
            'payments' => array_map(fn (array $payment): array => [
                'uuid' => $payment['uuid'],
                'amount_minor' => $payment['amount_minor'],
                'excess_minor' => $payment['excess_minor'],
                'collector_name' => $people[$payment['collected_by']],
                'collected_at' => $payment['collected_at'],
                'corrections' => array_map(fn (array $correction): array => [
                    'change_minor' => $correction['change_minor'],
                    'reason' => $correction['reason'],
                    'admin_name' => $people[$correction['corrected_by']],
                    'corrected_at' => $correction['corrected_at'],
                ], $payment['corrections']),
            ], $payments),
            'flags' => array_map(fn (array $flag): array => [
                'reason' => $flag['reason'],
                'details' => $flag['details'],
                'reviewed_at' => $flag['reviewed_at'],
                'reviewer_name' => $people[$flag['reviewed_by']] ?? null,
            ], $invoice->flags),
            'transfers' => array_map(fn (array $transfer): array => [
                'from_name' => $people[$transfer['from_id']],
                'to_name' => $people[$transfer['to_id']],
                'admin_name' => $people[$transfer['moved_by']],
                'moved_at' => $transfer['moved_at'],
            ], $invoice->transfers),
            'location' => ['status' => $location->status, 'latitude' => $location->latitude, 'longitude' => $location->longitude, 'accuracy_m' => $location->accuracyM],
            'photos' => $this->photos->of($id),
        ];
    }

    /**
     * @param  list<array{collected_by: int, corrections: list<array{corrected_by: int}>}>  $payments
     * @return array<int, string>
     */
    private function peopleOn(InvoiceDetails $invoice, array $payments): array
    {
        return $this->names->people([
            $invoice->collectorId,
            ...array_column($payments, 'collected_by'),
            ...array_column(array_merge(...array_column($payments, 'corrections')), 'corrected_by'),
            ...array_column($invoice->flags, 'reviewed_by'),
            ...array_column($invoice->transfers, 'from_id'),
            ...array_column($invoice->transfers, 'to_id'),
            ...array_column($invoice->transfers, 'moved_by'),
            ...array_column($invoice->corrections, 'corrected_by'),
        ]);
    }
}
