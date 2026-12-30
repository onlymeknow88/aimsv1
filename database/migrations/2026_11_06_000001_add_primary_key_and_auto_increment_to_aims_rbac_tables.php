<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Pastikan aims_roles memiliki PRIMARY KEY dan AUTO_INCREMENT pada id
        $hasPkRoles = count(DB::select("SHOW KEYS FROM `aims_roles` WHERE Key_name = 'PRIMARY'")) > 0;
        if (!$hasPkRoles) {
            DB::statement('ALTER TABLE `aims_roles` MODIFY `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY');
        }

        // Pastikan aims_permissions memiliki PRIMARY KEY dan AUTO_INCREMENT pada id
        $hasPkPerms = count(DB::select("SHOW KEYS FROM `aims_permissions` WHERE Key_name = 'PRIMARY'")) > 0;
        if (!$hasPkPerms) {
            DB::statement('ALTER TABLE `aims_permissions` MODIFY `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY');
        }

        // Pastikan aims_menus memiliki PRIMARY KEY dan AUTO_INCREMENT pada id
        $hasPkMenus = count(DB::select("SHOW KEYS FROM `aims_menus` WHERE Key_name = 'PRIMARY'")) > 0;
        if (!$hasPkMenus) {
            DB::statement('ALTER TABLE `aims_menus` MODIFY `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY');
        }

        // Pastikan aims_modules memiliki PRIMARY KEY dan AUTO_INCREMENT pada id
        $hasPkModules = count(DB::select("SHOW KEYS FROM `aims_modules` WHERE Key_name = 'PRIMARY'")) > 0;
        if (!$hasPkModules) {
            DB::statement('ALTER TABLE `aims_modules` MODIFY `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-destructive: biarkan tetap memiliki primary key
    }
};
