<?php

namespace Modules\Pica\App\Services;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Pica\Entities\PicaAuditor;
use Modules\Pica\Entities\PicaDocument;
use PhpOffice\PhpSpreadsheet\IOFactory;

class PicaImportService
{
    private const SOURCE_PREFIX_MAP = [
        'Audit'                       => 'AUD',
        'Field Leadership'            => 'FLD',
        'Inspeksi'                    => 'INS',
        'Meeting'                     => 'MTG',
        'Monitoring'                  => 'MON',
        'NCR Report'                  => 'NCR',
        'OSPEK'                       => 'OSP',
        'Investigasi Kecelakaan'      => 'INV',
        'Tujuan, Sasaran & Program'   => 'TSP',
        'Monitoring Lingkungan Kerja' => 'MLK',
        'Inspeksi KPLH'               => 'KPL',
        'CSMS'                        => 'CSM',
    ];

    /**
     * Import dokumen PICA dari berkas spreadsheet Excel (.xlsx, .xls, .csv).
     */
    public function import(UploadedFile|string $file, ?string $userId = null): array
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
                'errors'        => ['Format berkas tidak valid atau berkas rusak.'],
            ];
        }

        $sheet = $spreadsheet->getSheet(0);
        $highestRow = $sheet->getHighestRow();

        if ($highestRow < 2) {
            return [
                'success'       => false,
                'message'       => 'Berkas Excel kosong atau tidak memiliki data.',
                'total_rows'    => 0,
                'success_count' => 0,
                'failed_count'  => 0,
                'errors'        => ['Tidak ada baris data untuk diimpor.'],
            ];
        }

        // Cache Master Referensi untuk lookup cepat
        $companies = DB::table('companies')->whereNull('deleted_at')->pluck('id', 'company_name');
        $departments = DB::table('departments')->whereNull('deleted_at')->pluck('id', 'name');
        $sections = DB::table('sections')->whereNull('deleted_at')->pluck('id', 'name');
        $locations = DB::table('area_locations')->whereNull('deleted_at')->pluck('id', 'name');
        
        $pjas = DB::table('area_managers as am')
            ->leftJoin('users as u', 'am.user_id', '=', 'u.id')
            ->whereNull('am.deleted_at')
            ->select('am.id', 'u.name')
            ->get()
            ->pluck('id', 'name');

        $users = DB::table('users')->whereNull('deleted_at')->pluck('id', 'name');

        $totalRows = 0;
        $successCount = 0;
        $failedCount = 0;
        $errors = [];

        DB::beginTransaction();

        try {
            for ($r = 2; $r <= $highestRow; $r++) {
                $source = trim((string) $sheet->getCell("A{$r}")->getValue());
                $type = trim((string) $sheet->getCell("B{$r}")->getValue());
                $dateRaw = $sheet->getCell("C{$r}")->getValue();
                $ccowName = trim((string) $sheet->getCell("D{$r}")->getValue());
                $companyName = trim((string) $sheet->getCell("E{$r}")->getValue());
                $companyDetail = trim((string) $sheet->getCell("F{$r}")->getValue());
                $deptName = trim((string) $sheet->getCell("G{$r}")->getValue());
                $secName = trim((string) $sheet->getCell("H{$r}")->getValue());
                $locName = trim((string) $sheet->getCell("I{$r}")->getValue());
                $locDetail = trim((string) $sheet->getCell("J{$r}")->getValue());
                $pjaName = trim((string) $sheet->getCell("K{$r}")->getValue());
                $pjoName = trim((string) $sheet->getCell("L{$r}")->getValue());
                $auditorInput = trim((string) $sheet->getCell("M{$r}")->getValue());
                $nonCompliance = trim((string) $sheet->getCell("N{$r}")->getValue());
                $rootCause = trim((string) $sheet->getCell("O{$r}")->getValue());
                $correctiveAction = trim((string) $sheet->getCell("P{$r}")->getValue());
                $targetDateRaw = $sheet->getCell("Q{$r}")->getValue();
                $remarks = trim((string) $sheet->getCell("R{$r}")->getValue());

                // Lewati baris kosong
                if (empty($source) && empty($nonCompliance) && empty($correctiveAction)) {
                    continue;
                }

                $totalRows++;
                $rowErrors = [];

                if (empty($source)) {
                    $rowErrors[] = 'Source NCAR wajib diisi.';
                }
                if (empty($nonCompliance)) {
                    $rowErrors[] = 'Uraian ketidaksesuaian (Non Compliance) wajib diisi.';
                }
                if (empty($correctiveAction)) {
                    $rowErrors[] = 'Tindakan perbaikan (Corrective Action) wajib diisi.';
                }

                // Parse Tanggal Temuan
                $date = $this->parseDate($dateRaw);
                if (!$date) {
                    $date = now()->toDateString();
                }

                // Parse Target Settlement Date
                $targetDate = $this->parseDate($targetDateRaw);
                if (!$targetDate) {
                    $targetDate = now()->addDays(7)->toDateString();
                }

                if (!empty($rowErrors)) {
                    $failedCount++;
                    $errors[] = "Baris {$r}: " . implode(', ', $rowErrors);
                    continue;
                }

                // Resolve Foreign Keys
                $ccowId = !empty($ccowName) ? ($companies[$ccowName] ?? null) : null;
                $companyId = !empty($companyName) ? ($companies[$companyName] ?? null) : null;
                $deptId = !empty($deptName) ? ($departments[$deptName] ?? null) : null;
                $secId = !empty($secName) ? ($sections[$secName] ?? null) : null;
                $locId = !empty($locName) ? ($locations[$locName] ?? null) : null;
                $pjaId = !empty($pjaName) ? ($pjas[$pjaName] ?? null) : null;
                $pjoId = !empty($pjoName) ? ($users[$pjoName] ?? null) : null;

                // Generate Identity ID
                $identityId = $this->generateIdentityId($source);

                $doc = PicaDocument::create([
                    'identity_id'               => $identityId,
                    'source'                    => $source,
                    'type'                      => $type ?: $source,
                    'date'                      => $date,
                    'ccow_id'                   => $ccowId,
                    'company_id'                => $companyId,
                    'company_detail'            => $companyDetail ?: null,
                    'department_id'             => $deptId,
                    'section_id'                => $secId,
                    'location_id'               => $locId,
                    'location_detail'           => $locDetail ?: null,
                    'pja_id'                    => $pjaId,
                    'pjo_id'                    => $pjoId,
                    'auditor'                   => $auditorInput ?: null,
                    'non_compliance'            => $nonCompliance,
                    'non_compliance_root_cause' => $rootCause ?: null,
                    'corrective_action'         => $correctiveAction,
                    'target_settlement_date'    => $targetDate,
                    'remarks'                   => $remarks ?: null,
                    'published'                 => 'Publish',
                    'status'                    => 'Open',
                    'created_by'                => $userId ?: auth()->id(),
                ]);

                // Multi Auditor Support
                if (!empty($auditorInput)) {
                    $auditorList = array_map('trim', explode(',', $auditorInput));
                    foreach ($auditorList as $audName) {
                        if (empty($audName)) continue;
                        $matchedUserId = $users[$audName] ?? null;
                        PicaAuditor::create([
                            'pica_id' => $doc->id,
                            'user_id' => $matchedUserId,
                            'name'    => $audName,
                        ]);
                    }
                }

                $successCount++;
            }

            DB::commit();

            return [
                'success'       => true,
                'message'       => "Berhasil mengimpor {$successCount} dari {$totalRows} data PICA.",
                'total_rows'    => $totalRows,
                'success_count' => $successCount,
                'failed_count'  => $failedCount,
                'errors'        => $errors,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('PICA Import Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return [
                'success'       => false,
                'message'       => 'Terjadi kesalahan sistem saat mengimpor data: ' . $e->getMessage(),
                'total_rows'    => $totalRows,
                'success_count' => 0,
                'failed_count'  => $totalRows,
                'errors'        => [$e->getMessage()],
            ];
        }
    }

    private function parseDate(mixed $val): ?string
    {
        if (empty($val)) return null;

        if (is_numeric($val)) {
            // Excel serial timestamp
            try {
                return Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($val))->toDateString();
            } catch (\Throwable) {
                return null;
            }
        }

        try {
            return Carbon::parse((string) $val)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function generateIdentityId(string $source): string
    {
        $code = self::SOURCE_PREFIX_MAP[$source] ?? 'PIC';
        $date = now()->format('mY');
        $count = PicaDocument::where('source', $source)->count();

        do {
            $count++;
            $identityId = $code . $date . '-' . $code . str_pad($count, 6, '0', STR_PAD_LEFT);
        } while (PicaDocument::where('identity_id', $identityId)->exists());

        return $identityId;
    }
}
