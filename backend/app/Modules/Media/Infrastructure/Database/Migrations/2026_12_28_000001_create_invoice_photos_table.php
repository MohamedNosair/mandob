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
        Schema::create('invoice_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->uuid()->unique()->comment('Generated on the device: the idempotency key.');
            // Restrict, not cascade: deleting the row would leave the file in the bucket with nothing pointing to it.
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->string('storage_disk', 30);
            $table->string('object_key')->unique();
            $table->string('mime', 30);
            $table->unsignedInteger('size_bytes');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->char('sha256', 64);
            $table->timestamp('captured_at')->comment('Device clock.');
            $table->timestamp('uploaded_at')->nullable()->comment('Set once the stored file was checked.');
            $table->timestamps();

            $table->unique(['invoice_id', 'type']);
        });

        CheckConstraint::alter("ALTER TABLE invoice_photos ADD CONSTRAINT invoice_photos_type_check CHECK (type IN ('paper_invoice', 'place'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_photos');
    }
};
