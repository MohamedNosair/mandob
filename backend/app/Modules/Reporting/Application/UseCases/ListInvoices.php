<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Application\UseCases;

use App\Modules\Geo\Application\Contracts\InvoiceLocations;
use App\Modules\Invoicing\Application\Contracts\InvoiceBook;
use App\Modules\Invoicing\Application\Contracts\InvoiceFilter;
use App\Modules\Invoicing\Application\Contracts\InvoiceSummary;
use App\Modules\Media\Application\Contracts\InvoicePhotos;
use App\Modules\Reporting\Application\Names;

final readonly class ListInvoices
{
    public function __construct(
        private InvoiceBook $invoices,
        private InvoicePhotos $photos,
        private InvoiceLocations $locations,
        private Names $names,
    ) {}

    /** @return array{data: list<array<string, mixed>>, meta: array<string, int>, totals: array<string, array<string, int>>} */
    public function handle(InvoiceFilter $filter, int $page): array
    {
        $found = $this->invoices->page($filter, $page);
        $ids = array_column($found->invoices, 'id');
        $photos = $this->photos->counts($ids);
        $locations = $this->locations->of($ids);

        return [
            'data' => array_map(fn (InvoiceSummary $invoice, array $named): array => [
                ...$named,
                'missing_photos' => config('media.enabled') && $invoice->needsPhotos() ? InvoicePhotos::PER_INVOICE - ($photos[$invoice->id] ?? 0) : 0,
                'location_status' => $locations[$invoice->id]->status,
            ], $found->invoices, $this->names->onInvoices($found->invoices)),
            'meta' => ['current_page' => $found->page, 'last_page' => $found->lastPage, 'total' => $found->total],
            'totals' => $this->invoices->totals($filter),
        ];
    }
}
