<?php

declare(strict_types=1);

use App\Shared\Database\CheckConstraint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->comment('The admin. Null for a sale.');
        });

        Schema::table('stock_assignments', function (Blueprint $table): void {
            $table->foreignId('closed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->decimal('cash_expected', 12, 2)->nullable()->comment('What the seller had to hand over at the settlement.');
            $table->decimal('cash_received', 12, 2)->nullable();
            $table->text('settlement_notes')->nullable();
        });

        CheckConstraint::alter('ALTER TABLE stock_movements DROP CONSTRAINT stock_movements_type_check');
        CheckConstraint::alter("ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_type_check CHECK (type IN ('assign', 'correction', 'sale', 'return', 'adjustment'))");
        CheckConstraint::alter('ALTER TABLE stock_assignment_items DROP CONSTRAINT stock_assignment_items_quantity_check');
        CheckConstraint::alter('ALTER TABLE stock_assignment_items ADD CONSTRAINT stock_assignment_items_quantity_check CHECK (quantity_assigned >= 0)');
        CheckConstraint::alter("ALTER TABLE stock_assignments ADD CONSTRAINT stock_assignments_closed_check CHECK ((status = 'closed') = (closed_at IS NOT NULL))");
    }

    public function down(): void
    {
        // The balances stay right; only the difference between a handover and its correction is lost.
        DB::table('stock_movements')->where('type', 'correction')->update(['type' => 'assign']);
        DB::table('stock_assignment_items')->where('quantity_assigned', 0)->delete();
        CheckConstraint::alter('ALTER TABLE stock_assignments DROP CONSTRAINT stock_assignments_closed_check');
        CheckConstraint::alter('ALTER TABLE stock_assignment_items DROP CONSTRAINT stock_assignment_items_quantity_check');
        CheckConstraint::alter('ALTER TABLE stock_assignment_items ADD CONSTRAINT stock_assignment_items_quantity_check CHECK (quantity_assigned > 0)');
        CheckConstraint::alter('ALTER TABLE stock_movements DROP CONSTRAINT stock_movements_type_check');
        CheckConstraint::alter("ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_type_check CHECK (type IN ('assign', 'sale', 'return', 'adjustment'))");

        Schema::table('stock_assignments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('closed_by');
            $table->dropColumn(['cash_expected', 'cash_received', 'settlement_notes']);
        });
        Schema::table('stock_movements', fn (Blueprint $table) => $table->dropConstrainedForeignId('created_by'));
    }
};
