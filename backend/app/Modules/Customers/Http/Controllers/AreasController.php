<?php

declare(strict_types=1);

namespace App\Modules\Customers\Http\Controllers;

use App\Modules\Customers\Http\Requests\AreaRequest;
use App\Modules\Customers\Http\Resources\AreaResource;
use App\Modules\Customers\Infrastructure\Models\Area;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class AreasController
{
    public function index(): AnonymousResourceCollection
    {
        return AreaResource::collection(Area::query()->orderBy('name')->get());
    }

    public function store(AreaRequest $request): AreaResource
    {
        return $this->save(new Area, $request);
    }

    public function update(AreaRequest $request, int $area): AreaResource
    {
        return $this->save(Area::query()->findOrFail($area), $request);
    }

    private function save(Area $area, AreaRequest $request): AreaResource
    {
        BusinessRuleException::whenTaken(fn (): bool => $area->fill($request->validated())->save(), 'name', 'customers.area_taken');

        return new AreaResource($area);
    }
}
