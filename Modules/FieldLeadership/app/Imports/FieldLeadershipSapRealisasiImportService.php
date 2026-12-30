<?php

namespace Modules\FieldLeadership\App\Imports;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class FieldLeadershipSapRealisasiImportService
{
    private const MONTHS = [
        'january', 'february', 'march', 'april', 'may', 'june',
        'july', 'august', 'september', 'october', 'november', 'december',
    ];

    /**
     * Import data realisasi mingguan program K3 dari Excel dengan proteksi minggu lampau.
     */
    public function import(UploadedFile|string $file, int $year, string $progKey, ?string $userId = null): array
    {
        $filePath = is_string($file) ? $file : $file->getRealPath();

        try {
            $spreadsheet = IOFactory::load($filePath);
        } catch (\Throwable $e) {
            return [
                'success'        => false,
                'message'        => 'Gagal membaca berkas Excel: ' . $e->getMessage(),
                'total_rows'     => 0,
                'updated_count'  => 0,
                'skipped_locked' => 0,
                'errors'         => ['Format berkas tidak didukung atau berkas rusak.'],
            ];
        }

        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();
        $highestCol = $sheet->getHighestColumn();
        $highestColIndex = Coordinate::columnIndexFromString($highestCol);

        $now = Carbon::now();
        $currentYear = (int) $now->year;
        $currentIsoWeek = \Modules\FieldLeadership\App\Services\SapWeeklyCounter::getWeekNumber($now);

        // 0. Auto-deteksi program dari judul template di Cell A1 jika progKey kosong / 'all'
        $titleA1 = trim((string) $sheet->getCell('A1')->getValue());
        if (!empty($titleA1) && preg_match('/TEMPLATE INPUT REALISASI MINGGUAN\s*[-—–]\s*(.*?)\s*\(TAHUN/i', $titleA1, $mTitle)) {
            $parsedTitle = trim($mTitle[1]);
            $normalizedFromTitle = \Modules\FieldLeadership\App\Services\SapWeeklyCounter::normalizeSlug($parsedTitle);
            if ($normalizedFromTitle && ($progKey === 'all' || empty($progKey))) {
                $progKey = $normalizedFromTitle;
            }
        }

        // 1. Deteksi kolom NIK, Nama, dan kolom-kolom Minggu (W1..W53)
        $nikCol = null;
        $nameCol = null;
        $weekColMap = []; // week_number (1..53) => column_index
        $headerRow = 3;

        for ($r = 1; $r <= min(6, $highestRow); $r++) {
            for ($c = 1; $c <= $highestColIndex; $c++) {
                $colLetter = Coordinate::stringFromColumnIndex($c);
                $val = trim((string) $sheet->getCell("{$colLetter}{$r}")->getValue());
                $valLower = strtolower($val);

                if (in_array($valLower, ['nik', 'nrp', 'no. id', 'id number'])) {
                    $nikCol = $c;
                    $headerRow = $r;
                }
                if (in_array($valLower, ['nama', 'nama karyawan', 'name', 'personil'])) {
                    $nameCol = $c;
                }

                // Cek format minggu: "W1", "W 1", "Week 1", "Minggu 1"
                if (preg_match('/^(?:w|week|minggu)\s*(\d{1,2})$/i', $val, $matches)) {
                    $w = (int) $matches[1];
                    if ($w >= 1 && $w <= 53) {
                        $weekColMap[$w] = $c;
                        $headerRow = $r;
                    }
                }
            }
            if (!empty($weekColMap) && ($nikCol || $nameCol)) {
                break;
            }
        }

        if (!$nikCol && !$nameCol) {
            $nikCol = 1;
            $nameCol = 2;
        }

        if (empty($weekColMap)) {
            // Fallback: cari header W1 s.d. W52 di baris 3
            for ($c = 6; $c <= $highestColIndex; $c++) {
                $colLetter = Coordinate::stringFromColumnIndex($c);
                $val = trim((string) $sheet->getCell("{$colLetter}3")->getValue());
                if (preg_match('/^(?:w|week)\s*(\d{1,2})$/i', $val, $m)) {
                    $w = (int) $m[1];
                    if ($w >= 1 && $w <= 53) {
                        $weekColMap[$w] = $c;
                    }
                }
            }
        }

        if (empty($weekColMap)) {
            return [
                'success'        => false,
                'message'        => 'Tidak ditemukan kolom minggu (W1..W53) pada berkas Excel.',
                'total_rows'     => 0,
                'updated_count'  => 0,
                'skipped_locked' => 0,
                'errors'         => ['Header kolom minggu (W1, W2, dst.) tidak terdeteksi.'],
            ];
        }

        // Cache Master Employees by NIK & Name
        $employees = DB::table('employees')->select('id', 'user_id', 'number', 'id_number', 'name')->get();
        $empByNumber = [];
        $empByName = [];

        foreach ($employees as $e) {
            if ($e->number) {
                $empByNumber[trim((string) $e->number)] = $e;
            }
            if ($e->id_number) {
                $empByNumber[trim((string) $e->id_number)] = $e;
            }
            $empByName[strtolower(trim($e->name))] = $e;
        }

        $dataStartRow = $headerRow + 1;
        $totalProcessed = 0;
        $updatedCount = 0;
        $skippedLocked = 0;
        $errors = [];
        $affectedEmployees = [];

        DB::beginTransaction();
        try {
            for ($r = $dataStartRow; $r <= $highestRow; $r++) {
                $nikVal = $nikCol ? trim((string) $sheet->getCell(Coordinate::stringFromColumnIndex($nikCol) . $r)->getValue()) : '';
                $nameVal = $nameCol ? trim((string) $sheet->getCell(Coordinate::stringFromColumnIndex($nameCol) . $r)->getValue()) : '';

                if (empty($nikVal) && empty($nameVal)) {
                    continue; // Skip baris kosong
                }

                // Cocokkan karyawan
                $emp = $empByNumber[$nikVal] ?? null;
                if (!$emp && !empty($nameVal)) {
                    $emp = $empByName[strtolower($nameVal)] ?? null;
                }

                if (!$emp) {
                    $errors[] = "Baris {$r}: Personil '{$nameVal}' (NIK: '{$nikVal}') tidak ditemukan di master data.";
                    continue;
                }

                $totalProcessed++;
                $hasRowEdits = false;

                foreach ($weekColMap as $weekNum => $cIdx) {
                    $colLetter = Coordinate::stringFromColumnIndex($cIdx);
                    $cellVal = trim((string) $sheet->getCell("{$colLetter}{$r}")->getValue());

                    // Jika sel kosong, lewati agar tidak menimpa data yang ada
                    if ($cellVal === '' || $cellVal === null || $cellVal === '-') {
                        continue;
                    }

                    $numVal = (int) $cellVal;
                    if ($numVal < 0) {
                        $numVal = 0;
                    }

                    // PROTEKSI MINGGU LAMPAU (Past Week Lock):
                    // Jika minggu ini sudah berlalu, DILARANG mengubah nilainya
                    $isPastWeek = ($year < $currentYear) ||
                                  ($year === $currentYear && $weekNum < $currentIsoWeek);

                    if ($isPastWeek) {
                        $skippedLocked++;
                        continue;
                    }

                    // Simpan / update tabel sap_weekly_actual
                    $existing = DB::table('sap_weekly_actual')
                        ->where('employee_id', $emp->id)
                        ->where('year', $year)
                        ->where('week_number', $weekNum)
                        ->where('module_slug', $progKey)
                        ->first();

                    if ($existing) {
                        DB::table('sap_weekly_actual')->where('id', $existing->id)->update([
                            'value'      => $numVal,
                            'deleted_at' => null,
                            'updated_at' => now(),
                        ]);
                    } else {
                        DB::table('sap_weekly_actual')->insert([
                            'id'          => (string) Str::uuid(),
                            'employee_id' => $emp->id,
                            'user_id'     => $emp->user_id,
                            'module_slug' => $progKey,
                            'year'        => $year,
                            'week_number' => $weekNum,
                            'value'       => $numVal,
                            'created_at'  => now(),
                            'updated_at'  => now(),
                        ]);
                    }

                    $hasRowEdits = true;
                }

                if ($hasRowEdits) {
                    $updatedCount++;
                    $affectedEmployees[$emp->id] = true;
                }
            }

            // Sinkronkan seluruh karyawan yang terpengaruh ke sap_monthly_actual
            foreach (array_keys($affectedEmployees) as $empId) {
                $this->syncMonthlyActual($empId, $year, $progKey);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Realisasi Import Error: {$e->getMessage()}");

            return [
                'success'        => false,
                'message'        => 'Terjadi kesalahan sistem saat menyimpan data realisasi: ' . $e->getMessage(),
                'total_rows'     => $totalProcessed,
                'updated_count'  => $updatedCount,
                'skipped_locked' => $skippedLocked,
                'errors'         => array_merge($errors, [$e->getMessage()]),
            ];
        }

        return [
            'success'        => true,
            'message'        => "Import realisasi selesai. Berhasil memperbarui {$updatedCount} personil." .
                                ($skippedLocked > 0 ? " ({$skippedLocked} sel minggu lampau diabaikan karena terkunci)" : ''),
            'total_rows'     => $totalProcessed,
            'updated_count'  => $updatedCount,
            'skipped_locked' => $skippedLocked,
            'errors'         => $errors,
        ];
    }

    /**
     * Sinkronkan akumulasi mingguan ke tabel sap_monthly_actual.
     */
    private function syncMonthlyActual(string $employeeId, int $year, string $progKey): void
    {
        $weeklyRows = DB::table('sap_weekly_actual')
            ->where('employee_id', $employeeId)
            ->where('year', $year)
            ->where('module_slug', $progKey)
            ->whereNull('deleted_at')
            ->get();

        $monthlyTotals = array_fill_keys(self::MONTHS, 0);
        $annualTotal = 0;

        foreach ($weeklyRows as $row) {
            $val = (int) $row->value;
            $m = $this->getMonthForWeek($year, (int) $row->week_number);
            if ($m && isset($monthlyTotals[$m])) {
                $monthlyTotals[$m] += $val;
                $annualTotal += $val;
            }
        }

        $existing = DB::table('sap_monthly_actual')
            ->where('employee_id', $employeeId)
            ->where('year', $year)
            ->where('module_slug', $progKey)
            ->first();

        $payload = array_merge($monthlyTotals, [
            'total'      => $annualTotal,
            'updated_at' => now(),
        ]);

        if ($existing) {
            DB::table('sap_monthly_actual')
                ->where('id', $existing->id)
                ->update($payload);
        } else {
            $employee = DB::table('employees')->where('id', $employeeId)->first();
            DB::table('sap_monthly_actual')->insert(array_merge($payload, [
                'id'          => (string) Str::uuid(),
                'employee_id' => $employeeId,
                'user_id'     => $employee->user_id ?? null,
                'module_slug' => $progKey,
                'year'        => $year,
                'created_at'  => now(),
            ]));
        }
    }

    private function getMonthForWeek(int $year, int $week): ?string
    {
        try {
            $date = Carbon::now()->setISODate($year, $week, 3);
            $mNum = $date->month;
            return self::MONTHS[$mNum - 1] ?? null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
