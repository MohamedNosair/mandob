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
        Schema::create('invoice_locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('invoice_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('accuracy_m', 10, 2)->nullable();
            $table->timestamp('captured_at')->nullable();
        });

        CheckConstraint::alter("ALTER TABLE invoice_locations ADD CONSTRAINT invoice_locations_status_check CHECK (status IN ('captured', 'low_accuracy', 'unavailable', 'permission_denied', 'timeout'))");
        CheckConstraint::alter("ALTER TABLE invoice_locations ADD CONSTRAINT invoice_locations_coordinates_check CHECK ((status IN ('captured', 'low_accuracy')) = (latitude IS NOT NULL AND longitude IS NOT NULL AND accuracy_m IS NOT NULL AND captured_at IS NOT NULL))");
        CheckConstraint::alter('ALTER TABLE invoice_locations ADD CONSTRAINT invoice_locations_range_check CHECK (latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180)');
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_locations');
    }
};
