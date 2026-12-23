<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->enum('salary_type', ['monthly', 'hourly', 'commission', 'fixed'])->default('monthly')->after('user_id');
            $table->decimal('monthly_salary', 10, 2)->nullable()->after('salary_type');
            $table->decimal('hourly_rate', 10, 2)->nullable()->after('monthly_salary');
            $table->decimal('commission_rate', 5, 2)->nullable()->after('hourly_rate');
            $table->date('joining_date')->nullable()->after('commission_rate');
            $table->enum('salary_status', ['active', 'inactive', 'on_hold'])->default('active')->after('joining_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['salary_type', 'monthly_salary', 'hourly_rate', 'commission_rate', 'joining_date', 'salary_status']);
        });
    }
};
