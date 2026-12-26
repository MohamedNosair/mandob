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
        Schema::table('tenants', fn (Blueprint $table) => $table->date('subscription_ends_on')->nullable()->after('status')->comment('The last paid day. Null: no end.'));

        Schema::create('subscription_renewals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('previous_ends_on')->nullable();
            $table->date('ends_on');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
        });

        CheckConstraint::alter('ALTER TABLE subscription_renewals ADD CONSTRAINT subscription_renewals_amount_check CHECK (amount >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_renewals');
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('subscription_ends_on'));
    }
};
