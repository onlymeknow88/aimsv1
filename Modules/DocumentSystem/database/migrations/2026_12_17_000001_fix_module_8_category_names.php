<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('document_system_modules') || !Schema::hasTable('document_system_categories')) {
            return;
        }

        $mod8 = DB::table('document_system_modules')->where('index', '8')->first();
        if (!$mod8) {
            return;
        }

        $now = now();
        $targets = [
            '8.1' => 'Traffic Management Plan',
            '8.2' => 'MEMO & Surat Edaran',
            '8.3' => 'MoU',
        ];

        foreach ($targets as $index => $name) {
            DB::table('document_system_categories')
                ->where('module_id', $mod8->id)
                ->where('index', $index)
                ->update([
                    'name' => $name,
                    'pj_source' => 'default',
                    'is_active' => true,
                    'updated_at' => $now,
                ]);
        }
    }

    public function down(): void
    {
        // Non-destructive rollback.
    }
};
