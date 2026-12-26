<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('received_count');
            $table->unsignedSmallInteger('created_count');
            $table->unsignedSmallInteger('duplicate_count');
            $table->unsignedSmallInteger('rejected_count');
            $table->timestamp('created_at');

            $table->index(['device_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_batches');
    }
};
