<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Controllers;

use App\Modules\Stock\Application\BusinessDay;
use App\Modules\Stock\Application\UseCases\HandCustody;
use App\Modules\Stock\Application\UseCases\ListCustodies;
use App\Modules\Stock\Http\Requests\HandCustodyRequest;
use App\Modules\Stock\Http\Requests\ListCustodiesRequest;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final readonly class CustodiesController
{
    public function __construct(private BusinessDay $day, private ListCustodies $list) {}

    public function index(ListCustodiesRequest $request): JsonResponse
    {
        return $this->on($request->validated('date') ?? $this->day->today());
    }

    public function store(HandCustodyRequest $request, HandCustody $hand): JsonResponse
    {
        $hand->handle($request->user()->id, $request->integer('seller_id'), $request->quantitiesMilli(), $request->validated('notes'));

        return $this->on($this->day->today())->setStatusCode(Response::HTTP_CREATED);
    }

    private function on(string $date): JsonResponse
    {
        return new JsonResponse(['data' => ['date' => $date, 'today' => $this->day->today(), 'custodies' => $this->list->handle($date)]]);
    }
}
