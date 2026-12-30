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
                ['id' => 'doc_allsiteuser_bcc_email'],
                [
                    'name'       => 'Email BCC Broadcast All Site User',
                    'val'        => 'demo.user23@example.com;demo.user24@example.com;demo.user25@example.com;demo.user26@example.com',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            DB::table('app_settings')->updateOrInsert(
                ['id' => 'doc_allsiteuser_to_email'],
                [
                    'name'       => 'Email To Broadcast All Site User',
                    'val'        => 'demo.user19@example.com',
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
            DB::table('app_settings')->whereIn('id', [
                'doc_allsiteuser_bcc_email',
                'doc_allsiteuser_to_email',
            ])->delete();
        }
    }
};
