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

        // Ensure Module 8 (Dokumen Perusahaan) exists
        $mod8 = DB::table('document_system_modules')->where('index', '8')->first();
        if (!$mod8) {
            $mod8Id = (string) Str::uuid();
            DB::table('document_system_modules')->insert([
                'id' => $mod8Id,
                'index' => '8',
                'name' => 'Dokumen Perusahaan',
                'has_document_number' => false,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $mod8Id = $mod8->id;
            DB::table('document_system_modules')
                ->where('id', $mod8Id)
                ->update([
                    'name' => 'Dokumen Perusahaan',
                    'has_document_number' => false,
                    'is_active' => true,
                    'updated_at' => $now,
                ]);
        }

        // Only Modules 1, 2, 3, 6, 7, 8 are active; only Module 6 uses auto document numbering & review
        DB::table('document_system_modules')
            ->whereNotIn('index', ['1', '2', '3', '6', '7', '8'])
            ->orWhereNull('index')
            ->update([
                'is_active' => false,
                'has_document_number' => false,
                'updated_at' => $now,
            ]);

        DB::table('document_system_modules')
            ->whereIn('index', ['1', '2', '3', '7', '8'])
            ->update([
                'is_active' => true,
                'has_document_number' => false,
                'updated_at' => $now,
            ]);

        DB::table('document_system_modules')
            ->where('index', '6')
            ->update([
                'is_active' => true,
                'has_document_number' => true,
                'updated_at' => $now,
            ]);

        // Under Module 6: keep 6.1–6.5 active; deactivate 6.6–6.9
        $mod6 = DB::table('document_system_modules')->where('index', '6')->first();
        if ($mod6) {
            DB::table('document_system_categories')
                ->where('module_id', $mod6->id)
                ->whereIn('index', ['6.1', '6.2', '6.3', '6.4', '6.5'])
                ->update([
                    'is_active' => true,
                    'updated_at' => $now,
                ]);

            DB::table('document_system_categories')
                ->where('module_id', $mod6->id)
                ->whereIn('index', ['6.6', '6.7', '6.8', '6.9'])
                ->update([
                    'is_active' => false,
                    'updated_at' => $now,
                ]);
        }

        // Move 6.10, 6.11, 6.12 -> 8.1, 8.2, 8.3 under Module 8
        $migrations = [
            ['from' => '6.10', 'to' => '8.1', 'name' => 'Traffic Management Plan'],
            ['from' => '6.11', 'to' => '8.2', 'name' => 'MEMO & Surat Edaran'],
            ['from' => '6.12', 'to' => '8.3', 'name' => 'MoU'],
        ];

        foreach ($migrations as $map) {
            $source = DB::table('document_system_categories')->where('index', $map['from'])->first();
            $target = DB::table('document_system_categories')->where('index', $map['to'])->first();

            if ($source && !$target) {
                DB::table('document_system_categories')
                    ->where('id', $source->id)
                    ->update([
                        'module_id' => $mod8Id,
                        'index' => $map['to'],
                        'name' => $map['name'],
                        'pj_source' => 'default',
                        'is_active' => true,
                        'updated_at' => $now,
                    ]);

                if (Schema::hasTable('document_system_documents')) {
                    DB::table('document_system_documents')
                        ->where('category_id', $source->id)
                        ->update(['module_id' => $mod8Id, 'updated_at' => $now]);
                }
            } elseif ($source && $target) {
                if (Schema::hasTable('document_system_mappings')) {
                    DB::table('document_system_mappings')
                        ->where('category_id', $source->id)
                        ->update(['category_id' => $target->id, 'updated_at' => $now]);
                }
                if (Schema::hasTable('document_system_documents')) {
                    DB::table('document_system_documents')
                        ->where('category_id', $source->id)
                        ->update([
                            'module_id' => $mod8Id,
                            'category_id' => $target->id,
                            'updated_at' => $now,
                        ]);
                }
                DB::table('document_system_categories')
                    ->where('id', $target->id)
                    ->update([
                        'name' => $map['name'],
                        'pj_source' => 'default',
                        'is_active' => true,
                        'updated_at' => $now,
                    ]);
                DB::table('document_system_categories')
                    ->where('id', $source->id)
                    ->update(['is_active' => false, 'updated_at' => $now]);
            } elseif (!$source && !$target) {
                DB::table('document_system_categories')->insert([
                    'id' => (string) Str::uuid(),
                    'module_id' => $mod8Id,
                    'index' => $map['to'],
                    'name' => $map['name'],
                    'pj_source' => 'default',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Non-destructive rollback: keep migrated document references intact.
    }
};
