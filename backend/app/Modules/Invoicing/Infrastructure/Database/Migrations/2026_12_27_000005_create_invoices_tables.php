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
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->uuid()->unique()->comment('Generated on the device: the idempotency key.');
            $table->string('invoice_number', 30);
            $table->string('device_number', 30)->comment('Written on the paper invoice.');
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->foreignId('assignment_id')->constrained('stock_assignments')->restrictOnDelete();
            $table->date('business_date');
            $table->string('payment_type', 20);
            $table->string('payment_status', 20);
            $table->decimal('total', 12, 2);
            $table->decimal('paid_amount', 12, 2);
            $table->decimal('balance_due', 12, 2)->storedAs('total - paid_amount');
            $table->timestamp('issued_at')->comment('Device clock.');
            $table->timestamp('received_at')->comment('Server clock.');
            $table->timestamps();

            $table->unique(['tenant_id', 'invoice_number']);
            $table->unique(['tenant_id', 'device_number']);
            $table->index(['tenant_id', 'business_date']);
            $table->index(['seller_id', 'business_date']);
        });

        Schema::create('invoice_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('product_name');
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('line_total', 12, 2);

            $table->unique(['invoice_id', 'product_id']);
        });

        Schema::create('invoice_installments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->uuid()->unique();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->date('due_date');
            $table->decimal('amount', 12, 2);
            $table->timestamps();

            $table->unique(['invoice_id', 'sequence']);
            $table->index(['tenant_id', 'due_date']);
        });

        Schema::create('invoice_review_flags', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 40);
            $table->json('details')->nullable();
            $table->timestamp('created_at');

            $table->unique(['invoice_id', 'reason']);
        });

        Schema::create('invoice_counters', function (Blueprint $table): void {
            $table->foreignId('tenant_id')->primary()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('last_number');
        });

        CheckConstraint::alter("ALTER TABLE invoices ADD CONSTRAINT invoices_payment_type_check CHECK (payment_type IN ('cash', 'installments', 'deferred'))");
        CheckConstraint::alter("ALTER TABLE invoices ADD CONSTRAINT invoices_payment_status_check CHECK (payment_status IN ('unpaid', 'partial', 'paid'))");
        CheckConstraint::alter('ALTER TABLE invoices ADD CONSTRAINT invoices_amounts_check CHECK (total >= 0 AND paid_amount >= 0 AND paid_amount <= total)');
        CheckConstraint::alter('ALTER TABLE invoice_items ADD CONSTRAINT invoice_items_amounts_check CHECK (quantity > 0 AND unit_price >= 0 AND line_total >= 0)');
        CheckConstraint::alter('ALTER TABLE invoice_installments ADD CONSTRAINT invoice_installments_amount_check CHECK (amount > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_counters');
        Schema::dropIfExists('invoice_review_flags');
        Schema::dropIfExists('invoice_installments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
