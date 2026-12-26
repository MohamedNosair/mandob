<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Application\Ports\CompanyPeople;
use App\Modules\Identity\Http\Requests\AddAdminRequest;
use App\Modules\Tenancy\Application\Contracts\TenantDirectory;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class CompanyPeopleController
{
    public function index(CompanyPeople $people): JsonResponse
    {
        return new JsonResponse(['data' => $people->all()]);
    }

    public function addAdmin(AddAdminRequest $request, int $company, TenantDirectory $companies, TenantContext $context, Accounts $accounts): JsonResponse
    {
        abort_unless($companies->exists($company), Response::HTTP_NOT_FOUND);
        $context->runAs($company, fn () => $accounts->addAdmin($request->validated('name'), $request->validated('phone'), $request->validated('password')));

        return new JsonResponse(['data' => ['added' => true]], Response::HTTP_CREATED);
    }
}
