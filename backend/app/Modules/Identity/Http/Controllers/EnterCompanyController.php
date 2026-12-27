<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\Ports\PlatformAccounts;
use App\Modules\Tenancy\Application\Contracts\TenantDirectory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnterCompanyController
{
    public function __invoke(Request $request, int $company, TenantDirectory $companies, PlatformAccounts $accounts): JsonResponse
    {
        abort_unless($companies->exists($company), Response::HTTP_NOT_FOUND);

        return new JsonResponse(['data' => ['token' => $accounts->issueEntryToken($request->user()->id, $company)]], Response::HTTP_CREATED);
    }
}
