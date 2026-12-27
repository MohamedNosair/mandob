<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Application\Data\NewAdmin;
use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Tenancy\Application\Contracts\NewCompanies;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/** A company and its admin are added together or not at all: nobody can log in to a company without one. */
final readonly class AddClient
{
    public function __construct(private NewCompanies $companies, private Accounts $accounts, private TenantContext $context) {}

    public function handle(string $name, string $code, string $endsOn, NewAdmin $admin): int
    {
        return DB::transaction(function () use ($name, $code, $endsOn, $admin): int {
            $companyId = $this->companies->add($name, $code, $endsOn);
            $this->context->runAs($companyId, fn () => $this->accounts->addAdmin($admin));

            return $companyId;
        });
    }
}
