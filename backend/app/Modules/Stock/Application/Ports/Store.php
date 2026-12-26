<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Ports;

/** The company's own store: what is there before a seller takes it. */
interface Store
{
    /** @return array<int, int> what is left, by product id; below zero when more was handed out than was counted. Products never counted are left out. */
    public function balances(): array;

    /** Makes the balance this much from now on, by an entry for the difference. */
    public function count(int $productId, int $quantityMilli, int $adminId): void;
}
