<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Track total value returned against an invoice so balance_due can be
     * reduced without touching historical payment rows.
     */
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'returned_amount')) {
                $table->decimal('returned_amount', 15, 2)->default(0)->after('balance_due');
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (Schema::hasColumn('invoices', 'returned_amount')) {
                $table->dropColumn('returned_amount');
            }
        });
    }
};
