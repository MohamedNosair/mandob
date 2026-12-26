<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\Contracts;

/** A customer the seller met on the road and registered without internet. */
final readonly class NewCustomer
{
    public function __construct(
        public string $uuid,
        public string $name,
        public int $areaId,
        public ?string $phone,
    ) {}
}
