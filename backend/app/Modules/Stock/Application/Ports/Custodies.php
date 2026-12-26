<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Ports;

use App\Modules\Stock\Application\Data\CustodyChange;
use App\Modules\Stock\Application\Data\CustodyRecord;
use App\Modules\Stock\Application\Data\NewCustody;
use App\Modules\Stock\Application\Data\Settlement;
use DateTimeImmutable;

/** Every write belongs in one transaction with the lock before it. */
interface Custodies
{
    public function hand(NewCustody $custody): void;

    /** Unknown ids are a 404. */
    public function get(int $custodyId): CustodyRecord;

    /** Holds all custodies of the seller, so sales, corrections and settlements take turns. Must come first in the transaction. */
    public function lock(int $custodyId): CustodyRecord;

    /** @return list<CustodyRecord> */
    public function onDate(string $businessDate): array;

    /** @return list<CustodyRecord> still to be settled, oldest first */
    public function openBefore(string $businessDate): array;

    /** @return array{custodies: list<CustodyRecord>, meta: array{current_page: int, last_page: int, total: int}} newest first */
    public function ofSeller(int $sellerId, int $page): array;

    public function hasOpenBefore(int $sellerId, string $businessDate): bool;

    /** @param array<int, int> $deltasMilli signed, by product id */
    public function correct(CustodyRecord $custody, array $deltasMilli, int $adminId): void;

    /** @return list<CustodyChange> oldest first */
    public function changes(int $custodyId): array;

    /** @param array<int, int> $returnedMilli by product id, one for every line */
    public function settle(CustodyRecord $custody, array $returnedMilli, Settlement $settlement): void;

    /**
     * What each seller was asked for in all earlier settlements, and when the last one was.
     *
     * @param  list<int>  $sellerIds
     * @return array<int, array{cash_minor: int, last_at: DateTimeImmutable}> by seller id; one never settled is left out
     */
    public function settledCash(array $sellerIds): array;
}
