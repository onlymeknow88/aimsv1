<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('document_system_modules', 'is_active')) {
            // Hanya munculkan module: 1 (Kebijakan), 2 (Perencanaan), 3 (Organisasi dan Personnel), 6 (Documentation), 7 (Tinjauan Manajemen)
            DB::table('document_system_modules')
                ->whereNotIn('index', ['1', '2', '3', '6', '7'])
                ->orWhereNull('index')
                ->update(['is_active' => false]);

            DB::table('document_system_modules')
                ->whereIn('index', ['1', '2', '3', '6', '7'])
                ->update(['is_active' => true]);

            // Module 1 (Kebijakan) tidak menggunakan auto document number
            DB::table('document_system_modules')
                ->where('index', '1')
                ->update(['has_document_number' => false]);
        }

        if (Schema::hasColumn('document_system_categories', 'is_active')) {
            // Hide category 6.6, 6.7, 6.9
            DB::table('document_system_categories')
                ->whereIn('index', ['6.6', '6.7', '6.9'])
                ->update(['is_active' => false]);
        }

        if (Schema::hasColumn('document_system_categories', 'pj_source')) {
            // Category TMP (6.10) mengambil PJ dari karyawan per department
            DB::table('document_system_categories')
                ->where('index', '6.10')
                ->update(['pj_source' => 'department_employees']);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('document_system_modules', 'is_active')) {
            DB::table('document_system_modules')->update(['is_active' => true]);
            DB::table('document_system_modules')
                ->where('index', '1')
                ->update(['has_document_number' => true]);
        }

        if (Schema::hasColumn('document_system_categories', 'is_active')) {
            DB::table('document_system_categories')
                ->whereIn('index', ['6.6', '6.7', '6.9'])
                ->update(['is_active' => true]);
        }

        if (Schema::hasColumn('document_system_categories', 'pj_source')) {
            DB::table('document_system_categories')
                ->where('index', '6.10')
                ->update(['pj_source' => 'default']);
        }
    }
};
