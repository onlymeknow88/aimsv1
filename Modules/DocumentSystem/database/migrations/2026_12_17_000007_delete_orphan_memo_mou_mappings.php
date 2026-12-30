<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('document_system_mappings')) {
            return;
        }

        $now = now();
        $mapIds = DB::table('document_system_mappings')
            ->whereIn('index', ['12.1.1', '13.1.1'])
            ->pluck('id');

        if ($mapIds->isEmpty()) {
            return;
        }

        if (Schema::hasTable('document_system_documents')) {
            DB::table('document_system_documents')
                ->whereIn('mapping_id', $mapIds)
                ->update([
                    'mapping_id' => null,
                    'updated_at' => $now,
                ]);
        }

        DB::table('document_system_mappings')
            ->whereIn('id', $mapIds)
            ->delete();
    }

    public function down(): void
    {
        // Non-destructive rollback.
    }
};
