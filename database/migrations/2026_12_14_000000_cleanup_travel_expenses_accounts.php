<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop removed module tables (order respects foreign keys)
        Schema::dropIfExists('travel_bookings');
        Schema::dropIfExists('travel_trips');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('daily_profits');
        Schema::dropIfExists('salary_payments');

        // Remove the Umrah/Travel business category
        DB::table('business_types')->where('slug', 'travel_umrah')->delete();

        // Strip travel_tourism from business type default modules
        if (Schema::hasTable('business_types')) {
            DB::table('business_types')->whereNotNull('default_modules')->get()->each(function ($row) {
                $modules = json_decode($row->default_modules, true);
                if (is_array($modules)) {
                    $modules = array_values(array_diff($modules, ['travel_tourism']));
                    DB::table('business_types')->where('id', $row->id)->update([
                        'default_modules' => json_encode($modules),
                    ]);
                }
            });
        }

        // Reassign shops still pointing at the removed business type
        if (Schema::hasTable('shops')) {
            DB::table('shops')->where('business_type', 'travel_umrah')->update(['business_type' => 'printing_advertising']);

            // Strip travel_tourism from per-shop enabled modules
            DB::table('shops')->whereNotNull('enabled_modules')->get()->each(function ($row) {
                $modules = json_decode($row->enabled_modules, true);
                if (is_array($modules)) {
                    $modules = array_values(array_diff($modules, ['travel_tourism']));
                    DB::table('shops')->where('id', $row->id)->update([
                        'enabled_modules' => json_encode($modules),
                    ]);
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data cleanup migration: removed travel/expense/account records are not restored.
    }
};
