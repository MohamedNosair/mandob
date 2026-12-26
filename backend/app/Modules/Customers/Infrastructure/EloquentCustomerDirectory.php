<?php

declare(strict_types=1);

namespace App\Modules\Customers\Infrastructure;

use App\Modules\Customers\Application\Contracts\CustomerDirectory;
use App\Modules\Customers\Infrastructure\Models\Customer;

final class EloquentCustomerDirectory implements CustomerDirectory
{
    public function areaIdOf(int $customerId): ?int
    {
        return Customer::query()->find($customerId, ['id', 'area_id'])?->area_id;
    }
}
