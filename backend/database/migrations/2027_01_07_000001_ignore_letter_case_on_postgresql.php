<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** MySQL's collation already treats "P1" and "p1" as one code. PostgreSQL needs a collation that does the same. */
return new class extends Migration
{
    private const array COLUMNS = ['products' => 'sku', 'areas' => 'name', 'tenants' => 'slug'];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("CREATE COLLATION IF NOT EXISTS ignore_case (provider = icu, locale = 'und-u-ks-level1', deterministic = false)");
        $this->collate('ignore_case');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $this->collate('default');
        DB::statement('DROP COLLATION IF EXISTS ignore_case');
    }

    private function collate(string $collation): void
    {
        foreach (self::COLUMNS as $table => $column) {
            $length = DB::scalar('SELECT character_maximum_length FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?', [$table, $column]);
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE varchar({$length}) COLLATE \"{$collation}\"");
        }
    }
};
