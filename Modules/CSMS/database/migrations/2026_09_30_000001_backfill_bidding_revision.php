<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * FIX-002 (UAT CSMS 105, 106, 119): approval KTT Renewal gagal dengan
     * "Unknown column 'revision' in 'field list'".
     *
     * Dua lapis perbaikan:
     * 1. Pastikan kolom biddings.revision ada (lingkung HasColumn bila migrasi
     *    parity belum dijalankan di environment penguji).
     * 2. Backfill nilai NULL menjadi '0' supaya operasi (revision + 1) tidak
     *    menghasilkan NULL dan nilai revisi tidak terlewat.
     */
    public function up(): void
    {
        Schema::table('biddings', function (Blueprint $table) {
            if (!Schema::hasColumn('biddings', 'revision')) {
                $table->string('revision')->nullable()->after('requested');
            }
        });

        DB::table('biddings')
            ->whereNull('revision')
            ->orWhere('revision', '')
            ->update(['revision' => '0']);
    }

    public function down(): void
    {
        // Kolom revision sengaja tidak di-drop: dipakai alur Renewal approve.
    }
};
