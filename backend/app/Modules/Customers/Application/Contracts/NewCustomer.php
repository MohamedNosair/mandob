<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\Contracts;

/** A customer the seller met on the road and registered without internet. */
final readonly class NewCustomer
{
    /** @param int|string $area its id, or the name of one the seller did not find in the list */
    public function __construct(
        public string $uuid,
        public string $name,
        public int|string $area,
        public ?string $phone,
        public ?string $address,
    ) {}
}
