<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1.3 — Pemetaan karyawan ke kategori grade SAP.
 *
 * MENGAPA TABEL TERPISAH
 * ----------------------
 * `employees.grade` di aimsv3 berisi jenjang jabatan (SUPERVISOR, MANAGER,
 * SENIOR ASSISTANT, dst), BUKAN kategori SAP (dept_head/foreman_supervisor/
 * employee). Keduanya tidak dapat dipetakan otomatis:
 *
 *   - SUPERVISOR bisa Dept Head maupun Foreman/Supervisor tergantung struktur
 *     organisasi;
 *   - kolom `employees.peran` (Pengawas / Non Pengawas / Manajemen) juga tidak
 *     cukup: 169 karyawan ber-`peran` NULL padahal punya grade;
 *   - tidak ada kolom `grade_code` di `employees`.
 *
 * Karena itu kategori SAP ditetapkan manual per karyawan per tahun, mengikuti
 * cara kerja `newaims` yang menyimpan `grade` + `grade_code` pada tabel
 * `sap_monthly_employee`.
 *
 * Tabel ini sengaja TIDAK digabung ke `sap_monthly_target`, karena target
 * hanya dibuat untuk karyawan yang sudah diset targetnya, sedangkan kategori
 * grade dibutuhkan untuk SEMUA karyawan yang diukur kehadirannya.
 *
 * COLLATION
 * ---------
 * Wajib mengikuti collation `employees` (utf8mb4_0900_ai_ci dari SQL dump),
 * bukan default Laravel (utf8mb4_unicode_ci), agar
 * `sap_employee_grades.employee_id = employees.id` bisa di-JOIN.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sap_employee_grades')) {
            return;
        }

        Schema::create('sap_employee_grades', function (Blueprint $table) {
            $table->collation = $this->resolveCollation();

            $table->uuid('id')->primary();

            $table->uuid('employee_id')->index();
            $table->integer('year')->index();
            $table->string('module_slug')->default('field-leadership')->index();

            // dept_head          = kepala departemen
            // foreman_supervisor = Foreman / Spv / Section Head
            // employee           = karyawan pelaksana
            $table->string('grade_code', 20);

            // Nilai asli dari employees.grade saat penetapan, untuk jejak audit
            // bila data HR berubah di kemudian hari.
            $table->string('grade_label')->nullable();

            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->timestamps();

            $table->unique(
                ['employee_id', 'year', 'module_slug'],
                'sap_emp_grade_emp_year_module_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sap_employee_grades');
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
