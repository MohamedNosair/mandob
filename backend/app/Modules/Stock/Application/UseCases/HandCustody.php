<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\UseCases;

use App\Modules\Catalog\Application\Contracts\ProductCatalog;
use App\Modules\Identity\Application\Contracts\SellerDirectory;
use App\Modules\Stock\Application\BusinessDay;
use App\Modules\Stock\Application\Data\NewCustody;
use App\Modules\Stock\Application\Ports\Custodies;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;

/**
 * Gives a seller today's goods. Only today's: a phone always works from its latest custody,
 * so one handed over early would replace the goods still being sold today.
 */
final readonly class HandCustody
{
    private const int DEADLOCK_ATTEMPTS = 3;

    public function __construct(
        private SellerDirectory $sellers,
        private ProductCatalog $catalog,
        private Custodies $custodies,
        private BusinessDay $day,
    ) {}

    /** @param non-empty-array<int, int> $quantitiesMilli keyed by product id */
    public function handle(int $adminId, int $sellerId, array $quantitiesMilli, ?string $notes): void
    {
        if (! $this->sellers->isActiveSeller($sellerId)) {
            throw BusinessRuleException::because('seller_id', 'stock.seller');
        }

        $this->refuseUnavailableProducts(array_keys($quantitiesMilli));
        $custody = new NewCustody($sellerId, $adminId, $this->day->today(), $quantitiesMilli, $notes);

        BusinessRuleException::whenTaken(
            fn () => DB::transaction(fn () => $this->custodies->hand($custody), self::DEADLOCK_ATTEMPTS),
            'seller_id',
            'stock.already_handed',
        );
    }

    /** @param list<int> $productIds */
    private function refuseUnavailableProducts(array $productIds): void
    {
        $products = $this->catalog->find($productIds);

        foreach ($productIds as $id) {
            if (! isset($products[$id]) || ! $products[$id]->isActive) {
                throw BusinessRuleException::because('items', 'stock.product', ['name' => $products[$id]->name ?? '#'.$id]);
            }
        }
    }
}
