<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The unique index stays: it allows any number of products without a code, and each written code once. */
return new class extends Migration
{
    public function up(): void
    {
        $this->allowNull(true);
    }

    public function down(): void
    {
        DB::table('products')->whereNull('sku')->update(['sku' => DB::raw("CONCAT('#', id)")]);
        $this->allowNull(false);
    }

    private function allowNull(bool $isAllowed): void
    {
        // On PostgreSQL change() would rewrite the type and lose the collation that ignores letter case.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE products ALTER COLUMN sku '.($isAllowed ? 'DROP' : 'SET').' NOT NULL');

            return;
        }

        Schema::table('products', fn (Blueprint $table) => $table->string('sku', 64)->nullable($isAllowed)->change());
    }
};
