<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Http\Requests\ProductRequest;
use App\Modules\Catalog\Http\Resources\ProductResource;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ProductsController
{
    /** The whole list: every phone already carries it, and the panel searches it as the admin types. */
    public function index(): AnonymousResourceCollection
    {
        return ProductResource::collection(Product::query()->orderBy('name')->get());
    }

    public function store(ProductRequest $request): ProductResource
    {
        return $this->save(new Product, $request);
    }

    public function update(ProductRequest $request, int $product): ProductResource
    {
        return $this->save(Product::query()->findOrFail($product), $request);
    }

    private function save(Product $product, ProductRequest $request): ProductResource
    {
        BusinessRuleException::whenTaken(fn (): bool => $product->fill($request->attributesToSave())->save(), 'sku', 'catalog.sku_taken');

        return new ProductResource($product);
    }
}
