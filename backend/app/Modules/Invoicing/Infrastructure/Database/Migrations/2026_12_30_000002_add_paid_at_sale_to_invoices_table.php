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
        Schema::table('invoices', function (Blueprint $table): void {
            $table->decimal('paid_at_sale', 12, 2)->default(0)->after('total')->comment('Cash or down payment. Later payments are in the payments table.');
        });

        DB::statement('UPDATE invoices SET paid_at_sale = paid_amount - (SELECT COALESCE(SUM(amount - excess_amount), 0) FROM payments WHERE payments.invoice_id = invoices.id)');
        CheckConstraint::alter('ALTER TABLE invoices ADD CONSTRAINT invoices_paid_at_sale_check CHECK (paid_at_sale >= 0 AND paid_at_sale <= paid_amount)');
    }

    public function down(): void
    {
        CheckConstraint::alter('ALTER TABLE invoices DROP CONSTRAINT invoices_paid_at_sale_check');
        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn('paid_at_sale'));
    }
};
