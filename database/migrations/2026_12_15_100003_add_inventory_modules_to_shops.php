<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Enable the new inventory master-data modules (brands, suppliers)
     * for every existing shop and business type default.
     */
    public function up(): void
    {
        $newModules = ['brands', 'suppliers'];

        DB::table('shops')->orderBy('id')->chunk(100, function ($shops) use ($newModules) {
            foreach ($shops as $shop) {
                $modules = json_decode($shop->enabled_modules ?? '[]', true);
                if (!is_array($modules)) {
                    $modules = [];
                }
                // Shops with an empty enabled_modules list inherit their
                // business-type defaults, which already include the new
                // modules — writing a partial list here would hide every
                // other module for that shop.
                if (count($modules) === 0) {
                    continue;
                }
                $changed = false;
                foreach ($newModules as $mod) {
                    if (!in_array($mod, $modules, true)) {
                        $modules[] = $mod;
                        $changed = true;
                    }
                }
                if ($changed) {
                    DB::table('shops')->where('id', $shop->id)->update([
                        'enabled_modules' => json_encode(array_values($modules)),
                    ]);
                }
            }
        });

        if (DB::getSchemaBuilder()->hasTable('business_types')) {
            DB::table('business_types')->orderBy('id')->chunk(100, function ($types) use ($newModules) {
                foreach ($types as $type) {
                    $modules = json_decode($type->default_modules ?? '[]', true);
                    if (!is_array($modules)) {
                        continue;
                    }
                    $changed = false;
                    foreach ($newModules as $mod) {
                        if (!in_array($mod, $modules, true)) {
                            $modules[] = $mod;
                            $changed = true;
                        }
                    }
                    if ($changed) {
                        DB::table('business_types')->where('id', $type->id)->update([
                            'default_modules' => json_encode(array_values($modules)),
                        ]);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        $remove = ['brands', 'suppliers'];

        DB::table('shops')->orderBy('id')->chunk(100, function ($shops) use ($remove) {
            foreach ($shops as $shop) {
                $modules = json_decode($shop->enabled_modules ?? '[]', true);
                if (!is_array($modules)) {
                    continue;
                }
                $filtered = array_values(array_diff($modules, $remove));
                if (count($filtered) !== count($modules)) {
                    DB::table('shops')->where('id', $shop->id)->update([
                        'enabled_modules' => json_encode($filtered),
                    ]);
                }
            }
        });

        if (DB::getSchemaBuilder()->hasTable('business_types')) {
            DB::table('business_types')->orderBy('id')->chunk(100, function ($types) use ($remove) {
                foreach ($types as $type) {
                    $modules = json_decode($type->default_modules ?? '[]', true);
                    if (!is_array($modules)) {
                        continue;
                    }
                    $filtered = array_values(array_diff($modules, $remove));
                    if (count($filtered) !== count($modules)) {
                        DB::table('business_types')->where('id', $type->id)->update([
                            'default_modules' => json_encode($filtered),
                        ]);
                    }
                }
            });
        }
    }
};
