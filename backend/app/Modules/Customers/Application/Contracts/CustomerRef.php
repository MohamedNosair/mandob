<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\Contracts;

final readonly class CustomerRef
{
    public function __construct(public int $id, public int $areaId) {}
}
