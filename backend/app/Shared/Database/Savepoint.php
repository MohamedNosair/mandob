<?php

declare(strict_types=1);

namespace App\Shared\Database;

use Closure;
use Illuminate\Support\Facades\DB;

/** For a write whose unique violation is caught: PostgreSQL refuses every later query of a transaction after a failed one. */
final class Savepoint
{
    /**
     * Outside a transaction the write runs as it is, so its own deadlock retries keep working.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $write
     * @return TResult
     */
    public static function around(Closure $write): mixed
    {
        return DB::transactionLevel() > 0 ? DB::transaction($write) : $write();
    }
}
