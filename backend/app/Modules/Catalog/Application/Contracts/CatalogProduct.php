<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Contracts;

final readonly class CatalogProduct
{
    public function __construct(public int $id, public string $name, public int $unitPriceMinor, public bool $isActive) {}
}
