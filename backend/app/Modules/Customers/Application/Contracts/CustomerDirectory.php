<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\Contracts;

interface CustomerDirectory
{
    /** Null when the current tenant has no such customer. */
    public function find(int $customerId): ?CustomerRef;

    public function hasArea(int $areaId): bool;

    /** Safe to repeat: several invoices may carry the same new customer. The admin reviews it later. */
    public function register(NewCustomer $customer, int $sellerId): CustomerRef;

    /** @return list<array{id: int, area_id: int, name: string, phone: string|null, address: string|null}> */
    public function activeCustomers(): array;

    /** @return list<array{id: int, name: string}> */
    public function areas(): array;
}
