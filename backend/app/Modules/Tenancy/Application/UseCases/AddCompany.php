<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Application\UseCases;

use App\Modules\Tenancy\Application\Contracts\NewCompanies;
use App\Modules\Tenancy\Application\Ports\Companies;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Time\BusinessDay;

final readonly class AddCompany implements NewCompanies
{
    public function __construct(private Companies $companies, private BusinessDay $day) {}

    public function add(string $name, string $code, string $endsOn): int
    {
        if ($endsOn < $this->day->today()) {
            throw BusinessRuleException::because('ends_on', 'tenancy.end_in_past');
        }

        return $this->companies->add($name, $code, $endsOn);
    }
}
