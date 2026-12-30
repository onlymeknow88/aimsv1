<?php

namespace Modules\FieldLeadership\App\Imports;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class FieldLeadershipSapAttendanceImportService
{
    private const MODULE_SLUG = 'field-leadership';

    /**
     * Import data roster harian dari Excel dan update database sap_daily_rosters & sap_monthly.
     */
    public function import(UploadedFile|string $file, int $year, int $month, ?string $userId = null): array
    {
        $filePath = is_string($file) ? $file : $file->getRealPath();

        try {
            $spreadsheet = IOFactory::load($filePath);
        } catch (\Throwable $e) {
            return [
                'success'       => false,
                'message'       => 'Gagal membaca berkas Excel: ' . $e->getMessage(),
                'total_rows'    => 0,
                'success_count' => 0,
                'failed_count'  => 0,
                'errors'        => ['Format berkas tidak didukung atau berkas rusak.'],
            ];
        }

        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();
        $highestCol = $sheet->getHighestColumn();
        $highestColIndex = Coordinate::columnIndexFromString($highestCol);

        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;

        // 1. Deteksi baris header tanggal (angka 1 s/d daysInMonth)
        $dayHeaderRow = null;
        $dayColMap = []; // day_number (1..31) => column_index
        $nikCol = 1;
        $nameCol = 2;

        for ($r = 1; $r <= min(6, $highestRow); $r++) {
            for ($c = 1; $c <= $highestColIndex; $c++) {
                $colLetter = Coordinate::stringFromColumnIndex($c);
                $val = trim((string) $sheet->getCell("{$colLetter}{$r}")->getValue());

                if (in_array(strtolower($val), ['nik', 'nrp', 'no. id', 'id number'])) {
                    $nikCol = $c;
                }
                if (in_array(strtolower($val), ['nama', 'nama karyawan', 'name', 'personil'])) {
                    $nameCol = $c;
                }

                // Cek jika nilai sel mengandung nomor tanggal (misal "Sen\n1", "1", "Tgl 1")
                if (preg_match('/(?:^|\D)(\d{1,2})$/', $val, $matches)) {
                    $d = (int) $matches[1];
                    if ($d >= 1 && $d <= $daysInMonth) {
                        $dayColMap[$d] = $c;
                        $dayHeaderRow = $r;
                    }
                }
            }
            if (count($dayColMap) >= 20) {
                // Ditemukan baris header tanggal
                break;
            }
        }

        if (empty($dayColMap)) {
            // Fallback: Kolom 5 (E) adalah tanggal 1, Kolom 6 (F) adalah tanggal 2, dst.
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dayColMap[$d] = 4 + $d;
            }
            $dayHeaderRow = 3;
        }

        $dataStartRow = ($dayHeaderRow ?? 3) + 1;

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

        $successCount = 0;
        $failedCount = 0;
        $errors = [];
        $totalProcessed = 0;

        DB::beginTransaction();
        try {
            for ($r = $dataStartRow; $r <= $highestRow; $r++) {
                $nikVal = trim((string) $sheet->getCell(Coordinate::stringFromColumnIndex($nikCol) . $r)->getValue());
                $nameVal = trim((string) $sheet->getCell(Coordinate::stringFromColumnIndex($nameCol) . $r)->getValue());

                if (empty($nikVal) && empty($nameVal)) {
                    continue; // Skip baris kosong
                }

                $totalProcessed++;

                // Cocokkan karyawan berdasarkan NIK terlebih dahulu, lalu nama
                $emp = $empByNumber[$nikVal] ?? null;
                if (!$emp && !empty($nameVal)) {
                    $emp = $empByName[strtolower($nameVal)] ?? null;
                }

                if (!$emp) {
                    $failedCount++;
                    $errors[] = "Baris {$r}: Personil '{$nameVal}' (NIK: '{$nikVal}') tidak ditemukan di master employee.";
                    continue;
                }

                // Periksa apakah baris ini memiliki data roster yang diisi
                $hasAnyRosterData = false;
                $rawDays = [];
                for ($d = 1; $d <= $daysInMonth; $d++) {
                    $colIdx = $dayColMap[$d] ?? (4 + $d);
                    $rawVal = trim((string) $sheet->getCell(Coordinate::stringFromColumnIndex($colIdx) . $r)->getValue());
                    $rawDays[$d] = $rawVal;
                    if ($rawVal !== '' && $rawVal !== '-') {
                        $hasAnyRosterData = true;
                    }
                }

                // Jika seluruh sel tanggal kosong, lewati karyawan ini agar roster di database tidak tertimpa
                if (!$hasAnyRosterData) {
                    continue;
                }

                // Ambil nilai per tanggal
                $attendanceDays = [];
                $heCount = 0;
                $fbCount = 0;
                $offCount = 0;
                $sickCount = 0;
                $tripCount = 0;

                for ($d = 1; $d <= $daysInMonth; $d++) {
                    $cellVal = strtoupper($rawDays[$d]);

                    // Normalisasi status
                    $st = '-';
                    if (in_array($cellVal, ['1', 'FB', 'OFF', 'S', 'DL', '-'])) {
                        $st = $cellVal;
                    } elseif ($cellVal === '' || $cellVal === null) {
                        $st = '-';
                    } elseif (str_contains($cellVal, 'FB') || str_contains($cellVal, 'FIELD')) {
                        $st = 'FB';
                    } elseif (str_contains($cellVal, 'OFF') || str_contains($cellVal, 'LIBUR')) {
                        $st = 'OFF';
                    } elseif (str_contains($cellVal, 'SAKIT') || $cellVal === 'S') {
                        $st = 'S';
                    } elseif (str_contains($cellVal, 'DINAS') || $cellVal === 'DL') {
                        $st = 'DL';
                    } elseif ($cellVal === '1' || str_contains($cellVal, 'HADIR') || str_contains($cellVal, 'HE')) {
                        $st = '1';
                    }

                    $attendanceDays[(string) $d] = $st;

                    if ($st === '1') $heCount++;
                    elseif ($st === 'FB') $fbCount++;
                    elseif ($st === 'OFF') $offCount++;
                    elseif ($st === 'S') $sickCount++;
                    elseif ($st === 'DL') $tripCount++;
                }

                $standardHk = 22;
                $multiplier = round($heCount / $standardHk, 2);

                // Update / Upsert tabel sap_daily_rosters
                $existingRoster = DB::table('sap_daily_rosters')
                    ->where('employee_id', $emp->id)
                    ->where('year', $year)
                    ->where('month', $month)
                    ->where('module_slug', self::MODULE_SLUG)
                    ->whereNull('deleted_at')
                    ->first();

                if ($existingRoster) {
                    DB::table('sap_daily_rosters')->where('id', $existingRoster->id)->update([
                        'attendance_days'     => json_encode($attendanceDays),
                        'he_count'            => $heCount,
                        'fb_count'            => $fbCount,
                        'off_count'           => $offCount,
                        'sick_count'          => $sickCount,
                        'business_trip_count' => $tripCount,
                        'multiplier'          => $multiplier,
                        'updated_by'          => $userId,
                        'updated_at'          => now(),
                    ]);
                } else {
                    DB::table('sap_daily_rosters')->insert([
                        'id'                  => (string) Str::uuid(),
                        'employee_id'         => $emp->id,
                        'user_id'             => $emp->user_id,
                        'year'                => $year,
                        'month'               => $month,
                        'module_slug'         => self::MODULE_SLUG,
                        'roster_pattern'      => 'custom',
                        'standard_hk'         => $standardHk,
                        'attendance_days'     => json_encode($attendanceDays),
                        'he_count'            => $heCount,
                        'fb_count'            => $fbCount,
                        'off_count'           => $offCount,
                        'sick_count'          => $sickCount,
                        'business_trip_count' => $tripCount,
                        'multiplier'          => $multiplier,
                        'created_by'          => $userId,
                        'created_at'          => now(),
                        'updated_at'          => now(),
                    ]);
                }

                // Sinkronkan ke tabel sap_monthly (kolom bulan januari..desember)
                $monthKey = strtolower(Carbon::create($year, $month, 1)->format('F'));
                $existingMonthly = DB::table('sap_monthly')
                    ->where('employee_id', $emp->id)
                    ->where('year', $year)
                    ->where('module_slug', self::MODULE_SLUG)
                    ->first();

                if ($existingMonthly) {
                    DB::table('sap_monthly')->where('id', $existingMonthly->id)->update([
                        $monthKey    => $heCount,
                        'updated_at' => now(),
                    ]);
                } else {
                    $monthlyData = [
                        'id'          => (string) Str::uuid(),
                        'employee_id' => $emp->id,
                        'user_id'     => $emp->user_id,
                        'year'        => $year,
                        'module_slug' => self::MODULE_SLUG,
                        $monthKey     => $heCount,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ];
                    DB::table('sap_monthly')->insert($monthlyData);
                }

                $successCount++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Attendance Import Error: ' . $e->getMessage());

            return [
                'success'       => false,
                'message'       => 'Terjadi kesalahan sistem saat menyimpan roster kehadiran: ' . $e->getMessage(),
                'total_rows'    => $totalProcessed,
                'success_count' => 0,
                'failed_count'  => $totalProcessed,
                'errors'        => [$e->getMessage()],
            ];
        }

        return [
            'success'       => $successCount > 0,
            'message'       => $successCount > 0
                ? "Berhasil mengimpor & memperbarui roster kehadiran untuk {$successCount} personil."
                : 'Tidak ada data kehadiran yang berhasil diimpor.',
            'total_rows'    => $totalProcessed,
            'success_count' => $successCount,
            'failed_count'  => $failedCount,
            'errors'        => $errors,
        ];
    }
}
