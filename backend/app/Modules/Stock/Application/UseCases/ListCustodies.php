<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\UseCases;

use App\Modules\Catalog\Application\Contracts\ProductCatalog;
use App\Modules\Identity\Application\Contracts\SellerDirectory;
use App\Modules\Stock\Application\Data\CustodyChange;
use App\Modules\Stock\Application\Data\CustodyLine;
use App\Modules\Stock\Application\Data\CustodyRecord;
use App\Modules\Stock\Application\Ports\Custodies;
use App\Modules\Stock\Application\SellerCash;
use App\Shared\Time\BusinessDay;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Custodies as the admin reads them, with names. */
final readonly class ListCustodies
{
    public function __construct(
        private Custodies $custodies,
        private SellerDirectory $sellers,
        private ProductCatalog $catalog,
        private SellerCash $cash,
        private BusinessDay $day,
    ) {}

    /** @return array<string, mixed> */
    public function day(?string $date): array
    {
        $today = $this->day->today();

        return [
            'date' => $date ?? $today,
            'today' => $today,
            'custodies' => $this->describe($this->custodies->onDate($date ?? $today)),
            'unsettled' => $this->describe($this->custodies->openBefore($today)),
        ];
    }

    /** @return array<string, mixed> */
    public function ofSeller(int $sellerId, int $page): array
    {
        $name = $this->sellers->names([$sellerId])[$sellerId] ?? throw new ModelNotFoundException;
        $found = $this->custodies->ofSeller($sellerId, $page);

        return ['data' => $this->describe($found['custodies']), 'meta' => $found['meta'], 'seller_name' => $name];
    }

    /** @return array<string, mixed> */
    public function one(int $custodyId): array
    {
        $custody = $this->custodies->get($custodyId);
        $changes = $this->custodies->changes($custodyId);
        $products = $this->catalog->find(array_values(array_unique(array_column($changes, 'productId'))));
        $admins = $this->sellers->names(array_values(array_unique(array_column($changes, 'adminId'))));

        return [
            ...$this->describe([$custody])[0],
            'today' => $this->day->today(),
            'cash_due_minor' => $custody->isClosed ? null : $this->cash->dueMinor($custody->sellerId),
            'seller_last_seen_at' => $this->sellers->lastSeenAt($custody->sellerId)?->format(DATE_ATOM),
            'changes' => array_map(fn (CustodyChange $change): array => [
                'product_name' => $products[$change->productId]->name,
                'delta_milli' => $change->deltaMilli,
                'admin_name' => $admins[$change->adminId],
                'changed_at' => $change->changedAt->format(DATE_ATOM),
            ], $changes),
        ];
    }

    /**
     * @param  list<CustodyRecord>  $custodies
     * @return list<array<string, mixed>>
     */
    private function describe(array $custodies): array
    {
        $sellers = $this->sellers->names(array_column($custodies, 'sellerId'));
        $productIds = array_merge(...array_map(fn (CustodyRecord $custody): array => array_keys($custody->lines), $custodies));
        $products = $this->catalog->find(array_values(array_unique($productIds)));

        return array_map(fn (CustodyRecord $custody): array => [
            'id' => $custody->id,
            'seller_id' => $custody->sellerId,
            'seller_name' => $sellers[$custody->sellerId],
            'date' => $custody->businessDate,
            'is_closed' => $custody->isClosed,
            'notes' => $custody->notes,
            'settlement' => $custody->settlement === null ? null : [
                'cash_expected_minor' => $custody->settlement->cashExpectedMinor,
                'cash_received_minor' => $custody->settlement->cashReceivedMinor,
                'notes' => $custody->settlement->notes,
            ],
            'lines' => array_map(fn (CustodyLine $line): array => [
                'product_id' => $line->productId,
                'product_name' => $products[$line->productId]->name,
                'assigned_milli' => $line->assignedMilli,
                'sold_milli' => $line->soldMilli,
                'returned_milli' => $line->returnedMilli,
                'short_milli' => $line->shortMilli,
                'balance_milli' => $line->balanceMilli,
            ], array_values($custody->lines)),
        ], $custodies);
    }
}
