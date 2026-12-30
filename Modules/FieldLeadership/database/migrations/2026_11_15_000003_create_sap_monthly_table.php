<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1.2 — Tabel kehadiran SAP per karyawan per tahun.
 *
 * Berisi jumlah hari hadir efektif tiap bulan (0–31), bukan persentase.
 * Rumus target membagi sendiri dengan jumlah hari dalam bulan tersebut,
 * sehingga data tetap benar walau nanti ada bulan dengan 28 atau 31 hari.
 *
 * Berbeda dari `newaims.sap_monthly` yang memakai decimal(11,2) untuk tiap
 * bulan: di sini dipakai unsignedTinyInteger karena nilainya selalu bilangan
 * bulat hari dan tidak akan melebihi 31.
 *
 * Tabel ini TIDAK diisi otomatis. Di aimsv3 tidak ada tabel absensi/HR,
 * jadi kehadiran adalah input manual admin lewat halaman Kehadiran SAP.
 *
 * COLLATION
 * ---------
 * Wajib mengikuti collation `employees` (utf8mb4_0900_ai_ci dari SQL dump),
 * bukan default Laravel (utf8mb4_unicode_ci). Tanpa ini, JOIN
 * `sap_monthly.employee_id = employees.id` gagal dengan error 1267
 * "Illegal mix of collations".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sap_monthly')) {
            return;
        }

        Schema::create('sap_monthly', function (Blueprint $table) {
            $table->collation = $this->resolveCollation();

            $table->uuid('id')->primary();

            $table->uuid('employee_id')->index();
            $table->uuid('user_id')->nullable()->index();
            $table->integer('year')->index();
            $table->string('module_slug')->default('field-leadership')->index();

            // Jumlah hari hadir per bulan.
            $table->unsignedTinyInteger('january')->default(0);
            $table->unsignedTinyInteger('february')->default(0);
            $table->unsignedTinyInteger('march')->default(0);
            $table->unsignedTinyInteger('april')->default(0);
            $table->unsignedTinyInteger('may')->default(0);
            $table->unsignedTinyInteger('june')->default(0);
            $table->unsignedTinyInteger('july')->default(0);
            $table->unsignedTinyInteger('august')->default(0);
            $table->unsignedTinyInteger('september')->default(0);
            $table->unsignedTinyInteger('october')->default(0);
            $table->unsignedTinyInteger('november')->default(0);
            $table->unsignedTinyInteger('december')->default(0);

            $table->unsignedSmallInteger('total')->default(0);

            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['employee_id', 'year', 'module_slug'],
                'sap_monthly_emp_year_module_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sap_monthly');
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
