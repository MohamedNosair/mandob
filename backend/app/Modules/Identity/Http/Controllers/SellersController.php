<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\Ports\Sellers;
use App\Modules\Identity\Application\UseCases\ResetSellerPassword;
use App\Modules\Identity\Domain\UserRole;
use App\Modules\Identity\Http\Requests\AddSellerRequest;
use App\Modules\Identity\Http\Requests\ResetPasswordRequest;
use App\Modules\Identity\Http\Requests\SellerRequest;
use App\Modules\Identity\Http\Requests\SellerStatusRequest;
use App\Modules\Identity\Http\Resources\SellerResource;
use App\Modules\Identity\Infrastructure\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

final readonly class SellersController
{
    public function __construct(private Sellers $sellers) {}

    public function index(): AnonymousResourceCollection
    {
        return SellerResource::collection(User::query()->where('role', UserRole::Seller)->with('devices.token')->orderBy('name')->get());
    }

    public function store(AddSellerRequest $request): JsonResponse
    {
        $id = $this->sellers->add($request->profile(), $request->validated('password'), $request->user()->id);

        return $this->show($id)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(SellerRequest $request, int $seller): SellerResource
    {
        $this->sellers->update($seller, $request->profile());

        return $this->show($seller);
    }

    public function setStatus(SellerStatusRequest $request, int $seller): SellerResource
    {
        $this->sellers->setActive($seller, $request->boolean('is_active'));

        return $this->show($seller);
    }

    public function resetPassword(ResetPasswordRequest $request, int $seller, ResetSellerPassword $reset): SellerResource
    {
        $reset->handle($seller, $request->validated('password'));

        return $this->show($seller);
    }

    private function show(int $sellerId): SellerResource
    {
        return new SellerResource(User::query()->with('devices.token')->findOrFail($sellerId));
    }
}
