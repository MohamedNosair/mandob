<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_refusals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->uuid('invoice_uuid')->comment('Not a foreign key: a refused invoice is not stored, and may never be.');
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->json('data')->comment('The invoice exactly as the phone sent it.');
            $table->json('errors');
            $table->timestamp('refused_at');

            $table->index(['tenant_id', 'invoice_uuid']);
        });

        Schema::table('invoices', fn (Blueprint $table) => $table->timestamp('corrected_at')->nullable()->comment('By the clock of the phone.'));
    }

    public function down(): void
    {
        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn('corrected_at'));
        Schema::dropIfExists('invoice_refusals');
    }
};
