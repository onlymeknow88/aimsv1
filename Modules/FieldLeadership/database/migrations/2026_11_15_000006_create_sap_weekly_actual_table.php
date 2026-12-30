<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel realisasi mingguan SAP (sap_weekly_actual).
 *
 * Digunakan untuk mencatat realisasi aktivitas keselamatan per minggu (Week 1 s.d. 53),
 * seperti realisasi manual OSPEK (Observasi Pengendalian Kritis).
 *
 * Data mingguan ini otomatis diagregasikan ke `sap_monthly_actual` untuk konsistensi
 * Matriks SAP bulanan dan laporan ekspor.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sap_weekly_actual')) {
            return;
        }

        Schema::create('sap_weekly_actual', function (Blueprint $table) {
            $table->collation = $this->resolveCollation();

            $table->uuid('id')->primary();
            $table->uuid('employee_id')->index();
            $table->uuid('user_id')->nullable()->index();
            $table->string('module_slug', 50)->default('ospek')->index();
            $table->integer('year')->index();
            $table->unsignedTinyInteger('week_number')->index(); // 1 s.d. 53
            $table->unsignedInteger('value')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['employee_id', 'year', 'week_number', 'module_slug'],
                'sap_weekly_emp_year_week_mod_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sap_weekly_actual');
    }

    /**
     * Collation tabel `employees`, agar JOIN lintas tabel tidak error 1267.
     */
    private function resolveCollation(): string
    {
        $fallback = config('database.connections.mysql.collation', 'utf8mb4_unicode_ci');

        try {
            if (!Schema::hasTable('employees')) {
                return $fallback;
            }

            $row = DB::selectOne(
                'SELECT TABLE_COLLATION AS c FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                ['employees']
            );

            return $row->c ?? $fallback;
        } catch (\Throwable $e) {
            return $fallback;
        }
    }
};
