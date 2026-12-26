<?php

declare(strict_types=1);

use App\Shared\Database\CheckConstraint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('assignment_id')->constrained('stock_assignments')->restrictOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->decimal('quantity', 12, 3)->comment('Signed. The balance is the sum.');
            $table->timestamp('occurred_at');
            $table->timestamp('created_at');

            $table->unique(['invoice_id', 'product_id', 'type']);
            $table->index(['assignment_id', 'product_id']);
        });

        CheckConstraint::alter("ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_type_check CHECK (type IN ('assign', 'sale', 'return', 'adjustment'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
