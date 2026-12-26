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
        Schema::create('payment_corrections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->decimal('amount_change', 12, 2)->comment('Added to the amount. Zero when only the excess moved because another payment was corrected.');
            $table->decimal('excess_change', 12, 2);
            $table->string('reason');
            $table->foreignId('corrected_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
        });

        CheckConstraint::alter('ALTER TABLE payment_corrections ADD CONSTRAINT payment_corrections_change_check CHECK (amount_change <> 0 OR excess_change <> 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_corrections');
    }
};
