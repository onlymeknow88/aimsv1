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
        if (Schema::hasTable('app_settings')) {
            DB::table('app_settings')->updateOrInsert(
                ['id' => 'blob_api_delete_url'],
                [
                    'name'       => 'Blob Storage API URL Delete',
                    'val'        => 'https://aims-blobs.example.com/api/Attachment/DeleteBlobs',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('app_settings')) {
            DB::table('app_settings')->where('id', 'blob_api_delete_url')->delete();
        }
    }
};
