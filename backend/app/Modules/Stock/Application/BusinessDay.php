<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application;

final class BusinessDay
{
    /** Today where the company works, as YYYY-MM-DD. */
    public function today(): string
    {
        return now(config('stock.timezone'))->toDateString();
    }
}
