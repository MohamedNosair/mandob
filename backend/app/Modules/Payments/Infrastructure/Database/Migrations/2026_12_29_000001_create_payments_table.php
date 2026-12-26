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
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->uuid()->unique()->comment('Generated on the device: the idempotency key.');
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2)->comment('What the seller took from the customer.');
            $table->decimal('excess_amount', 12, 2)->comment('The part above what was still due, for the admin to settle.');
            $table->date('business_date');
            $table->timestamp('collected_at')->comment('Device clock.');
            $table->timestamp('received_at')->comment('Server clock.');
            $table->timestamps();

            $table->index(['seller_id', 'business_date']);
        });

        CheckConstraint::alter('ALTER TABLE payments ADD CONSTRAINT payments_amounts_check CHECK (amount > 0 AND excess_amount >= 0 AND excess_amount <= amount)');
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
