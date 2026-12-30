<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('document_system_modules') || !Schema::hasTable('document_system_categories')) {
            return;
        }

        $now = now();
        $newModules = [
            ['index' => '11', 'name' => 'Traffic Management Plan', 'old_cat_indices' => ['6.10', '8.1']],
            ['index' => '12', 'name' => 'MEMO & Surat Edaran', 'old_cat_indices' => ['6.11', '8.2']],
            ['index' => '13', 'name' => 'MoU', 'old_cat_indices' => ['6.12', '8.3']],
        ];

        foreach ($newModules as $spec) {
            $existingMod = DB::table('document_system_modules')->where('index', $spec['index'])->first();
            if ($existingMod) {
                $modId = $existingMod->id;
                DB::table('document_system_modules')
                    ->where('id', $modId)
                    ->update([
                        'name' => $spec['name'],
                        'has_document_number' => false,
                        'is_active' => true,
                        'updated_at' => $now,
                    ]);
            } else {
                $modId = (string) Str::uuid();
                DB::table('document_system_modules')->insert([
                    'id' => $modId,
                    'index' => $spec['index'],
                    'name' => $spec['name'],
                    'has_document_number' => false,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $oldCatIds = DB::table('document_system_categories')
                ->whereIn('index', $spec['old_cat_indices'])
                ->pluck('id');

            if ($oldCatIds->isNotEmpty()) {
                if (Schema::hasTable('document_system_documents')) {
                    DB::table('document_system_documents')
                        ->whereIn('category_id', $oldCatIds)
                        ->update([
                            'module_id' => $modId,
                            'updated_at' => $now,
                        ]);
                }

                DB::table('document_system_categories')
                    ->whereIn('id', $oldCatIds)
                    ->update([
                        'is_active' => false,
                        'updated_at' => $now,
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Non-destructive rollback.
    }
};
