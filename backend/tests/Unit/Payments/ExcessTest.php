<?php

declare(strict_types=1);

use App\Modules\Payments\Domain\Excess;

it('covers the debt in the order the payments arrived', function (int $debt, array $excess): void {
    expect(Excess::of([7 => 600, 9 => 500], $debt))->toBe($excess);
})->with([
    'enough debt for both' => [1100, [7 => 0, 9 => 0]],
    'the second goes over' => [900, [7 => 0, 9 => 200]],
    'the first takes it all' => [600, [7 => 0, 9 => 500]],
    'no debt' => [0, [7 => 600, 9 => 500]],
]);
