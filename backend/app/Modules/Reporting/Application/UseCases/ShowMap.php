<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Application\UseCases;

use App\Modules\Geo\Application\Contracts\InvoiceLocations;
use App\Modules\Invoicing\Application\Contracts\InvoiceBook;
use App\Modules\Invoicing\Application\Contracts\InvoiceFilter;
use App\Modules\Reporting\Application\Names;

/** Where the latest invoices were made. */
final readonly class ShowMap
{
    /** More markers than this neither draw well on a phone nor can be told apart. */
    private const int MAX_INVOICES = 500;

    public function __construct(private InvoiceBook $invoices, private InvoiceLocations $locations, private Names $names) {}

    /** @return array{points: list<array<string, mixed>>, without_location: int, is_cut: bool} */
    public function handle(InvoiceFilter $filter): array
    {
        $found = $this->invoices->latest($filter, self::MAX_INVOICES + 1);
        $shown = array_slice($found, 0, self::MAX_INVOICES);
        $locations = $this->locations->of(array_column($shown, 'id'));
        $points = [];

        foreach ($this->names->onInvoices($shown) as $index => $invoice) {
            $location = $locations[$shown[$index]->id];

            if ($location->latitude !== null) {
                $points[] = [...$invoice, 'latitude' => $location->latitude, 'longitude' => $location->longitude, 'location_status' => $location->status];
            }
        }

        return ['points' => $points, 'without_location' => count($shown) - count($points), 'is_cut' => count($found) > count($shown)];
    }
}
