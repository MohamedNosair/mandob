<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Controllers;

use App\Modules\Stock\Application\UseCases\CorrectCustody;
use App\Modules\Stock\Application\UseCases\HandCustody;
use App\Modules\Stock\Application\UseCases\ListCustodies;
use App\Modules\Stock\Application\UseCases\ListSellerCash;
use App\Modules\Stock\Application\UseCases\SettleCustody;
use App\Modules\Stock\Http\Requests\CorrectCustodyRequest;
use App\Modules\Stock\Http\Requests\HandCustodyRequest;
use App\Modules\Stock\Http\Requests\ListCustodiesRequest;
use App\Modules\Stock\Http\Requests\PageRequest;
use App\Modules\Stock\Http\Requests\SettleCustodyRequest;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final readonly class CustodiesController
{
    public function __construct(private ListCustodies $list) {}

    public function index(ListCustodiesRequest $request): JsonResponse
    {
        return new JsonResponse(['data' => $this->list->day($request->validated('date'))]);
    }

    public function ofSeller(PageRequest $request, int $seller): JsonResponse
    {
        return new JsonResponse($this->list->ofSeller($seller, $request->integer('page', 1)));
    }

    public function cash(ListSellerCash $list): JsonResponse
    {
        return new JsonResponse(['data' => $list->handle()]);
    }

    public function show(int $custody): JsonResponse
    {
        return new JsonResponse(['data' => $this->list->one($custody)]);
    }

    public function store(HandCustodyRequest $request, HandCustody $hand): JsonResponse
    {
        $hand->handle($request->user()->id, $request->integer('seller_id'), $request->quantitiesMilli(), $request->validated('notes'));

        return new JsonResponse(['data' => $this->list->day(null)], Response::HTTP_CREATED);
    }

    public function correct(CorrectCustodyRequest $request, int $custody, CorrectCustody $correct): JsonResponse
    {
        $correct->handle($custody, $request->user()->id, $request->seenMilli(), $request->wantedMilli());

        return $this->show($custody);
    }

    public function settle(SettleCustodyRequest $request, int $custody, SettleCustody $settle): JsonResponse
    {
        $settle->handle($custody, $request->user()->id, $request->count());

        return $this->show($custody);
    }
}
