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
        Schema::create('stock_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->date('business_date');
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('open');
            $table->timestamp('assigned_at');
            $table->timestamp('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'seller_id', 'business_date']);
        });

        Schema::create('stock_assignment_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('assignment_id')->constrained('stock_assignments')->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity_assigned', 12, 3);
            $table->decimal('quantity_returned', 12, 3)->nullable();
            $table->decimal('quantity_short', 12, 3)->nullable();
            $table->timestamps();

            $table->unique(['assignment_id', 'product_id']);
        });

        CheckConstraint::alter("ALTER TABLE stock_assignments ADD CONSTRAINT stock_assignments_status_check CHECK (status IN ('open', 'reconciling', 'closed'))");
        CheckConstraint::alter('ALTER TABLE stock_assignment_items ADD CONSTRAINT stock_assignment_items_quantity_check CHECK (quantity_assigned > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_assignment_items');
        Schema::dropIfExists('stock_assignments');
    }
};
