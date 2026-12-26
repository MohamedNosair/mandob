<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\Contracts;

interface CustomerDirectory
{
    /** Null when the current tenant has no such customer. A merged one answers as the customer that was kept. */
    public function find(int $customerId): ?CustomerRef;

    /** The same, and nobody can merge that customer until the transaction ends. */
    public function hold(int $customerId): ?CustomerRef;

    public function hasArea(int $areaId): bool;

    /** Safe to repeat: several invoices may carry the same new customer. The admin reviews it later. Belongs in a transaction. */
    public function register(NewCustomer $customer, int $sellerId): CustomerRef;

    /**
     * Inactive customers too: they may still owe money.
     *
     * @param  list<int>  $customerIds
     * @return array<int, string> names by id
     */
    public function names(array $customerIds): array;

    /**
     * Inactive customers too.
     *
     * @param  list<int>  $customerIds
     * @return array<int, array{name: string, phone: string|null, area_id: int}> by id
     */
    public function contacts(array $customerIds): array;

    /** @return list<int> customers whose name or phone contains the text, inactive ones too */
    public function matching(string $text): array;

    /** @return list<array{id: int, area_id: int, name: string, phone: string|null, address: string|null}> */
    public function activeCustomers(): array;

    /**
     * Holds the customers until the transaction ends.
     *
     * @param  list<int>  $customerIds
     * @return list<int> those that exist and were not merged into another
     */
    public function lockUnmerged(array $customerIds): array;

    /** The duplicate leaves every list. What the kept customer lacks is taken from it. */
    public function merge(int $duplicateId, int $keptId, int $adminId): void;

    /** @return list<array{id: int, name: string}> */
    public function areas(): array;
}
