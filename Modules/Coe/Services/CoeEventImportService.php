<?php

namespace Modules\Coe\Services;

use App\Models\Section;
use App\Models\User;
use App\Traits\SendsEmail;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Coe\Entities\Category;
use Modules\Coe\Entities\Event;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class CoeEventImportService
{
    use SendsEmail;

    /**
     * Import COE events from an uploaded Excel file.
     */
    public function import(UploadedFile|string $file, ?User $user = null, bool $sendNotification = false): array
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

        // Pilih sheet 'Template_Agenda_COE' jika ada, fallback ke sheet aktif
        $sheet = $spreadsheet->getSheetByName('Template_Agenda_COE') ?: $spreadsheet->getActiveSheet();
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

        // Cari baris header secara dinamis (antara baris 1 s/d 10)
        $headerRow = null;
        $colMap = [];
        $highestCol = $sheet->getHighestColumn();
        $highestColIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestCol);

        for ($checkRow = 1; $checkRow <= min(10, $highestRow); $checkRow++) {
            for ($colIdx = 1; $colIdx <= $highestColIndex; $colIdx++) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
                $val = strtolower(trim((string) $sheet->getCell("{$colLetter}{$checkRow}")->getValue()));

                if (str_contains($val, 'nama agenda') || str_contains($val, 'agenda') || str_contains($val, 'title')) {
                    $headerRow = $checkRow;
                    break 2;
                }
            }
        }

        if (!$headerRow) {
            $headerRow = 1;
        }

        // Petakan huruf kolom dari baris header
        for ($colIdx = 1; $colIdx <= $highestColIndex; $colIdx++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
            $val = strtolower(trim((string) $sheet->getCell("{$colLetter}{$headerRow}")->getValue()));

            if (str_contains($val, 'nama agenda') || str_contains($val, 'agenda') || str_contains($val, 'title')) {
                $colMap['title'] = $colLetter;
            } elseif (str_contains($val, 'kategori') || str_contains($val, 'category')) {
                $colMap['category'] = $colLetter;
            } elseif (str_contains($val, 'seksi') || str_contains($val, 'section')) {
                $colMap['section'] = $colLetter;
            } elseif (str_contains($val, 'tanggal mulai') || str_contains($val, 'start date') || str_contains($val, 'mulai')) {
                $colMap['start_date'] = $colLetter;
            } elseif (str_contains($val, 'tanggal akhir') || str_contains($val, 'end date') || str_contains($val, 'akhir')) {
                $colMap['end_date'] = $colLetter;
            } elseif (str_contains($val, 'frekuensi') || str_contains($val, 'frequency')) {
                $colMap['frequency'] = $colLetter;
            } elseif (str_contains($val, 'status')) {
                $colMap['status'] = $colLetter;
            } elseif (str_contains($val, 'undangan') || str_contains($val, 'email')) {
                $colMap['emails'] = $colLetter;
            } elseif (str_contains($val, 'deskripsi') || str_contains($val, 'description')) {
                $colMap['description'] = $colLetter;
            }
        }

        // Fallback default jika nama kolom tidak cocok
        $colTitle  = $colMap['title'] ?? 'A';
        $colCat    = $colMap['category'] ?? 'B';
        $colSec    = $colMap['section'] ?? 'C';
        $colStart  = $colMap['start_date'] ?? 'D';
        $colEnd    = $colMap['end_date'] ?? 'E';
        $colFreq   = $colMap['frequency'] ?? 'F';
        $colStatus = $colMap['status'] ?? 'G';
        $colEmails = $colMap['emails'] ?? 'H';
        $colDesc   = $colMap['description'] ?? 'I';

        $dataStartRow = $headerRow + 1;

        if ($highestRow < $dataStartRow) {
            return [
                'success'    => false,
                'message'    => "Berkas Excel tidak memiliki baris data (data dimulai setelah baris {$headerRow}).",
                'total_rows' => 0,
                'created'    => 0,
                'failed'     => 0,
                'errors'     => [],
            ];
        }

        // Preload Categories & Sections in memory for fast lookup
        $categories = Category::all();
        $catsByName = $categories->keyBy(fn($c) => strtolower(trim((string) $c->name)));
        $catsById   = $categories->keyBy('id');

        $sections = Section::all();
        $secsByName = $sections->keyBy(fn($s) => strtolower(trim((string) $s->name)));
        $secsById   = $sections->keyBy('id');

        $totalProcessed = 0;
        $createdCount = 0;
        $failedCount = 0;
        $errors = [];
        $createdEvents = [];

        DB::beginTransaction();
        try {
            for ($r = $dataStartRow; $r <= $highestRow; $r++) {
                $rawTitle     = trim((string) $sheet->getCell("{$colTitle}{$r}")->getValue());
                $rawCat       = trim((string) $sheet->getCell("{$colCat}{$r}")->getValue());
                $rawSec       = trim((string) $sheet->getCell("{$colSec}{$r}")->getValue());
                $startCell    = $sheet->getCell("{$colStart}{$r}");
                $endCell      = $sheet->getCell("{$colEnd}{$r}");
                $rawFreq      = trim((string) $sheet->getCell("{$colFreq}{$r}")->getValue());
                $rawStatus    = trim((string) $sheet->getCell("{$colStatus}{$r}")->getValue());
                $rawEmails    = trim((string) $sheet->getCell("{$colEmails}{$r}")->getValue());
                $rawDesc      = trim((string) $sheet->getCell("{$colDesc}{$r}")->getValue());

                // Skip jika baris benar-benar kosong
                if (empty($rawTitle) && empty($rawCat) && empty($startCell->getValue())) {
                    continue;
                }

                $totalProcessed++;

                // 1. Validasi Title
                if (empty($rawTitle) || strtolower($rawTitle) === 'null') {
                    $failedCount++;
                    $errors[] = [
                        'row'   => $r,
                        'title' => '-',
                        'error' => 'Nama Agenda (Title) wajib diisi.',
                    ];
                    continue;
                }

                // 2. Validasi Kategori
                if (empty($rawCat) || strtolower($rawCat) === 'null') {
                    $failedCount++;
                    $errors[] = [
                        'row'   => $r,
                        'title' => $rawTitle,
                        'error' => 'Kategori agenda wajib diisi.',
                    ];
                    continue;
                }

                $resolvedCatId = null;
                $catLower = strtolower($rawCat);
                if (isset($catsByName[$catLower])) {
                    $resolvedCatId = $catsByName[$catLower]->id;
                } elseif (isset($catsById[$rawCat])) {
                    $resolvedCatId = $catsById[$rawCat]->id;
                }

                if (!$resolvedCatId) {
                    $failedCount++;
                    $errors[] = [
                        'row'   => $r,
                        'title' => $rawTitle,
                        'error' => "Kategori '{$rawCat}' tidak terdaftar di sistem. Cek sheet 'Panduan_Referensi'.",
                    ];
                    continue;
                }

                // 3. Validasi Tanggal Mulai
                $startDate = $this->parseExcelDate($startCell);
                if (!$startDate) {
                    $failedCount++;
                    $errors[] = [
                        'row'   => $r,
                        'title' => $rawTitle,
                        'error' => "Tanggal Mulai '{$startCell->getValue()}' tidak valid. Gunakan format YYYY-MM-DD.",
                    ];
                    continue;
                }

                // 4. Tanggal Akhir
                $endDate = $this->parseExcelDate($endCell);
                if ($endDate && $endDate < $startDate) {
                    $endDate = $startDate;
                }

                // 5. Seksi (Opsional)
                $resolvedSecId = null;
                if (!empty($rawSec) && strtolower($rawSec) !== 'null') {
                    $secLower = strtolower($rawSec);
                    if (isset($secsByName[$secLower])) {
                        $resolvedSecId = $secsByName[$secLower]->id;
                    } elseif (isset($secsById[$rawSec])) {
                        $resolvedSecId = $secsById[$rawSec]->id;
                    }
                }

                // 6. Normalisasi Frekuensi
                $frequency = 'once';
                $freqLower = strtolower($rawFreq);
                if (str_contains($freqLower, 'week') || str_contains($freqLower, 'minggu')) {
                    $frequency = 'weekly';
                } elseif (str_contains($freqLower, 'month') || str_contains($freqLower, 'bulan')) {
                    $frequency = 'monthly';
                }

                // 7. Normalisasi Status
                $status = 'Scheduled';
                $statusLower = strtolower($rawStatus);
                if (str_contains($statusLower, 'pend')) {
                    $status = 'PENDING';
                } elseif (str_contains($statusLower, 'comp') || str_contains($statusLower, 'selesai')) {
                    $status = 'Completed';
                } elseif (str_contains($statusLower, 'cancel') || str_contains($statusLower, 'batal')) {
                    $status = 'Cancelled';
                }

                // 8. Normalisasi Email Undangan
                $invitedEmails = [];
                if (!empty($rawEmails) && strtolower($rawEmails) !== 'null') {
                    $invitedEmails = $this->normalizeEmailRecipients($rawEmails);
                }

                // 9. Repeat and Repeat Day
                $isMultiDay = ($endDate && $endDate !== $startDate);
                $isRepeat = ($frequency !== 'once');

                // 10. Deskripsi
                $description = (empty($rawDesc) || strtolower($rawDesc) === 'null') ? null : $rawDesc;

                $event = Event::create([
                    'user_id'         => $user?->id,
                    'category_id'     => $resolvedCatId,
                    'section_id'      => $resolvedSecId,
                    'title'           => $rawTitle,
                    'status'          => $status,
                    'description'     => $description,
                    'invited_emails'  => $invitedEmails,
                    'start_date'      => $startDate,
                    'end_date'        => $endDate ?: $startDate,
                    'frequency'       => $frequency,
                    'repeat'          => $isRepeat,
                    'must_send_email' => $sendNotification,
                ]);

                $createdCount++;
                $createdEvents[] = $event;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('COE Event Import Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return [
                'success'    => false,
                'message'    => 'Terjadi kegagalan transaksi saat mengimpor data: ' . $e->getMessage(),
                'total_rows' => $totalProcessed,
                'created'    => 0,
                'failed'     => $totalProcessed,
                'errors'     => [['row' => 0, 'error' => $e->getMessage()]],
            ];
        }

        return [
            'success'    => $createdCount > 0,
            'message'    => $createdCount > 0
                ? "Berhasil mengimpor {$createdCount} dari {$totalProcessed} agenda COE." . ($failedCount > 0 ? " ({$failedCount} baris dilewati/gagal)." : "")
                : 'Tidak ada data agenda yang berhasil diimpor.',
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
            } catch (\Throwable $e) {
                // fallback to string parse
            }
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
