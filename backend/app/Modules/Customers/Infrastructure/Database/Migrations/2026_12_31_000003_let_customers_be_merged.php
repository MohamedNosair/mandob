<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->foreignId('merged_into_id')->nullable()->constrained('customers')->restrictOnDelete()->comment('The customer this one turned out to be. Phones may still send the old id or uuid.');
            $table->foreignId('merged_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('merged_at')->nullable();
        });
    }

    /** Merged customers come back as separate, stopped ones. Their invoices stay with the customer that was kept. */
    public function down(): void
    {
        DB::table('customers')->whereNotNull('merged_into_id')->update(['is_active' => false]);
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('merged_into_id');
            $table->dropConstrainedForeignId('merged_by');
            $table->dropColumn('merged_at');
        });
    }
};
