<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Enable the Purchases module for shops/business types that already
     * have an explicit module list. Shops with empty enabled_modules
     * inherit business-type defaults (updated in Shop::defaultModulesForType).
     */
    public function up(): void
    {
        $newModules = ['purchases'];

        DB::table('shops')->orderBy('id')->chunk(100, function ($shops) use ($newModules) {
            foreach ($shops as $shop) {
                $modules = json_decode($shop->enabled_modules ?? '[]', true);
                if (!is_array($modules) || count($modules) === 0) {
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
        $remove = ['purchases'];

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
