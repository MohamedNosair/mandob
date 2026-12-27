<?php

declare(strict_types=1);

namespace App\Modules\Customers\Infrastructure;

use App\Modules\Customers\Application\Contracts\CustomerDirectory;
use App\Modules\Customers\Application\Contracts\CustomerRef;
use App\Modules\Customers\Application\Contracts\NewCustomer;
use App\Modules\Customers\Infrastructure\Models\Area;
use App\Modules\Customers\Infrastructure\Models\Customer;
use App\Shared\Database\TextSearch;

final class EloquentCustomerDirectory implements CustomerDirectory
{
    public function find(int $customerId): ?CustomerRef
    {
        $customer = Customer::query()->find($customerId);

        return $this->refTo($customer?->merged_into_id === null ? $customer : Customer::query()->find($customer->merged_into_id));
    }

    public function hold(int $customerId): ?CustomerRef
    {
        // The kept customer may itself have been merged a moment ago.
        do {
            $customer = Customer::query()->sharedLock()->find($customerId);
            $customerId = $customer?->merged_into_id;
        } while ($customerId !== null);

        return $this->refTo($customer);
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
                'area_id' => $this->areaId($customer->area),
                'name' => $customer->name,
                'phone' => $customer->phone,
                'address' => $customer->address,
            ])->forceFill(['uuid' => $customer->uuid, 'registered_by' => $sellerId, 'needs_review' => true]);
            $record->save();
        }

        return $record->wasRecentlyCreated ? new CustomerRef($record->id, $record->area_id) : $this->hold($record->id);
    }

    public function lockUnmerged(array $customerIds): array
    {
        return array_values(Customer::query()->unmerged()->whereKey($customerIds)->orderBy('id')->lockForUpdate()->pluck('id')->all());
    }

    public function merge(int $duplicateId, int $keptId, int $adminId): void
    {
        $duplicate = Customer::query()->findOrFail($duplicateId);
        $kept = Customer::query()->findOrFail($keptId);

        $kept->fill(['phone' => $kept->phone ?? $duplicate->phone, 'address' => $kept->address ?? $duplicate->address])->save();
        $duplicate->forceFill(['merged_into_id' => $keptId, 'merged_by' => $adminId, 'merged_at' => now(), 'needs_review' => false])->save();
        // Earlier duplicates of the duplicate point straight to the kept one, so an old id is found in one step.
        Customer::query()->where('merged_into_id', $duplicateId)->update(['merged_into_id' => $keptId]);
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
        return array_values(Customer::query()->where(TextSearch::anyOf(['name', 'phone'], $text))->pluck('id')->all());
    }

    public function activeCustomers(): array
    {
        return array_values(Customer::query()
            ->unmerged()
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

    /** Two phones may name the same new area, even at the same moment: it is added once. */
    private function areaId(int|string $area): int
    {
        return is_int($area) ? $area : Area::query()->firstOrCreate(['name' => $area])->id;
    }

    private function refTo(?Customer $customer): ?CustomerRef
    {
        return $customer === null ? null : new CustomerRef($customer->id, $customer->area_id);
    }
}
