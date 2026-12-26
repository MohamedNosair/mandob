<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An admin's correction of an invoice adds a second sale movement of the same product. An invoice itself is still stored once, by its uuid. */
return new class extends Migration
{
    public function up(): void
    {
        // First, because MySQL needs an index for the foreign key at all times.
        Schema::table('stock_movements', fn (Blueprint $table) => $table->index(['invoice_id', 'product_id']));
        Schema::table('stock_movements', fn (Blueprint $table) => $table->dropUnique(['invoice_id', 'product_id', 'type']));
    }

    /** Fails once an invoice was corrected: its movements cannot be merged without rewriting the ledger. */
    public function down(): void
    {
        Schema::table('stock_movements', fn (Blueprint $table) => $table->unique(['invoice_id', 'product_id', 'type']));
        Schema::table('stock_movements', fn (Blueprint $table) => $table->dropIndex(['invoice_id', 'product_id']));
    }
};
