<?php

namespace Modules\FieldLeadership\App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\FieldLeadership\App\Services\SapTargetCalculator;

/**
 * Migrasi data SAP dari database `newaims` (skema lama) ke skema aimsv3.
 *
 * Yang dipindahkan:
 *   1. sap_setup          → sap_setup            (bobot target per program per tahun)
 *   2. sap_monthly        → sap_monthly          (kehadiran per karyawan per bulan)
 *   3. sap_monthly_employee.grade_code → sap_employee_grades
 *
 * Yang TIDAK dipindahkan:
 *   - sap_monthly_actual : sudah ada di aimsv3 dan dihitung otomatis oleh
 *                          SapSyncService dari field_leaderships + jsa_documents.
 *                          Menimpanya dengan data lama justru akan mengembalikan
 *                          angka yang menggelembung.
 *   - sap_monthly_target : data aimsv3 adalah sumber kebenaran terbaru.
 *
 * Semua penulisan memakai updateOrInsert sehingga aman dijalankan berulang.
 */
class SapImportFromNewaimsCommand extends Command
{
    protected $signature = 'sap:import-from-newaims
                            {--source-db=aims : Nama database sumber}
                            {--year= : Tahun tertentu (kosong = semua tahun)}
                            {--dry-run : Tampilkan rencana tanpa menulis apa pun}
                            {--skip-attendance : Lewati migrasi kehadiran}
                            {--skip-grades : Lewati migrasi pemetaan grade}';

    protected $description = 'Migrasi setup, kehadiran, dan pemetaan grade SAP dari database newaims ke aimsv3';

    private const MODULE_SLUG = 'field-leadership';

    /**
     * Padanan kode grade skema lama → kode baru.
     *
     * `newaims` menyimpan singkatan `pjo` / `pja` / `maker` pada
     * `sap_monthly_employee.grade_code`. Skema baru memakai nama yang sama
     * dengan kolom bobotnya agar tidak perlu menghafal singkatan.
     */
    private const LEGACY_GRADE_MAP = [
        'pjo'   => 'dept_head',
        'pja'   => 'foreman_supervisor',
        'maker' => 'employee',
    ];

    public function handle(): int
    {
        $sourceDb = (string) $this->option('source-db');
        $year = $this->option('year') ? (int) $this->option('year') : null;
        $dryRun = (bool) $this->option('dry-run');

        if (!$this->sourceDatabaseExists($sourceDb)) {
            $this->error("Database sumber '{$sourceDb}' tidak ditemukan.");

            return self::FAILURE;
        }

        $this->info($dryRun
            ? "MODE DRY-RUN — tidak ada data yang ditulis."
            : "Menulis ke database tujuan…");
        $this->line("Sumber: {$sourceDb}" . ($year ? " · tahun {$year}" : ' · semua tahun'));
        $this->newLine();

        $stats = [
            'setup_inserted'    => 0,
            'setup_updated'     => 0,
            'attendance_saved'  => 0,
            'grades_saved'      => 0,
            'skipped'           => 0,
        ];

        $this->importSetup($sourceDb, $year, $dryRun, $stats);

        if (!$this->option('skip-attendance')) {
            $this->importAttendance($sourceDb, $year, $dryRun, $stats);
        }

        if (!$this->option('skip-grades')) {
            $this->importGrades($sourceDb, $year, $dryRun, $stats);
        }

        $this->newLine();
        $this->table(
            ['Langkah', 'Jumlah'],
            [
                ['Setup ditambahkan',       $stats['setup_inserted']],
                ['Setup diperbarui',        $stats['setup_updated']],
                ['Kehadiran disimpan',      $stats['attendance_saved']],
                ['Pemetaan grade disimpan', $stats['grades_saved']],
                ['Dilewati',                $stats['skipped']],
            ]
        );

        if ($dryRun) {
            $this->warn('Dry-run selesai. Jalankan tanpa --dry-run untuk benar-benar menulis.');
        }

        return self::SUCCESS;
    }

    /**
     * Salin program + bobot target.
     *
     * `sap_setup_category` di skema lama menyimpan tahun di kolom `name` (int),
     * sehingga tahun harus di-resolve lewat join. Di aimsv3 tahun sudah menjadi
     * kolom sendiri, jadi tabel kategori tidak perlu dibawa.
     */
    private function importSetup(string $sourceDb, ?int $year, bool $dryRun, array &$stats): void
    {
        $this->line('<fg=cyan>1. Setup bobot target</>');

        if (!$this->tableExists($sourceDb, 'sap_setup')) {
            $this->line('   tabel sumber tidak ada — dilewati');
            $stats['skipped']++;

            return;
        }

        $hasCategory = $this->tableExists($sourceDb, 'sap_setup_category');

        $query = DB::table("{$sourceDb}.sap_setup as s")
            ->whereNull('s.deleted_at')
            ->select('s.*');

        if ($hasCategory) {
            $query->leftJoin("{$sourceDb}.sap_setup_category as c", 'c.id', '=', 's.category_id')
                ->addSelect('c.name as category_year');
        }

        $rows = $query->get();

        if ($rows->isEmpty()) {
            $this->line('   tidak ada data setup di sumber');
            $stats['skipped']++;

            return;
        }

        foreach ($rows as $row) {
            $rowYear = (int) ($row->year ?? $row->category_year ?? 0);

            if ($rowYear <= 0) {
                $stats['skipped']++;
                continue;
            }

            if ($year !== null && $rowYear !== $year) {
                continue;
            }

            $slug = $row->slug ?: Str::slug($row->safety_accountability_progam ?? 'program');

            $payload = [
                'safety_accountability_program' => $row->safety_accountability_progam ?? $slug,
                'dept_head_target'              => (float) ($row->dept_head ?? 0),
                'foreman_supervisor_target'     => (float) ($row->foreman_supervisor_sechead ?? 0),
                'employee_target'               => (float) ($row->employee ?? 0),
                // Skema lama menyimpan boolean sebagai string 'true'/'false'.
                'is_active'                     => $this->toBool($row->available ?? 'true'),
                'updated_at'                    => now(),
            ];

            if ($dryRun) {
                $this->line("   [dry] {$rowYear} / {$slug} → pjo={$payload['dept_head_target']} pja={$payload['foreman_supervisor_target']} maker={$payload['employee_target']}");
                $stats['setup_inserted']++;
                continue;
            }

            $existing = DB::table('sap_setup')
                ->where('year', $rowYear)
                ->where('slug', $slug)
                ->where('module_slug', self::MODULE_SLUG)
                ->first();

            if ($existing) {
                DB::table('sap_setup')->where('id', $existing->id)->update($payload);
                $stats['setup_updated']++;
            } else {
                DB::table('sap_setup')->insert(array_merge($payload, [
                    'id'          => (string) Str::uuid(),
                    'year'        => $rowYear,
                    'slug'        => $slug,
                    'module_slug' => self::MODULE_SLUG,
                    'created_by'  => null,
                    'created_at'  => now(),
                ]));
                $stats['setup_inserted']++;
            }
        }

        $this->line("   selesai: +{$stats['setup_inserted']} baru, {$stats['setup_updated']} diperbarui");
    }

    /**
     * Salin kehadiran per karyawan per bulan.
     *
     * Skema lama memakai decimal(11,2); aimsv3 memakai unsignedTinyInteger
     * (jumlah hari). Nilai di-clamp 0–31 agar tidak gagal saat insert.
     */
    private function importAttendance(string $sourceDb, ?int $year, bool $dryRun, array &$stats): void
    {
        $this->line('<fg=cyan>2. Kehadiran per karyawan</>');

        if (!$this->tableExists($sourceDb, 'sap_monthly')) {
            $this->line('   tabel sumber tidak ada — dilewati');
            $stats['skipped']++;

            return;
        }

        $query = DB::table("{$sourceDb}.sap_monthly")->whereNull('deleted_at');

        if ($year !== null) {
            $query->where('year', $year);
        }

        $rows = $query->get();

        if ($rows->isEmpty()) {
            $this->line('   tidak ada data kehadiran di sumber');
            $stats['skipped']++;

            return;
        }

        // Hanya karyawan yang ada di aimsv3 — mencegah baris yatim.
        $validIds = DB::table('employees')->pluck('id')->flip();

        foreach ($rows as $row) {
            if (!$validIds->has($row->employee_id)) {
                $stats['skipped']++;
                continue;
            }

            $months = [];
            $total = 0;

            foreach (SapTargetCalculator::MONTHS as $m) {
                $value = (int) round((float) ($row->{$m} ?? 0));
                $value = max(0, min(31, $value));
                $months[$m] = $value;
                $total += $value;
            }

            if ($dryRun) {
                $this->line("   [dry] {$row->employee_id} tahun {$row->year} total {$total} hari");
                $stats['attendance_saved']++;
                continue;
            }

            $payload = array_merge($months, [
                'total'      => $total,
                'updated_by' => null,
                'updated_at' => now(),
            ]);

            $existing = DB::table('sap_monthly')
                ->where('employee_id', $row->employee_id)
                ->where('year', $row->year)
                ->where('module_slug', self::MODULE_SLUG)
                ->first();

            if ($existing) {
                DB::table('sap_monthly')->where('id', $existing->id)->update($payload);
            } else {
                DB::table('sap_monthly')->insert(array_merge($payload, [
                    'id'          => (string) Str::uuid(),
                    'employee_id' => $row->employee_id,
                    'user_id'     => DB::table('employees')->where('id', $row->employee_id)->value('user_id'),
                    'year'        => $row->year,
                    'module_slug' => self::MODULE_SLUG,
                    'created_by'  => null,
                    'created_at'  => now(),
                ]));
            }

            $stats['attendance_saved']++;
        }

        $this->line("   selesai: {$stats['attendance_saved']} baris kehadiran");
    }

    /**
     * Salin pemetaan grade_code dari `sap_monthly_employee`.
     *
     * Tabel lama tidak punya kolom tahun, jadi tahun diambil dari opsi --year
     * atau tahun berjalan. Ini disengaja: pemetaan grade dianggap berlaku untuk
     * periode yang sedang dimigrasikan.
     */
    private function importGrades(string $sourceDb, ?int $year, bool $dryRun, array &$stats): void
    {
        $this->line('<fg=cyan>3. Pemetaan grade karyawan</>');

        if (!$this->tableExists($sourceDb, 'sap_monthly_employee')) {
            $this->line('   tabel sumber tidak ada — dilewati');
            $stats['skipped']++;

            return;
        }

        $targetYear = $year ?? (int) date('Y');

        $rows = DB::table("{$sourceDb}.sap_monthly_employee")
            ->whereNull('deleted_at')
            ->whereNotNull('grade_code')
            ->where('grade_code', '!=', '')
            ->select('id_number', 'grade', 'grade_code')
            ->get();

        if ($rows->isEmpty()) {
            $this->line('   tidak ada data grade_code di sumber');
            $stats['skipped']++;

            return;
        }

        // Cocokkan lewat id_number/NIK, karena id karyawan antar database berbeda.
        $employees = DB::table('employees')
            ->select('id', 'id_number', 'number', 'grade')
            ->get();

        $byIdNumber = $employees->keyBy(fn ($e) => trim((string) $e->id_number));
        $byNumber = $employees->keyBy(fn ($e) => trim((string) $e->number));

        $unmatched = 0;

        foreach ($rows as $row) {
            $key = trim((string) $row->id_number);
            $employee = $byIdNumber->get($key) ?: $byNumber->get($key);

            if (!$employee) {
                $unmatched++;
                $stats['skipped']++;
                continue;
            }

            $gradeCode = strtolower(trim((string) $row->grade_code));

            // Skema lama memakai singkatan pjo/pja/maker. Terjemahkan ke kode
            // baru; nilai yang sudah memakai kode baru dilewatkan apa adanya.
            $gradeCode = self::LEGACY_GRADE_MAP[$gradeCode] ?? $gradeCode;

            if (!in_array($gradeCode, SapTargetCalculator::GRADE_CODES, true)) {
                $stats['skipped']++;
                continue;
            }

            if ($dryRun) {
                $this->line("   [dry] {$employee->id} ({$key}) → {$gradeCode}");
                $stats['grades_saved']++;
                continue;
            }

            DB::table('sap_employee_grades')->updateOrInsert(
                [
                    'employee_id' => $employee->id,
                    'year'        => $targetYear,
                    'module_slug' => self::MODULE_SLUG,
                ],
                [
                    'id'          => (string) Str::uuid(),
                    'grade_code'  => $gradeCode,
                    'grade_label' => $row->grade ?? $employee->grade,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]
            );

            $stats['grades_saved']++;
        }

        $this->line("   selesai: {$stats['grades_saved']} pemetaan" . ($unmatched ? ", {$unmatched} tidak cocok NIK" : ''));
    }

    private function sourceDatabaseExists(string $db): bool
    {
        $rows = DB::select('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$db]);

        return !empty($rows);
    }

    private function tableExists(string $db, string $table): bool
    {
        $rows = DB::select(
            'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [$db, $table]
        );

        return !empty($rows);
    }

    private function toBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower((string) $value), ['true', '1', 'yes', 'y'], true);
    }
}
