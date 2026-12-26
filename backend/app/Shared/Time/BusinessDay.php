<?php

declare(strict_types=1);

namespace App\Shared\Time;

final class BusinessDay
{
    /** Today where the company works, as YYYY-MM-DD. */
    public function today(): string
    {
        return now(config('business.timezone'))->toDateString();
    }
}
