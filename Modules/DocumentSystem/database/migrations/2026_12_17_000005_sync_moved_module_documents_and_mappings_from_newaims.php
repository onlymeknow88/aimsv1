<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            !Schema::hasTable('document_system_modules') ||
            !Schema::hasTable('document_system_categories') ||
            !Schema::hasTable('document_system_mappings') ||
            !Schema::hasTable('document_system_documents')
        ) {
            return;
        }

        $now = now();

        // 1. Module 11 (Traffic Management Plan) -> category 11.1 + mappings 11.1.1 & 11.1.2
        $mod11 = DB::table('document_system_modules')->where('index', '11')->first();
        $cat11 = $mod11 ? DB::table('document_system_categories')->where('module_id', $mod11->id)->where('index', '11.1')->first() : null;
        if ($mod11 && $cat11) {
            $mapCom = DB::table('document_system_mappings')->where('category_id', $cat11->id)->where('index', '11.1.1')->first();
            $mapTmp = DB::table('document_system_mappings')->where('category_id', $cat11->id)->where('index', '11.1.2')->first();

            DB::table('document_system_documents')
                ->where('module_id', $mod11->id)
                ->whereNull('category_id')
                ->update(['category_id' => $cat11->id, 'updated_at' => $now]);

            // Restore mapping_id from newaims if accessible on the same DB server
            $hasNewaims = false;
            try {
                $hasNewaims = DB::getDriverName() !== 'sqlite'
                    && count(DB::select("SHOW TABLES FROM `newaims` LIKE 'document_system_documents'")) > 0;
            } catch (\Throwable $e) {
                $hasNewaims = false;
            }

            if ($hasNewaims && $mapCom && $mapTmp) {
                $comDocIds = DB::table('newaims.document_system_documents')
                    ->where('mapping_id', '4d2cc557-252e-44e5-9432-a0c08e905b8d')
                    ->pluck('id');
                if ($comDocIds->isNotEmpty()) {
                    DB::table('document_system_documents')
                        ->whereIn('id', $comDocIds)
                        ->where('module_id', $mod11->id)
                        ->update(['mapping_id' => $mapCom->id, 'updated_at' => $now]);
                }

                $tmpDocIds = DB::table('newaims.document_system_documents')
                    ->where('mapping_id', '4787fcd1-0fc1-446e-80cd-3828dbc150e5')
                    ->pluck('id');
                if ($tmpDocIds->isNotEmpty()) {
                    DB::table('document_system_documents')
                        ->whereIn('id', $tmpDocIds)
                        ->where('module_id', $mod11->id)
                        ->update(['mapping_id' => $mapTmp->id, 'updated_at' => $now]);
                }
            }
        }

        // 2. Module 12 (MEMO & Surat Edaran) & Module 13 (MoU)
        foreach ([['12', '12.1', '12.1.1'], ['13', '13.1', '13.1.1']] as [$modIdx, $catIdx, $mapIdx]) {
            $mod = DB::table('document_system_modules')->where('index', $modIdx)->first();
            $cat = $mod ? DB::table('document_system_categories')->where('module_id', $mod->id)->where('index', $catIdx)->first() : null;
            $map = $cat ? DB::table('document_system_mappings')->where('category_id', $cat->id)->where('index', $mapIdx)->first() : null;
            if ($mod && $cat) {
                $payload = ['category_id' => $cat->id, 'updated_at' => $now];
                if ($map) {
                    $payload['mapping_id'] = $map->id;
                }
                DB::table('document_system_documents')
                    ->where('module_id', $mod->id)
                    ->whereNull('category_id')
                    ->update($payload);
            }
        }
    }

    public function down(): void
    {
        // Non-destructive rollback.
    }
};
