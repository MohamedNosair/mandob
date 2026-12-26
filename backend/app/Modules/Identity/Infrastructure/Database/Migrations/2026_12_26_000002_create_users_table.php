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
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('phone', 16)->comment('E.164');
            $table->string('password');
            $table->string('role', 20);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'phone']);
        });

        CheckConstraint::alter("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'seller', 'super_admin'))");
        CheckConstraint::alter("ALTER TABLE users ADD CONSTRAINT users_tenant_role_check CHECK ((role = 'super_admin') = (tenant_id IS NULL))");
        CheckConstraint::alter("ALTER TABLE users ADD CONSTRAINT users_phone_check CHECK (REGEXP_LIKE(phone, '^[+][1-9][0-9]{6,14}$'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
