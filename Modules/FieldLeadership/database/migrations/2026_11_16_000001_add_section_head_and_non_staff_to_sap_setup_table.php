<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penambahan kolom target untuk kategori Section Head dan Non Staff pada tabel sap_setup.
 *
 * Struktur kategori menjadi 4 kolom:
 * 1. dept_head_target          (Dept. Head / Div Head)
 * 2. foreman_supervisor_target (Foreman & Supervisor)
 * 3. section_head_target       (Section Head)
 * 4. non_staff_target          (Non Staff)
 *
 * Kolom `employee_target` dipertahankan untuk kompatibilitas data historis.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sap_setup')) {
            return;
        }

        Schema::table('sap_setup', function (Blueprint $table) {
            if (!Schema::hasColumn('sap_setup', 'section_head_target')) {
                $table->decimal('section_head_target', 8, 2)->default(0)->after('foreman_supervisor_target');
            }
            if (!Schema::hasColumn('sap_setup', 'non_staff_target')) {
                $table->decimal('non_staff_target', 8, 2)->default(0)->after('section_head_target');
            }
        });

        // Sinkronisasi data awal: bila non_staff_target bernilai 0 dan employee_target > 0, backfill nilainya
        if (Schema::hasColumn('sap_setup', 'employee_target') && Schema::hasColumn('sap_setup', 'non_staff_target')) {
            DB::table('sap_setup')
                ->where('non_staff_target', 0)
                ->where('employee_target', '>', 0)
                ->update([
                    'non_staff_target' => DB::raw('employee_target')
                ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('sap_setup')) {
            return;
        }

        Schema::table('sap_setup', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('sap_setup', 'non_staff_target')) {
                $cols[] = 'non_staff_target';
            }
            if (Schema::hasColumn('sap_setup', 'section_head_target')) {
                $cols[] = 'section_head_target';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
