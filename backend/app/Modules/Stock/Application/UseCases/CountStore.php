<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\UseCases;

use App\Modules\Catalog\Application\Contracts\ProductCatalog;
use App\Modules\Stock\Application\Ports\Store;
use App\Modules\Tenancy\Application\Contracts\TenantDirectory;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/** Goods arrived, or someone counted them. Either way the admin says how much is in the store now. */
final readonly class CountStore
{
    private const int DEADLOCK_ATTEMPTS = 3;

    public function __construct(private Store $store, private ProductCatalog $catalog, private TenantDirectory $tenants, private TenantContext $context) {}

    /** @param int|null $seenMilli what the admin was shown; null for a product never counted */
    public function handle(int $productId, int $adminId, ?int $seenMilli, int $quantityMilli): void
    {
        if (! isset($this->catalog->find([$productId])[$productId])) {
            throw new ModelNotFoundException;
        }

        DB::transaction(function () use ($productId, $adminId, $seenMilli, $quantityMilli): void {
            $this->tenants->lock($this->context->id());

            // A custody was handed over meanwhile, or this same request arrived twice.
            if (($this->store->balances()[$productId] ?? null) !== $seenMilli) {
                throw BusinessRuleException::because('quantity_milli', 'stock.store_changed');
            }

            $this->store->count($productId, $quantityMilli, $adminId);
        }, self::DEADLOCK_ATTEMPTS);
    }
}
