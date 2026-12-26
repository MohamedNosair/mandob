<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain;

enum AssignmentStatus: string
{
    case Open = 'open';
    case Reconciling = 'reconciling';
    case Closed = 'closed';
}
