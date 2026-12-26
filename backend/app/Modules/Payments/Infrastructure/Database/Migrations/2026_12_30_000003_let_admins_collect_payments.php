<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->renameColumn('seller_id', 'collected_by');
            $table->unsignedBigInteger('device_id')->nullable()->comment('Null when an admin collected.')->change();
        });
    }

    /** Fails while admin payments exist: they have no device, and money records are not deleted. */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('device_id')->nullable(false)->change();
            $table->renameColumn('collected_by', 'seller_id');
        });
    }
};
