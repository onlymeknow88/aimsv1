<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 0.1 — Cegah baris duplikat pada tabel SAP per (employee, year, module).
 *
 * Kondisi awal: kedua tabel hanya punya index biasa (non-unique) pada
 * (employee_id, year, module_slug). Concurrent request dapat menyisipkan
 * baris ganda untuk karyawan & tahun yang sama, sehingga pembacaan matrix
 * memakai keyBy('employee_id') dan salah satu baris hilang diam-diam.
 *
 * Catatan penting: di environment ini kedua tabel dibuat BUKAN oleh migration
 * 2026_11_01_000001 (yang punya guard hasTable), melainkan dari dump SQL.
 * Akibatnya tabel tidak memiliki PRIMARY KEY sama sekali. Migration ini hanya
 * menambahkan unique index pada business key; penambahan PRIMARY KEY dibahas
 * terpisah karena menyentuh banyak tabel lain.
 */
return new class extends Migration
{
    private const TABLES = ['sap_monthly_target', 'sap_monthly_actual'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $this->deduplicate($table);

            if (Schema::hasIndex($table, 'sap_'.$this->suffix($table).'_emp_year_mod_unique')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                $blueprint->unique(
                    ['employee_id', 'year', 'module_slug'],
                    'sap_'.$this->suffix($table).'_emp_year_mod_unique'
                );
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $indexName = 'sap_'.$this->suffix($table).'_emp_year_mod_unique';

            if (!Schema::hasIndex($table, $indexName)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($indexName) {
                $blueprint->dropUnique($indexName);
            });
        }
    }

    /**
     * Simpan hanya satu baris per (employee_id, year, module_slug).
     * Yang dipertahankan adalah baris dengan updated_at terbaru.
     *
     * Baris dengan employee_id NULL tidak disentuh: pada MySQL, NULL dianggap
     * unik sehingga tidak akan memblokir pembuatan unique index.
     */
    private function deduplicate(string $table): void
    {
        $groups = DB::table($table)
            ->select('employee_id', 'year', 'module_slug')
            ->whereNotNull('employee_id')
            ->groupBy('employee_id', 'year', 'module_slug')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if ($groups->isEmpty()) {
            return;
        }

        foreach ($groups as $group) {
            $keepId = DB::table($table)
                ->where('employee_id', $group->employee_id)
                ->where('year', $group->year)
                ->when(
                    $group->module_slug === null,
                    fn ($q) => $q->whereNull('module_slug'),
                    fn ($q) => $q->where('module_slug', $group->module_slug)
                )
                ->orderByDesc('updated_at')
                ->orderByDesc('created_at')
                ->value('id');

            if (!$keepId) {
                continue;
            }

            DB::table($table)
                ->where('employee_id', $group->employee_id)
                ->where('year', $group->year)
                ->when(
                    $group->module_slug === null,
                    fn ($q) => $q->whereNull('module_slug'),
                    fn ($q) => $q->where('module_slug', $group->module_slug)
                )
                ->where('id', '<>', $keepId)
                ->delete();
        }
    }

    /** 'sap_monthly_target' -> 'target' */
    private function suffix(string $table): string
    {
        return str_contains($table, 'target') ? 'target' : 'actual';
    }
};
