<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Domain;

enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';

    public static function for(int $totalMinor, int $paidMinor): self
    {
        return match (true) {
            $paidMinor >= $totalMinor => self::Paid,
            $paidMinor > 0 => self::Partial,
            default => self::Unpaid,
        };
    }
}
