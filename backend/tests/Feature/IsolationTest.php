<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

it('sees what another request committed, even after the transaction has already read', function (): void {
    config(['database.connections.other' => config('database.connections.'.config('database.default'))]);
    $isThere = fn (): bool => DB::table('cache')->where('key', 'isolation-test')->exists();

    try {
        expect(DB::transactionLevel())->toBe(1)->and($isThere())->toBeFalse();
        DB::connection('other')->table('cache')->insert(['key' => 'isolation-test', 'value' => '1', 'expiration' => 0]);

        expect($isThere())->toBeTrue();
    } finally {
        DB::connection('other')->table('cache')->where('key', 'isolation-test')->delete();
        DB::purge('other');
    }
});
