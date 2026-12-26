<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Application\Ports\Companies;
use App\Modules\Tenancy\Application\UseCases\AddCompany;
use App\Modules\Tenancy\Application\UseCases\RenewSubscription;
use App\Modules\Tenancy\Http\Requests\AddCompanyRequest;
use App\Modules\Tenancy\Http\Requests\CompanyStatusRequest;
use App\Modules\Tenancy\Http\Requests\RenewalRequest;
use App\Modules\Tenancy\Http\Resources\CompanyResource;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

final class CompaniesController
{
    public function index(): AnonymousResourceCollection
    {
        return CompanyResource::collection(Tenant::query()->with('renewals')->orderBy('name')->get());
    }

    public function store(AddCompanyRequest $request, AddCompany $add): JsonResponse
    {
        $id = $add->handle($request->validated('name'), $request->validated('code'), $request->validated('ends_on'));

        return $this->show($id)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function renew(RenewalRequest $request, int $company, RenewSubscription $renew): CompanyResource
    {
        $renew->handle($company, $request->validated('ends_on'), $request->integer('amount_minor'), $request->user()->id);

        return $this->show($company);
    }

    public function setStatus(CompanyStatusRequest $request, int $company, Companies $companies): CompanyResource
    {
        $companies->setActive($company, $request->boolean('is_active'));

        return $this->show($company);
    }

    private function show(int $companyId): CompanyResource
    {
        return new CompanyResource(Tenant::query()->with('renewals')->findOrFail($companyId));
    }
}
