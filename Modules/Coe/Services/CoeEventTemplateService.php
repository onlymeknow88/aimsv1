<?php

namespace Modules\Coe\Services;

use App\Models\Section;
use Modules\Coe\Entities\Category;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CoeEventTemplateService
{
    /**
     * Generate the COE Event Excel template spreadsheet.
     */
    public function generate(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        // ══════════════════════════════════════════════════════════════════════
        // SHEET 1: Template_Agenda_COE
        // ══════════════════════════════════════════════════════════════════════
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template_Agenda_COE');

        // Title Block
        $sheet->setCellValue('A1', 'TEMPLATE IMPORT AGENDA COE - CALENDAR OF EVENT');
        $sheet->mergeCells('A1:J1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new Color('153B73'));

        $sheet->setCellValue('A2', 'Petunjuk: Isi data mulai baris 5. Kolom bertanda (*) wajib diisi. Cek sheet "Panduan_Referensi" untuk daftar kategori dan seksi.');
        $sheet->mergeCells('A2:J2');
        $sheet->getStyle('A2')->getFont()->setSize(10)->setItalic(true)->setColor(new Color('475569'));

        // Header Columns at Row 4
        $headers = [
            'A4' => 'No',
            'B4' => 'Nama Agenda *',
            'C4' => 'Kategori *',
            'D4' => 'Seksi (Section)',
            'E4' => 'Tanggal Mulai (YYYY-MM-DD) *',
            'F4' => 'Tanggal Akhir (YYYY-MM-DD)',
            'G4' => 'Frekuensi (once / weekly / monthly)',
            'H4' => 'Status (Scheduled / PENDING / Completed / Cancelled)',
            'I4' => 'Undangan Email (pisahkan koma atau titik koma)',
            'J4' => 'Deskripsi Agenda',
        ];

        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        $headerStyle = [
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size'  => 11,
                'name'  => 'Calibri',
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '153B73'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'CBD5E1'],
                ],
            ],
        ];
        $sheet->getStyle('A4:J4')->applyFromArray($headerStyle);
        $sheet->getRowDimension(4)->setRowHeight(32);

        // Preload sample data Categories and Sections
        try {
            $sampleCategory = Category::orderBy('name')->value('name') ?: 'Umum';
        } catch (\Throwable $e) {
            $sampleCategory = 'Umum';
        }

        try {
            $sampleSection = Section::orderBy('name')->value('name') ?: '';
        } catch (\Throwable $e) {
            $sampleSection = '';
        }

        // Row 5: Sample Row 1
        $samples = [
            [
                1,
                'Rapat Koordinasi Keselamatan Operasi',
                $sampleCategory,
                $sampleSection,
                date('Y-m-d', strtotime('+3 days')),
                date('Y-m-d', strtotime('+3 days')),
                'once',
                'Scheduled',
                'demo.user9@example.com, demo.user10@example.com',
                'Rapat koordinasi bulanan evaluasi aspek keselamatan kerja dan operasional site.',
            ],
            [
                2,
                'Safety Leadership Workshop Q4',
                $sampleCategory,
                '',
                date('Y-m-d', strtotime('+7 days')),
                date('Y-m-d', strtotime('+8 days')),
                'monthly',
                'Scheduled',
                'demo.user11@example.com; demo.user12@example.com',
                'Workshop penguatan peran kepemimpinan keselamatan untuk level pengawas dan manajemen.',
            ],
        ];

        $sampleStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'E2E8F0'],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];

        $rowNum = 5;
        foreach ($samples as $data) {
            $sheet->setCellValue('A' . $rowNum, $data[0]);
            $sheet->setCellValueExplicit('B' . $rowNum, (string) $data[1], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C' . $rowNum, (string) $data[2], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('D' . $rowNum, (string) $data[3], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('E' . $rowNum, (string) $data[4], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('F' . $rowNum, (string) $data[5], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('G' . $rowNum, (string) $data[6], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('H' . $rowNum, (string) $data[7], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('I' . $rowNum, (string) $data[8], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('J' . $rowNum, (string) $data[9], DataType::TYPE_STRING);

            $sheet->getStyle("A{$rowNum}:J{$rowNum}")->applyFromArray($sampleStyle);
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$rowNum}:H{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Beri warna latar sangat lembut pada baris contoh
            $sheet->getStyle("A{$rowNum}:J{$rowNum}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');

            $rowNum++;
        }

        // Auto-fit column widths
        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getColumnDimension('B')->setWidth(35);
        $sheet->getColumnDimension('I')->setWidth(35);
        $sheet->getColumnDimension('J')->setWidth(40);

        // ══════════════════════════════════════════════════════════════════════
        // SHEET 2: Panduan_Referensi
        // ══════════════════════════════════════════════════════════════════════
        $refSheet = $spreadsheet->createSheet();
        $refSheet->setTitle('Panduan_Referensi');

        $refSheet->setCellValue('A1', 'REFERENSI DATA - CALENDAR OF EVENT (COE)');
        $refSheet->mergeCells('A1:I1');
        $refSheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->setColor(new Color('153B73'));

        $refSheet->setCellValue('A2', 'Gunakan nama kategori dan seksi di bawah ini untuk mengisi kolom Kategori dan Seksi pada template.');
        $refSheet->mergeCells('A2:I2');
        $refSheet->getStyle('A2')->getFont()->setSize(10)->setItalic(true)->setColor(new Color('475569'));

        $subHeaderStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1D4ED8']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];

        // Table 1: Categories (Col A-B)
        $refSheet->setCellValue('A4', 'DAFTAR KATEGORI');
        $refSheet->mergeCells('A4:B4');
        $refSheet->getStyle('A4')->getFont()->setBold(true)->setSize(11)->setColor(new Color('1E293B'));
        $refSheet->setCellValue('A5', 'ID Kategori');
        $refSheet->setCellValue('B5', 'Nama Kategori');
        $refSheet->getStyle('A5:B5')->applyFromArray($subHeaderStyle);

        $categories = collect();
        try {
            $categories = Category::orderBy('name')->get();
        } catch (\Throwable $e) {}

        $catRow = 6;
        foreach ($categories as $cat) {
            $refSheet->setCellValueExplicit('A' . $catRow, (string) $cat->id, DataType::TYPE_STRING);
            $refSheet->setCellValueExplicit('B' . $catRow, (string) $cat->name, DataType::TYPE_STRING);
            $catRow++;
        }

        // Table 2: Sections (Col D-F)
        $refSheet->setCellValue('D4', 'DAFTAR SEKSI (SECTION)');
        $refSheet->mergeCells('D4:F4');
        $refSheet->getStyle('D4')->getFont()->setBold(true)->setSize(11)->setColor(new Color('1E293B'));
        $refSheet->setCellValue('D5', 'ID Seksi');
        $refSheet->setCellValue('E5', 'Nama Seksi');
        $refSheet->setCellValue('F5', 'Departemen');
        $refSheet->getStyle('D5:F5')->applyFromArray($subHeaderStyle);

        $sections = collect();
        try {
            $sections = Section::with('department')->orderBy('name')->get();
        } catch (\Throwable $e) {}
        $secRow = 6;
        foreach ($sections as $sec) {
            $refSheet->setCellValueExplicit('D' . $secRow, (string) $sec->id, DataType::TYPE_STRING);
            $refSheet->setCellValueExplicit('E' . $secRow, (string) $sec->name, DataType::TYPE_STRING);
            $refSheet->setCellValueExplicit('F' . $secRow, (string) ($sec->department?->name ?? '—'), DataType::TYPE_STRING);
            $secRow++;
        }

        // Table 3: Status & Frequency (Col H-I)
        $refSheet->setCellValue('H4', 'STATUS & FREKUENSI VALID');
        $refSheet->mergeCells('H4:I4');
        $refSheet->getStyle('H4')->getFont()->setBold(true)->setSize(11)->setColor(new Color('1E293B'));
        $refSheet->setCellValue('H5', 'Nilai');
        $refSheet->setCellValue('I5', 'Keterangan');
        $refSheet->getStyle('H5:I5')->applyFromArray($subHeaderStyle);

        $validValues = [
            ['Scheduled', 'Agenda berstatus terjadwal (mengirim undangan email jika opsi aktif)'],
            ['PENDING', 'Agenda masih dalam perencanaan / menunggu konfirmasi'],
            ['Completed', 'Agenda telah selesai terlaksana'],
            ['Cancelled', 'Agenda dibatalkan'],
            ['once', 'Frekuensi: Hanya sekali / tidak berulang'],
            ['weekly', 'Frekuensi: Berulang mingguan'],
            ['monthly', 'Frekuensi: Berulang bulanan'],
        ];

        $valRow = 6;
        foreach ($validValues as $v) {
            $refSheet->setCellValueExplicit('H' . $valRow, (string) $v[0], DataType::TYPE_STRING);
            $refSheet->setCellValueExplicit('I' . $valRow, (string) $v[1], DataType::TYPE_STRING);
            $valRow++;
        }

        foreach (range('A', 'I') as $col) {
            $refSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Download template as streamed HTTP response.
     */
    public function download(): StreamedResponse
    {
        $spreadsheet = $this->generate();

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'Template_Import_Agenda_COE.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }
}
