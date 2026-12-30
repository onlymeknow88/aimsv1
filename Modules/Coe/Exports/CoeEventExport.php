<?php

namespace Modules\Coe\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CoeEventExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $events;

    public function __construct($events)
    {
        $this->events = $events;
    }

    public function collection()
    {
        return collect($this->events);
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama Agenda',
            'Kategori',
            'Seksi (Section)',
            'Tanggal Mulai',
            'Tanggal Akhir',
            'Frekuensi',
            'Status',
            'Undangan Email',
            'Deskripsi',
            'Dibuat Oleh',
            'Waktu Dibuat',
        ];
    }

    public function map($event): array
    {
        static $no = 0;
        $no++;

        $emails = is_array($event->invited_emails)
            ? implode('; ', $event->invited_emails)
            : (string) ($event->invited_emails ?? '');

        return [
            $no,
            $event->title ?? '',
            $event->category?->name ?? '—',
            $event->section?->name ?? '—',
            $event->start_date ? $event->start_date->format('Y-m-d') : '',
            $event->end_date ? $event->end_date->format('Y-m-d') : '',
            $event->frequency ?? 'once',
            $event->status ?? '',
            $emails,
            strip_tags($event->description ?? ''),
            $event->user?->name ?? 'System',
            $event->created_at ? $event->created_at->format('Y-m-d H:i:s') : '',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '153B73'],
                ],
            ],
        ];
    }
}
