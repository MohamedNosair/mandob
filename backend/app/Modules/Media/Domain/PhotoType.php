<?php

declare(strict_types=1);

namespace App\Modules\Media\Domain;

/** Every invoice needs one of each. */
enum PhotoType: string
{
    case PaperInvoice = 'paper_invoice';
    case Place = 'place';
}
