<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->uuid()->nullable()->unique()->after('tenant_id')->comment('Set when a seller registered the customer on a device.');
            $table->foreignId('registered_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->boolean('needs_review')->default(false);
            $table->string('phone', 30)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('registered_by');
            $table->dropColumn(['uuid', 'needs_review']);
        });
    }
};
