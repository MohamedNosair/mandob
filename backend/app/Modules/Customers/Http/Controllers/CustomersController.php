<?php

declare(strict_types=1);

namespace App\Modules\Customers\Http\Controllers;

use App\Modules\Customers\Http\Requests\CustomerRequest;
use App\Modules\Customers\Http\Requests\ListCustomersRequest;
use App\Modules\Customers\Http\Resources\CustomerResource;
use App\Modules\Customers\Infrastructure\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class CustomersController
{
    private const int PER_PAGE = 50;

    public function index(ListCustomersRequest $request): AnonymousResourceCollection
    {
        $like = '%'.addcslashes((string) $request->validated('search'), '%_\\').'%';

        return CustomerResource::collection(Customer::query()
            ->unmerged()
            ->when($request->filled('search'), fn (Builder $query) => $query->whereAny(['name', 'phone', 'address'], 'like', $like))
            ->when($request->filled('area_id'), fn (Builder $query) => $query->where('area_id', $request->integer('area_id')))
            ->when($request->boolean('needs_review'), fn (Builder $query) => $query->where('needs_review', true))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE));
    }

    public function store(CustomerRequest $request): CustomerResource
    {
        $customer = Customer::query()->create($request->validated());

        return new CustomerResource($customer->refresh());
    }

    /** Saving a customer a seller registered on the road is the admin's review of it. */
    public function update(CustomerRequest $request, int $customer): CustomerResource
    {
        $record = Customer::query()->unmerged()->findOrFail($customer);
        $record->fill($request->validated())->forceFill(['needs_review' => false])->save();

        return new CustomerResource($record);
    }
}
