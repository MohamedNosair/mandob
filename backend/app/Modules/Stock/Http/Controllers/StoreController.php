<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Controllers;

use App\Modules\Stock\Application\Ports\Store;
use App\Modules\Stock\Application\UseCases\CountStore;
use App\Modules\Stock\Http\Requests\CountStoreRequest;
use Illuminate\Http\JsonResponse;

final readonly class StoreController
{
    public function __construct(private Store $store) {}

    public function index(): JsonResponse
    {
        $balances = $this->store->balances();

        return new JsonResponse(['data' => array_map(fn (int $id, int $milli): array => ['product_id' => $id, 'balance_milli' => $milli], array_keys($balances), $balances)]);
    }

    public function count(CountStoreRequest $request, int $product, CountStore $count): JsonResponse
    {
        $count->handle($product, $request->user()->id, $request->seenMilli(), $request->integer('quantity_milli'));

        return $this->index();
    }
}
