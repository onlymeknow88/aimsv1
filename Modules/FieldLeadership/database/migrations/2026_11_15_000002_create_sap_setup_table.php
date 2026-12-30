<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1.1 — Tabel setup bobot target SAP per tahun.
 *
 * Menyimpan daftar program K3 beserta bobot target untuk tiga kategori grade.
 * Satu tahun boleh punya beberapa program, dan bobotnya boleh berbeda antar
 * tahun (mis. tahun depan target dinaikkan).
 *
 * Perbedaan dari `newaims.sap_setup`:
 *   - tahun disimpan sebagai kolom integer `year`, bukan di tabel kategori
 *     terpisah yang menyimpan tahun sebagai string pada kolom `name`;
 *   - `safety_accountability_progam` (typo) diperbaiki menjadi `...program`;
 *   - `available` varchar 'true'/'false' diganti `is_active` boolean;
 *   - `dept_head` / `foreman_supervisor_sechead` / `employee` diganti nama
 *     yang menyatakan bahwa nilainya adalah bobot target, bukan nama orang;
 *   - ditambah unique index (year, slug, module_slug) untuk mencegah duplikat.
 *
 * COLLATION
 * ---------
 * Tabel lama di database ini (`employees`, `departments`, `sap_monthly_target`)
 * berasal dari SQL dump dan memakai `utf8mb4_0900_ai_ci`, sedangkan default
 * Laravel (`config/database.php`) memakai `utf8mb4_unicode_ci`. Bila tabel baru
 * dibiarkan memakai default, setiap JOIN ke `employees` gagal dengan:
 *
 *   SQLSTATE[HY000] 1267 Illegal mix of collations
 *   (utf8mb4_unicode_ci,IMPLICIT) and (utf8mb4_0900_ai_ci,IMPLICIT)
 *
 * Karena itu collation diturunkan dari tabel `employees` yang sudah ada,
 * bukan dari config.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sap_setup')) {
            return;
        }

        Schema::create('sap_setup', function (Blueprint $table) {
            $table->collation = $this->referenceCollation();

            $table->uuid('id')->primary();

            $table->integer('year')->index();
            $table->string('slug')->index();
            $table->string('module_slug')->default('field-leadership')->index();

            $table->string('safety_accountability_program');

            // Bobot target per kategori grade untuk satu periode penilaian.
            $table->decimal('dept_head_target', 8, 2)->default(0);
            $table->decimal('foreman_supervisor_target', 8, 2)->default(0);
            $table->decimal('employee_target', 8, 2)->default(0);

            $table->boolean('is_active')->default(true);

            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['year', 'slug', 'module_slug'], 'sap_setup_year_slug_module_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sap_setup');
    }

    /**
     * Collation yang dipakai tabel inti, agar JOIN tidak kena error 1267.
     */
    private function referenceCollation(): string
    {
        return self::resolveCollation();
    }

    public static function resolveCollation(): string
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
