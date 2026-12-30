<?php

namespace Modules\FieldLeadership\App\Services;

use App\Models\Company;
use App\Models\Department;
use App\Models\Section;
use App\Models\AreaLocation;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\FieldLeadership\App\Support\FieldLeadershipStatus;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipApiController;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class FieldLeadershipImportService
{
    /**
     * Import Field Leadership observations from an uploaded Excel file.
     *
     * @param UploadedFile|string $file
     * @param User|null           $user
     * @return array
     */
    public function import(UploadedFile|string $file, ?User $user = null): array
    {
        $filePath = is_string($file) ? $file : $file->getRealPath();

        try {
            $spreadsheet = IOFactory::load($filePath);
        } catch (\Throwable $e) {
            return [
                'success'    => false,
                'message'    => 'Gagal membaca berkas Excel: ' . $e->getMessage(),
                'total_rows' => 0,
                'created'    => 0,
                'failed'     => 0,
                'errors'     => [['row' => 0, 'error' => 'Format berkas tidak didukung atau berkas rusak.']],
            ];
        }

        $sheet = $spreadsheet->getSheetByName('Template_Field_Leadership') ?: $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();

        if ($highestRow < 2) {
            return [
                'success'    => false,
                'message'    => 'Berkas Excel tidak memiliki baris data.',
                'total_rows' => 0,
                'created'    => 0,
                'failed'     => 0,
                'errors'     => [],
            ];
        }

        // Cari baris header
        $headerRow = 1;
        $highestCol = $sheet->getHighestColumn();
        $highestColIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestCol);

        $colMap = [];
        for ($checkRow = 1; $checkRow <= min(5, $highestRow); $checkRow++) {
            for ($colIdx = 1; $colIdx <= $highestColIndex; $colIdx++) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
                $val = strtolower(trim((string) $sheet->getCell("{$colLetter}{$checkRow}")->getValue()));

                if (str_contains($val, 'tanggal') || str_contains($val, 'date')) {
                    $headerRow = $checkRow;
                    break 2;
                }
            }
        }

        for ($colIdx = 1; $colIdx <= $highestColIndex; $colIdx++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
            $val = strtolower(trim((string) $sheet->getCell("{$colLetter}{$headerRow}")->getValue()));

            if (str_contains($val, 'tanggal') || str_contains($val, 'date')) {
                $colMap['date'] = $colLetter;
            } elseif (str_contains($val, 'jenis fl') || str_contains($val, 'tipe') || str_contains($val, 'type')) {
                $colMap['type'] = $colLetter;
            } elseif (str_contains($val, 'perusahaan') || str_contains($val, 'company')) {
                $colMap['company'] = $colLetter;
            } elseif (str_contains($val, 'departemen') || str_contains($val, 'department')) {
                $colMap['department'] = $colLetter;
            } elseif (str_contains($val, 'section') || str_contains($val, 'seksi')) {
                $colMap['section'] = $colLetter;
            } elseif (str_contains($val, 'area lokasi') || str_contains($val, 'area location')) {
                $colMap['location'] = $colLetter;
            } elseif (str_contains($val, 'detail lokasi') || str_contains($val, 'detail location')) {
                $colMap['detail_location'] = $colLetter;
            } elseif (str_contains($val, 'pja') || str_contains($val, 'penanggung jawab area')) {
                $colMap['pja'] = $colLetter;
            } elseif (str_contains($val, 'tugas') || str_contains($val, 'sop') || str_contains($val, 'job')) {
                $colMap['job'] = $colLetter;
            } elseif (str_contains($val, 'waktu kunjungan') || str_contains($val, 'visit_time') || str_contains($val, 'menit')) {
                $colMap['visit_time'] = $colLetter;
            } elseif (str_contains($val, 'jumlah personil') || str_contains($val, 'personil_on_review')) {
                $colMap['personil_on_review'] = $colLetter;
            } elseif (str_contains($val, 'nama personil') || str_contains($val, 'personil_on_review_name')) {
                $colMap['personil_on_review_name'] = $colLetter;
            } elseif (str_contains($val, 'nik anggota') || str_contains($val, 'anggota tim') || str_contains($val, 'member')) {
                $colMap['members'] = $colLetter;
            } elseif (str_contains($val, 'kondisi positif') || str_contains($val, 'positive')) {
                $colMap['positive'] = $colLetter;
            } elseif (str_contains($val, 'temuan risiko') || str_contains($val, 'risk_condition') || str_contains($val, 'kta/tta')) {
                $colMap['risk_condition'] = $colLetter;
            } elseif (str_contains($val, 'kategori risiko') || str_contains($val, 'category')) {
                $colMap['risk_category'] = $colLetter;
            } elseif (str_contains($val, 'jenis kta/tta') || str_contains($val, 'type kta')) {
                $colMap['risk_type'] = $colLetter;
            } elseif (str_contains($val, 'tingkat keparahan') || str_contains($val, 'potensi') || str_contains($val, 'potency')) {
                $colMap['risk_potency'] = $colLetter;
            } elseif (str_contains($val, 'tindakan perbaikan') || str_contains($val, 'repair_action')) {
                $colMap['repair_action'] = $colLetter;
            } elseif (str_contains($val, 'target selesai') || str_contains($val, 'due_date')) {
                $colMap['due_date'] = $colLetter;
            }
        }

        // Master lookup caches (Case-insensitive)
        $companies = DB::table('companies')->whereNull('deleted_at')->select('id', 'company_name')->get()
            ->keyBy(fn($item) => strtolower(trim($item->company_name)));

        $departments = DB::table('departments')->whereNull('deleted_at')->select('id', 'name')->get()
            ->keyBy(fn($item) => strtolower(trim($item->name)));

        $sections = DB::table('sections')->whereNull('deleted_at')->select('id', 'name', 'department_id')->get()
            ->keyBy(fn($item) => strtolower(trim($item->name)));

        $locations = DB::table('area_locations')->whereNull('deleted_at')->select('id', 'name')->get()
            ->keyBy(fn($item) => strtolower(trim($item->name)));

        $pjas = DB::table('area_managers as am')
            ->leftJoin('users as u', 'am.user_id', '=', 'u.id')
            ->leftJoin('employees as e', 'u.id', '=', 'e.user_id')
            ->select('am.id as am_id', 'u.name as user_name', 'e.number as employee_number')
            ->get();

        $categories = DB::table('field_leadership_categories')->select('id', 'name')->get()
            ->keyBy(fn($item) => strtolower(trim($item->name)));

        $ktaTta = DB::table('field_leadership_kta_and_ttas')->select('id', 'name', 'code')->get()
            ->keyBy(fn($item) => strtolower(trim($item->name)));

        $potencies = DB::table('field_leadership_potency_and_consequnces')->select('id', 'name', 'code')->get()
            ->keyBy(fn($item) => strtolower(trim($item->name)));

        $employeesByNumber = DB::table('employees')->select('id', 'name', 'number', 'company_id')->get()
            ->keyBy(fn($item) => strtolower(trim($item->number)));

        $createdCount = 0;
        $failedCount = 0;
        $errors = [];
        $totalProcessed = 0;

        $creatorId = $user?->id;
        if (!$creatorId) {
            $creatorId = (string) Str::uuid();
        }

        DB::beginTransaction();
        try {
            for ($rowIdx = $headerRow + 1; $rowIdx <= $highestRow; $rowIdx++) {
                $dateCell     = $sheet->getCell(($colMap['date'] ?? 'A') . $rowIdx);
                $typeVal     = trim((string) $sheet->getCell(($colMap['type'] ?? 'B') . $rowIdx)->getValue());
                $compVal     = trim((string) $sheet->getCell(($colMap['company'] ?? 'C') . $rowIdx)->getValue());
                $deptVal     = trim((string) $sheet->getCell(($colMap['department'] ?? 'D') . $rowIdx)->getValue());
                $secVal      = trim((string) $sheet->getCell(($colMap['section'] ?? 'E') . $rowIdx)->getValue());
                $locVal      = trim((string) $sheet->getCell(($colMap['location'] ?? 'F') . $rowIdx)->getValue());
                $detailLoc   = trim((string) $sheet->getCell(($colMap['detail_location'] ?? 'G') . $rowIdx)->getValue());
                $pjaVal      = trim((string) $sheet->getCell(($colMap['pja'] ?? 'H') . $rowIdx)->getValue());
                $jobVal      = trim((string) $sheet->getCell(($colMap['job'] ?? 'I') . $rowIdx)->getValue());
                $visitVal    = trim((string) $sheet->getCell(($colMap['visit_time'] ?? 'J') . $rowIdx)->getValue());
                $personilVal = trim((string) $sheet->getCell(($colMap['personil_on_review'] ?? 'K') . $rowIdx)->getValue());
                $personilName= trim((string) $sheet->getCell(($colMap['personil_on_review_name'] ?? 'L') . $rowIdx)->getValue());
                $membersVal  = trim((string) $sheet->getCell(($colMap['members'] ?? 'M') . $rowIdx)->getValue());
                $positiveVal = trim((string) $sheet->getCell(($colMap['positive'] ?? 'N') . $rowIdx)->getValue());
                $riskVal     = trim((string) $sheet->getCell(($colMap['risk_condition'] ?? 'O') . $rowIdx)->getValue());
                $riskCatVal  = trim((string) $sheet->getCell(($colMap['risk_category'] ?? 'P') . $rowIdx)->getValue());
                $riskTypeVal = trim((string) $sheet->getCell(($colMap['risk_type'] ?? 'Q') . $rowIdx)->getValue());
                $riskPotVal  = trim((string) $sheet->getCell(($colMap['risk_potency'] ?? 'R') . $rowIdx)->getValue());
                $repairVal   = trim((string) $sheet->getCell(($colMap['repair_action'] ?? 'S') . $rowIdx)->getValue());
                $dueCell     = $sheet->getCell(($colMap['due_date'] ?? 'T') . $rowIdx);

                // Lewati jika seluruh baris kosong
                if (empty($typeVal) && empty($compVal) && empty($jobVal) && empty($dateCell->getValue())) {
                    continue;
                }

                $totalProcessed++;
                $rowErrors = [];

                // 1. Parsing Tanggal
                $parsedDate = $this->parseExcelDate($dateCell);
                if (!$parsedDate) {
                    $rowErrors[] = 'Kolom Tanggal wajib diisi dengan format YYYY-MM-DD valid.';
                }

                // 2. Normalisasi Tipe FL
                $type = 'Planned Task Observation';
                $tLower = strtolower($typeVal);
                if (str_contains($tLower, 'take time') || str_contains($tLower, 'ttt')) {
                    $type = 'Take Time Talk';
                } elseif (str_contains($tLower, 'hazard') || str_contains($tLower, 'hr')) {
                    $type = 'Hazard Report';
                } elseif (str_contains($tLower, 'planned') || str_contains($tLower, 'pto')) {
                    $type = 'Planned Task Observation';
                } elseif (!empty($typeVal)) {
                    $rowErrors[] = "Jenis FL '{$typeVal}' tidak valid. Pilihan: Planned Task Observation, Take Time Talk, Hazard Report.";
                }

                // 3. Resolusi Perusahaan
                $companyId = null;
                $detailCompany = $compVal;
                if (!empty($compVal)) {
                    $compKey = strtolower($compVal);
                    if (isset($companies[$compKey])) {
                        $companyId = $companies[$compKey]->id;
                        $detailCompany = $companies[$compKey]->company_name;
                    } else {
                        // Cari substring
                        foreach ($companies as $k => $cObj) {
                            if (str_contains($k, $compKey) || str_contains($compKey, $k)) {
                                $companyId = $cObj->id;
                                $detailCompany = $cObj->company_name;
                                break;
                            }
                        }
                    }
                }
                if (!$companyId && !empty($compVal)) {
                    // Fallback to first company in DB if not found
                    $companyId = $companies->first()?->id;
                }
                if (!$companyId) {
                    $rowErrors[] = 'Perusahaan wajib diisi dan harus terdaftar di sistem.';
                }

                // 4. Resolusi Departemen
                $deptId = null;
                if (!empty($deptVal)) {
                    $deptKey = strtolower($deptVal);
                    if (isset($departments[$deptKey])) {
                        $deptId = $departments[$deptKey]->id;
                    } else {
                        foreach ($departments as $k => $dObj) {
                            if (str_contains($k, $deptKey) || str_contains($deptKey, $k)) {
                                $deptId = $dObj->id;
                                break;
                            }
                        }
                    }
                }
                if (!$deptId) {
                    $rowErrors[] = "Departemen '{$deptVal}' tidak ditemukan di database.";
                }

                // 5. Resolusi Section
                $sectionId = null;
                if (!empty($secVal)) {
                    $secKey = strtolower($secVal);
                    if (isset($sections[$secKey])) {
                        $sectionId = $sections[$secKey]->id;
                    } else {
                        foreach ($sections as $k => $sObj) {
                            if (str_contains($k, $secKey) || str_contains($secKey, $k)) {
                                $sectionId = $sObj->id;
                                break;
                            }
                        }
                    }
                }
                if (!$sectionId) {
                    $rowErrors[] = "Section '{$secVal}' tidak ditemukan di database.";
                }

                // 6. Resolusi Lokasi
                $locId = null;
                if (!empty($locVal)) {
                    $locKey = strtolower($locVal);
                    if (isset($locations[$locKey])) {
                        $locId = $locations[$locKey]->id;
                    } else {
                        foreach ($locations as $k => $lObj) {
                            if (str_contains($k, $locKey) || str_contains($locKey, $k)) {
                                $locId = $lObj->id;
                                break;
                            }
                        }
                    }
                }
                if (!$locId) {
                    $rowErrors[] = "Area Lokasi '{$locVal}' tidak ditemukan di database.";
                }

                // 7. Resolusi PJA
                $pjaId = null;
                if (!empty($pjaVal)) {
                    $pjaKey = strtolower($pjaVal);
                    foreach ($pjas as $pObj) {
                        $uName = strtolower((string) $pObj->user_name);
                        $eNum  = strtolower((string) $pObj->employee_number);
                        if (str_contains($pjaKey, $uName) || ($eNum && str_contains($pjaKey, $eNum))) {
                            $pjaId = $pObj->am_id;
                            break;
                        }
                    }
                }
                if (!$pjaId) {
                    // Fallback ke PJA pertama jika ada
                    $pjaId = $pjas->first()?->am_id;
                }
                if (!$pjaId) {
                    $rowErrors[] = "Penanggung Jawab Area (PJA) '{$pjaVal}' tidak valid atau belum terdaftar di Area Managers.";
                }

                // 8. Tugas / SOP
                if (empty($jobVal)) {
                    $rowErrors[] = 'Tugas / SOP / WI yang diamati wajib diisi.';
                }

                if (!empty($rowErrors)) {
                    $failedCount++;
                    $errors[] = [
                        'row'   => $rowIdx,
                        'error' => implode(' | ', $rowErrors),
                    ];
                    continue;
                }

                // Waktu kunjungan & Personil
                $visitTime = max(1, (int) $visitVal ?: 15);
                $personilCount = max(0, (int) $personilVal ?: 1);
                $personilNames = $personilName ?: 'Personil Lapangan';
                $detailLocation = $detailLoc ?: 'Area Operasional Lapangan';

                $flId = (string) Str::uuid();
                $flNumber = FieldLeadershipApiController::generateFlNumber($parsedDate);

                // Insert Header Field Leadership
                DB::table('field_leaderships')->insert([
                    'id'                      => $flId,
                    'fl_number'               => $flNumber,
                    'date'                    => $parsedDate,
                    'company_id'              => $companyId,
                    'detail_company'          => $detailCompany,
                    'department_id'           => $deptId,
                    'section_id'              => $sectionId,
                    'area_location_id'        => $locId,
                    'detail_location'         => $detailLocation,
                    'pja_id'                  => $pjaId,
                    'is_area_suitable'        => true,
                    'type'                    => $type,
                    'personil_on_review'      => $personilCount,
                    'personil_on_review_name' => $personilNames,
                    'job'                     => $jobVal,
                    'visit_time'              => $visitTime,
                    'status'                  => FieldLeadershipStatus::OPEN,
                    'created_by'              => $creatorId,
                    'published'               => 'Publish',
                    'submitted_at'            => now(),
                    'created_at'              => now(),
                    'updated_at'              => now(),
                ]);

                // Insert Anggota Tim
                if (!empty($membersVal)) {
                    $niks = array_map('trim', explode(',', str_replace(';', ',', $membersVal)));
                    foreach ($niks as $nik) {
                        $nKey = strtolower($nik);
                        if (isset($employeesByNumber[$nKey])) {
                            DB::table('field_leadership_members')->insert([
                                'id'          => (string) Str::uuid(),
                                'fl_id'       => $flId,
                                'type'        => 'Internal',
                                'employee_id' => $employeesByNumber[$nKey]->id,
                                'created_at'  => now(),
                                'updated_at'  => now(),
                            ]);
                        }
                    }
                } else {
                    // Fallback anggota tim: user sendiri jika terhubung dengan employee
                    $empId = DB::table('employees')->where('user_id', $creatorId)->value('id');
                    if ($empId) {
                        DB::table('field_leadership_members')->insert([
                            'id'          => (string) Str::uuid(),
                            'fl_id'       => $flId,
                            'type'        => 'Internal',
                            'employee_id' => $empId,
                            'created_at'  => now(),
                            'updated_at'  => now(),
                        ]);
                    }
                }

                // Insert Kondisi Positif
                $positiveDesc = $positiveVal ?: 'Pekerjaan dilaksanakan sesuai dengan petunjuk keselamatan kerja standar.';
                DB::table('field_leadership_positives')->insert([
                    'id'          => (string) Str::uuid(),
                    'fl_id'       => $flId,
                    'description' => $positiveDesc,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);

                // Insert Temuan Risiko jika ada
                if (!empty($riskVal)) {
                    $rCatId = null;
                    if (!empty($riskCatVal)) {
                        $cKey = strtolower($riskCatVal);
                        $rCatId = $categories[$cKey]->id ?? null;
                    }
                    if (!$rCatId) {
                        $rCatId = $categories->first()?->id;
                    }

                    $rTypeId = null;
                    if (!empty($riskTypeVal)) {
                        $tKey = strtolower($riskTypeVal);
                        $rTypeId = $ktaTta[$tKey]->id ?? null;
                    }
                    if (!$rTypeId) {
                        $rTypeId = $ktaTta->first()?->id;
                    }

                    $rPotId = null;
                    if (!empty($riskPotVal)) {
                        $pKey = strtolower($riskPotVal);
                        $rPotId = $potencies[$pKey]->id ?? null;
                    }
                    if (!$rPotId) {
                        $rPotId = $potencies->first()?->id;
                    }

                    $dueDate = $this->parseExcelDate($dueCell) ?: Carbon::parse($parsedDate)->addDays(3)->toDateString();

                    DB::table('field_leadership_risks')->insert([
                        'id'             => (string) Str::uuid(),
                        'fl_id'          => $flId,
                        'risk_condition' => $riskVal,
                        'category_id'    => $rCatId,
                        'type_id'        => $rTypeId,
                        'potency_id'     => $rPotId,
                        'repair_action'  => $repairVal ?: 'Tindakan perbaikan segera di lapangan',
                        'due_date'       => $dueDate,
                        'status'         => 'Open',
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);
                }

                $createdCount++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Field Leadership Import Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return [
                'success'    => false,
                'message'    => 'Terjadi kesalahan sistem saat menyimpan data impor: ' . $e->getMessage(),
                'total_rows' => $totalProcessed,
                'created'    => 0,
                'failed'     => $totalProcessed,
                'errors'     => [['row' => 0, 'error' => $e->getMessage()]],
            ];
        }

        return [
            'success'    => $createdCount > 0,
            'message'    => $createdCount > 0
                ? "Berhasil mengimpor {$createdCount} dari {$totalProcessed} observasi Field Leadership." . ($failedCount > 0 ? " ({$failedCount} baris dilewati/gagal)." : "")
                : 'Tidak ada data observasi yang berhasil diimpor.',
            'total_rows' => $totalProcessed,
            'created'    => $createdCount,
            'failed'     => $failedCount,
            'errors'     => $errors,
        ];
    }

    /**
     * Parse date from Excel cell (handles serial number, text, or Carbon).
     */
    private function parseExcelDate($cell): ?string
    {
        if (!$cell) {
            return null;
        }

        $val = $cell->getValue();
        if ($val === null || $val === '') {
            return null;
        }

        if (ExcelDate::isDateTime($cell)) {
            try {
                return ExcelDate::excelToDateTimeObject($val)->format('Y-m-d');
            } catch (\Throwable $e) {}
        }

        $str = trim((string) $val);
        if (empty($str) || strtolower($str) === 'null') {
            return null;
        }

        try {
            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
