<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\DocumentSystem\Entities\Document;
use Illuminate\Support\Facades\DB;

class FixDocumentRevisionCommand extends Command
{
    protected $signature = 'doc:fix-revision {--id= : ID spesifik dokumen} {--number= : Nomor dokumen} {--rev=2 : Nilai revisi baru}';
    protected $description = 'Koreksi nomor revisi dokumen (default: dokumen aktif terbaru yang baru di-approve)';

    public function handle()
    {
        $id = $this->option('id');
        $number = $this->option('number');
        $newRev = (string) $this->option('rev');

        if ($id) {
            $doc = Document::find($id);
        } elseif ($number) {
            $doc = Document::where('document_number', $number)->latest('updated_at')->first();
        } else {
            // Ambil dokumen aktif (status 5) yang paling baru disetujui / diperbarui
            $doc = Document::where('status', '5')
                ->where('is_obsolate', false)
                ->orderByDesc('approved_at_dc_ims')
                ->orderByDesc('updated_at')
                ->first();
        }

        if (!$doc) {
            $this->error('Dokumen tidak ditemukan.');
            return Command::FAILURE;
        }

        $oldRev = $doc->revision ?? '0';
        $this->info("Menemukan dokumen: [{$doc->id}] {$doc->document_number} - {$doc->title}");
        $this->info("Revisi saat ini: {$oldRev} -> Revisi baru: {$newRev}");

        $doc->update([
            'revision' => $newRev,
        ]);

        // Tandai versi lama dari nomor dokumen yang sama sebagai obsolete
        $obsoleted = Document::where('document_number', $doc->document_number)
            ->where('id', '!=', $doc->id)
            ->where('is_obsolate', false)
            ->update([
                'status' => '8',
                'is_obsolate' => true,
            ]);

        $this->info("Berhasil! Dokumen diperbarui ke Rev {$newRev} (akan tampil sebagai Rev " . number_format((float)$newRev, 1) . ").");
        if ($obsoleted > 0) {
            $this->info("Sebanyak {$obsoleted} dokumen versi lama dengan nomor yang sama ditandai sebagai Obsolete.");
        }

        return Command::SUCCESS;
    }
}
