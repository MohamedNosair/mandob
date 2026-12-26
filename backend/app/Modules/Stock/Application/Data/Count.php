<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Data;

/** What the admin counted at the settlement, next to what the page said was expected. */
final readonly class Count
{
    /**
     * @param  array<int, int>  $expectedMilli  by product id
     * @param  array<int, int>  $returnedMilli  by product id
     */
    public function __construct(
        public array $expectedMilli,
        public array $returnedMilli,
        public int $cashExpectedMinor,
        public int $cashReceivedMinor,
        public ?string $notes,
    ) {}
}
