<?php

declare(strict_types=1);

namespace App\Shared\Database;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/** CHECK constraints in migrations. MySQL and PostgreSQL are the real databases; SQLite is only for trying the apps on a local machine. */
final class CheckConstraint
{
    /** SQLite cannot add or drop a CHECK on an existing table, so there the rules are left to the application. */
    public static function alter(string $statement): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement($statement);

            return;
        }

        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('SQLite is for local machines only: it would run without the CHECK constraints.');
        }
    }
}
