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
        Schema::table('invoices', function (Blueprint $table): void {
            $table->foreignId('collector_id')->nullable()->after('seller_id')->constrained('users')->restrictOnDelete()->comment('Whose phone gets the debt. seller_id stays who sold.');
        });
        DB::statement('UPDATE invoices SET collector_id = seller_id');
        Schema::table('invoices', fn (Blueprint $table) => $table->unsignedBigInteger('collector_id')->nullable(false)->change());

        Schema::create('invoice_transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('from_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('to_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('moved_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('moved_at');
        });

        Schema::table('invoice_review_flags', function (Blueprint $table): void {
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_review_flags', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn('reviewed_at');
        });
        Schema::dropIfExists('invoice_transfers');
        Schema::table('invoices', fn (Blueprint $table) => $table->dropConstrainedForeignId('collector_id'));
    }
};
