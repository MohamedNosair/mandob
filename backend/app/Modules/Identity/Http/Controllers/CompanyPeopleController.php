<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Application\Ports\CompanyPeople;
use App\Modules\Identity\Http\Requests\AddAdminRequest;
use App\Modules\Identity\Http\Requests\AdminSellingRequest;
use App\Modules\Tenancy\Application\Contracts\TenantDirectory;
use App\Shared\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final readonly class CompanyPeopleController
{
    public function __construct(private TenantDirectory $companies, private TenantContext $context, private Accounts $accounts) {}

    public function index(CompanyPeople $people): JsonResponse
    {
        return new JsonResponse(['data' => $people->all()]);
    }

    public function addAdmin(AddAdminRequest $request, int $company): JsonResponse
    {
        $this->inside($company, fn () => $this->accounts->addAdmin($request->admin()));

        return new JsonResponse(['data' => ['added' => true]], Response::HTTP_CREATED);
    }

    public function letAdminSell(AdminSellingRequest $request, int $company, int $admin): JsonResponse
    {
        $this->inside($company, fn () => $this->accounts->letAdminSell($admin, $request->boolean('may_sell')));

        return new JsonResponse(['data' => ['may_sell' => $request->boolean('may_sell')]]);
    }

    /** @param  Closure(): void  $change */
    private function inside(int $companyId, Closure $change): void
    {
        abort_unless($this->companies->exists($companyId), Response::HTTP_NOT_FOUND);
        $this->context->runAs($companyId, $change);
    }
}
