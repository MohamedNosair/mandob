<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Domain;

enum PaymentType: string
{
    case Cash = 'cash';
    case Installments = 'installments';
    case Deferred = 'deferred';
}
