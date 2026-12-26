<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain;

enum MovementType: string
{
    case Assign = 'assign';

    /** The admin changed what was handed over. Signed. */
    case Correction = 'correction';

    case Sale = 'sale';
    case Return = 'return';
    case Adjustment = 'adjustment';
}
