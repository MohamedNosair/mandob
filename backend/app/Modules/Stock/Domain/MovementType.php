<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain;

enum MovementType: string
{
    case Assign = 'assign';
    case Sale = 'sale';
    case Return = 'return';
    case Adjustment = 'adjustment';
}
