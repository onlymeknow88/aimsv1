<?php

namespace Modules\FieldLeadership\App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FieldLeadershipObservationExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle
{
    protected $observations;

    public function __construct($observations)
    {
        $this->observations = $observations;
    }

    public function collection()
    {
        return collect($this->observations);
    }

    public function title(): string
    {
        return 'Data Field Leadership';
    }

    public function headings(): array
    {
        return [
            'No',
            'No. Dokumen',
            'Tanggal',
            'Jenis FL',
            'Perusahaan',
            'CCOW / Pemilik Area',
            'Departemen',
            'Section',
            'Area Lokasi',
            'Detail Lokasi',
            'Penanggung Jawab Area (PJA)',
            'PJA Baru (Jika Dialihkan)',
            'Tugas / SOP / WI yang Diamati',
            'Waktu Kunjungan (Menit)',
            'Jml Personil Diamati',
            'Nama Personil Diamati',
            'Status Dokumen',
            'Dibuat Oleh',
            'Waktu Dibuat',
            'Jml Anggota Tim',
            'Jml Kondisi Positif',
            'Jml Temuan Risiko',
            'Ringkasan Temuan Risiko',
            'Ringkasan Tindakan Perbaikan',
        ];
    }

    public function map($row): array
    {
        static $no = 0;
        $no++;

        return [
            $no,
            $row->fl_number ?? '—',
            $row->date ?? '',
            $row->type ?? '',
            $row->company_name ?? $row->detail_company ?? '',
            $row->ccow_name ?? '—',
            $row->department_name ?? '—',
            $row->section_name ?? '—',
            $row->area_location_name ?? '—',
            $row->detail_location ?? '',
            $row->pja_name ?? '—',
            $row->pja_new_name ?? '—',
            $row->job ?? '',
            $row->visit_time ?? 0,
            $row->personil_on_review ?? 0,
            $row->personil_on_review_name ?? '',
            $row->status ?? '',
            $row->created_by_name ?? '—',
            $row->created_at ?? '',
            $row->members_count ?? 0,
            $row->positives_count ?? 0,
            $row->risks_count ?? 0,
            $row->risk_condition ?? '—',
            $row->repair_action ?? '—',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = count($this->observations) + 1;

        // Header style (FLS Navy Primary #153B73)
        $sheet->getStyle('A1:X1')->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size'  => 10,
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '153B73'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(26);

        if ($lastRow > 1) {
            $sheet->getStyle("A1:X{$lastRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color'       => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);

            // Center align kolom nomor, tanggal, status, angka & wrap teks ringkasan multi-baris
            $sheet->getStyle("A2:X{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
            $sheet->getStyle("W2:X{$lastRow}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("A2:C{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D2:D{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("N2:P{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("Q2:Q{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("T2:V{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        return [];
    }
}
