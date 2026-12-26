<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Domain;

/** Why an accepted invoice needs the admin's attention. */
enum ReviewReason: string
{
    case DifferentPrice = 'different_price';
    case ExceedsStock = 'exceeds_stock';
    case IssuedAfterDeactivation = 'issued_after_deactivation';
    case ArrivedAfterCustodyClosed = 'arrived_after_custody_closed';
    case DeviceClockAhead = 'device_clock_ahead';
    case Overpaid = 'overpaid';
    case CorrectedAfterRefusal = 'corrected_after_refusal';
}
