<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (
            !Schema::hasTable('document_system_modules') ||
            !Schema::hasTable('document_system_categories') ||
            !Schema::hasTable('document_system_mappings')
        ) {
            return;
        }

        $now = now();
        $specs = [
            [
                'module_index' => '11',
                'cat_index' => '11.1',
                'cat_name' => 'Traffic Management Plan',
                'mappings' => [
                    ['index' => '11.1.1', 'name' => 'Change Of Management'],
                    ['index' => '11.1.2', 'name' => 'Traffic Management Plan'],
                ],
            ],
        ];

        foreach ($specs as $spec) {
            $mod = DB::table('document_system_modules')->where('index', $spec['module_index'])->first();
            if (!$mod) {
                continue;
            }

            $cat = DB::table('document_system_categories')
                ->where('module_id', $mod->id)
                ->where('index', $spec['cat_index'])
                ->first();

            if (!$cat) {
                $catId = (string) Str::uuid();
                DB::table('document_system_categories')->insert([
                    'id' => $catId,
                    'module_id' => $mod->id,
                    'index' => $spec['cat_index'],
                    'name' => $spec['cat_name'],
                    'pj_source' => 'default',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $catId = $cat->id;
                DB::table('document_system_categories')
                    ->where('id', $catId)
                    ->update([
                        'name' => $spec['cat_name'],
                        'pj_source' => 'default',
                        'is_active' => true,
                        'updated_at' => $now,
                    ]);
            }

            foreach ($spec['mappings'] as $mapSpec) {
                $exists = DB::table('document_system_mappings')
                    ->where('category_id', $catId)
                    ->where('index', $mapSpec['index'])
                    ->exists();

                if (!$exists) {
                    DB::table('document_system_mappings')->insert([
                        'id' => (string) Str::uuid(),
                        'category_id' => $catId,
                        'index' => $mapSpec['index'],
                        'name' => $mapSpec['name'],
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Non-destructive rollback.
    }
};
