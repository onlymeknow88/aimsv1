<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('app_settings')) {
            DB::table('app_settings')->updateOrInsert(
                ['id' => 'sync_empdb_last_sync'],
                [
                    'name'       => 'Sync Employee DB Last Sync',
                    'val'        => '2024-09-30T00:00:00',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            // Pastikan sender dan public_key memiliki default jika kosong
            $sender = DB::table('app_settings')->where('id', 'sync_empdb_sender')->value('val');
            if (!$sender) {
                DB::table('app_settings')->updateOrInsert(
                    ['id' => 'sync_empdb_sender'],
                    [
                        'name'       => 'Sync Employe DB Sender',
                        'val'        => 'HRC',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            $key = DB::table('app_settings')->where('id', 'sync_empdb_public_key')->value('val');
            if (!$key) {
                DB::table('app_settings')->updateOrInsert(
                    ['id' => 'sync_empdb_public_key'],
                    [
                        'name'       => 'Sync Employe DB Key',
                        'val'        => 'f9b82a12-d7a6-41d5-a9ed-af27bb3cb643',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('app_settings')) {
            DB::table('app_settings')->where('id', 'sync_empdb_last_sync')->delete();
        }
    }
};
