<?php

declare(strict_types=1);

namespace App\Modules\Customers\Infrastructure;

use App\Modules\Customers\Application\Contracts\CustomerDirectory;
use App\Modules\Customers\Application\Contracts\CustomerRef;
use App\Modules\Customers\Application\Contracts\NewCustomer;
use App\Modules\Customers\Infrastructure\Models\Area;
use App\Modules\Customers\Infrastructure\Models\Customer;

final class EloquentCustomerDirectory implements CustomerDirectory
{
    public function find(int $customerId): ?CustomerRef
    {
        return $this->refTo(Customer::query()->find($customerId));
    }

    public function hasArea(int $areaId): bool
    {
        return Area::query()->whereKey($areaId)->exists();
    }

    public function register(NewCustomer $customer, int $sellerId): CustomerRef
    {
        $record = Customer::query()->where('uuid', $customer->uuid)->first();

        if ($record === null) {
            $record = new Customer([
                'area_id' => $customer->areaId,
                'name' => $customer->name,
                'phone' => $customer->phone,
            ])->forceFill(['uuid' => $customer->uuid, 'registered_by' => $sellerId, 'needs_review' => true]);
            $record->save();
        }

        return new CustomerRef($record->id, $record->area_id);
    }

    public function names(array $customerIds): array
    {
        return Customer::query()->whereKey($customerIds)->pluck('name', 'id')->all();
    }

    public function contacts(array $customerIds): array
    {
        return Customer::query()->whereKey($customerIds)->get(['id', 'name', 'phone', 'area_id'])
            ->mapWithKeys(fn (Customer $customer): array => [$customer->id => ['name' => $customer->name, 'phone' => $customer->phone, 'area_id' => $customer->area_id]])
            ->all();
    }

    public function matching(string $text): array
    {
        return array_values(Customer::query()->whereAny(['name', 'phone'], 'like', '%'.addcslashes($text, '%_\\').'%')->pluck('id')->all());
    }

    public function activeCustomers(): array
    {
        return array_values(Customer::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'area_id', 'name', 'phone', 'address'])
            ->map(fn (Customer $customer): array => [
                'id' => $customer->id,
                'area_id' => $customer->area_id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'address' => $customer->address,
            ])
            ->all());
    }

    public function areas(): array
    {
        return array_values(Area::query()
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn (Area $area): array => ['id' => $area->id, 'name' => $area->name])
            ->all());
    }

    private function refTo(?Customer $customer): ?CustomerRef
    {
        return $customer === null ? null : new CustomerRef($customer->id, $customer->area_id);
    }
}
