<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('document_system_categories')) {
            return;
        }

        $now = now();
        $movedIndices = ['6.10', '6.11', '6.12', '8.1', '8.2', '8.3'];
        $catIds = DB::table('document_system_categories')
            ->whereIn('index', $movedIndices)
            ->pluck('id');

        if ($catIds->isEmpty()) {
            return;
        }

        if (Schema::hasTable('document_system_documents')) {
            DB::table('document_system_documents')
                ->whereIn('category_id', $catIds)
                ->update([
                    'category_id' => null,
                    'mapping_id' => null,
                    'updated_at' => $now,
                ]);
        }

        DB::table('document_system_categories')
            ->whereIn('id', $catIds)
            ->delete();
    }

    public function down(): void
    {
        // Non-destructive rollback.
    }
};
