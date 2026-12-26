<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application;

use App\Modules\Invoicing\Application\Data\NewInvoice;
use App\Modules\Invoicing\Application\Data\ReviewFlag;
use App\Modules\Invoicing\Domain\ReviewReason;
use App\Modules\Stock\Application\Contracts\Custody;

/** Decides what the admin must look at. The sale already happened, so none of this blocks the invoice (ADR 0004). */
final class ReviewPolicy
{
    /**
     * @param  array<int, int>  $missingMilli  by product id
     * @return list<ReviewFlag>
     */
    public function flagsFor(NewInvoice $new, Custody $custody, array $missingMilli, bool $isCorrected): array
    {
        $issuedAt = $new->submitted->issuedAt;
        $latestPlausible = now()->addMinutes((int) config('invoicing.clock_tolerance_minutes'));

        return array_values(array_filter([
            $this->differentPrice($new),
            $this->exceedsStock($missingMilli),
            $new->device->wasDeactivatedBefore($issuedAt) ? new ReviewFlag(ReviewReason::IssuedAfterDeactivation) : null,
            $custody->isClosed ? new ReviewFlag(ReviewReason::ArrivedAfterCustodyClosed) : null,
            $isCorrected ? new ReviewFlag(ReviewReason::CorrectedAfterRefusal) : null,
            $latestPlausible->lt($issuedAt) ? new ReviewFlag(ReviewReason::DeviceClockAhead) : null,
        ]));
    }

    private function differentPrice(NewInvoice $new): ?ReviewFlag
    {
        $differences = [];

        foreach ($new->submitted->items as $item) {
            $catalogPrice = $new->products[$item->productId]->unitPriceMinor;

            if ($item->unitPriceMinor !== $catalogPrice) {
                $differences[] = [
                    'product_id' => $item->productId,
                    'sold_minor' => $item->unitPriceMinor,
                    'catalog_minor' => $catalogPrice,
                ];
            }
        }

        return $differences === [] ? null : new ReviewFlag(ReviewReason::DifferentPrice, $differences);
    }

    /** @param array<int, int> $missingMilli */
    private function exceedsStock(array $missingMilli): ?ReviewFlag
    {
        $details = [];

        foreach ($missingMilli as $productId => $milli) {
            $details[] = ['product_id' => $productId, 'missing_milli' => $milli];
        }

        return $details === [] ? null : new ReviewFlag(ReviewReason::ExceedsStock, $details);
    }
}
