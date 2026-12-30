<?php

namespace Modules\CSMS\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seeder data CSMS yang merepresentasikan data dari sistem AIMS v2
 * (sumber: democoal_aims_backup.sql, tabel csms_* dan biddings).
 *
 * TUJUAN: menyediakan data uji yang realistis untuk UAT modul CSMS —
 * seluruh siklus status (Draft → Review OHS → Approved) dengan checklist
 * yang terisi, termasuk temuan Tidak/N/A agar alur PICA dapat diuji.
 *
 * ATURAN:
 * - Idempoten: aman dijalankan berulang (cek per baris sebelum insert).
 * - TIDAK menghapus data lain. Hanya men-add/update baris milik seeder ini
 *   yang ditandai lewat awalan id dengan namespace 'v2-'.
 * - Tidak menyentuh tabel users. company_id/maker_id yang tidak tersedia
 *   diisi null agar tidak melanggar foreign key.
 *
 * Run: php artisan db:seed --class="Modules\CSMS\Database\Seeders\CsmsV2DummySeeder"
 */
class CsmsV2DummySeeder extends Seeder
{
    /**
     * Namespace untuk UUID deterministik (8 hex, agar total id tetap 36 char
     * sesuai kolom char(36)). Prefix 'c0' memudahkan mengenali data seeder ini.
     */
    private const NS = 'c0b2f4a2';

    /**
     * Definisi bidding. Field mengikuti skema v3 (biddings).
     * checklistValues: nilai per ordinal_number (indeks 1 = butir pertama).
     */
    private function biddings(): array
    {
        return [
            [
                'no' => 1,
                'criteria' => 'Bidding',
                'company_name' => 'PT DemoContractor Sejati',
                'address' => 'Site DemoCamp, Kabupaten Kutai Barat, Kalimantan Timur',
                'company_site' => 'PT DemoSite Coal',
                'license_number' => '5/1/IUJP-PB/PMDN/2019',
                'service_criteria' => 'CONTRACTOR',
                'classification' => 'Kontraktor Utama',
                'status' => 'Approved',
                'requested' => 'Approved',
                'published' => 'Publish',
                'date' => '2024-04-09',
                'csms_doc_number' => '0001-CSMS-AMI-SIS-04/24',
                'risk_category' => 'Menengah',
                'questionnaire' => [
                    'equipped_name'      => 'Suta',
                    'equipped_position'  => 'SHE Compliance',
                    'equipped_telephone' => '080000000000',
                    'equipped_email'     => 'demo.user4@example.com',
                    'company_nickname'   => 'SIS',
                    'number_of_workers'  => '2456',
                    'number_of_spv_pop'  => '78',
                    'number_of_spv_pom'  => '23',
                    'number_of_spv_pou'  => '4',
                    'number_of_spv_imp_smkp'   => '7',
                    'number_of_spv_auditor_smkp' => '3',
                    'scope_of_business'  => 'Pertambangan Batubara',
                    'date_contract_period_start' => '2021-03-01',
                    'date_contract_period_end'   => '2025-03-01',
                ],
                // 9 butir master BIDDING PROCESS; butir 8 tidak berlaku (N/A).
                'checklistValues' => [1 => 'Ya', 2 => 'Ya', 3 => 'Ya', 4 => 'Ya', 5 => 'Ya',
                                      6 => 'Ya', 7 => 'Ya', 8 => 'N/A', 9 => 'Ya'],
                'comments' => [8 => 'Tidak berlaku untuk kontraktor utama.'],
            ],
            [
                'no' => 2,
                'criteria' => 'PostBidding',
                'parentNo' => 1,
                'company_name' => 'PT DemoContractor Sejati',
                'address' => 'Graha DemoContractor, Jl. TB Simatupang Kav 18, Jakarta Selatan',
                'company_site' => 'PT DemoSite Coal',
                'license_number' => '5/1/IUJP-PB/PMDN/2019',
                'service_criteria' => 'CONTRACTOR',
                'classification' => 'Kontraktor Utama',
                'status' => 'Approved',
                'requested' => 'Approved',
                'published' => 'Publish',
                'date' => '2024-04-09',
                'csms_doc_number' => '0002-CSMS-AMI-SIS-04/24',
                'risk_category' => 'Menengah',
                'questionnaire' => [
                    'equipped_name'      => 'Suta',
                    'equipped_position'  => 'SHE Compliance',
                    'equipped_telephone' => '080000000000',
                    'equipped_email'     => 'demo.user4@example.com',
                    'company_nickname'   => 'SIS',
                    'number_of_workers'  => '2456',
                    'scope_of_business'  => 'Pertambangan Batubara',
                    'nib_number'         => '9120401234560000',
                    'iujp_number'        => '5/1/IUJP/PB/PMDN/2019',
                    'pjo_competence'     => 'POM',
                    'pjo_cert_number'    => 'POM/2024/0178',
                    'pjo_cert_expiry'    => '2027-04-09',
                    'business_type'      => 'Aktivitas Penunjang Pertambangan dan Penggalian Lainnya',
                    'activities_list'    => "a. Pengupasan dan pemindahan top soil\nb. Penggalian batubara\nc. Pengangkutan batubara",
                    'business_fields'    => [
                        ['kbli' => '09900', 'jenis_usaha' => 'Aktivitas Penunjang Pertambangan',
                         'bidang_usaha' => 'Penggalian Batubara', 'sub_bidang_list' => ['Jalan tambang', 'Pemboran dan Peleledakan'],
                         'risiko' => 'Tinggi'],
                    ],
                ],
                // POST KUALIFIKASI: 34 butir, ordinal_number 1..34 sesuai master.
                // Ditulis eksplisit agar stabil dan mudah dibaca.
                'checklistValues' => [
                    1 => 'Ya', 2 => 'Ya', 3 => 'Ya', 4 => 'Ya', 5 => 'Ya',
                    6 => 'Ya', 7 => 'Ya', 8 => 'N/A', 9 => 'Ya', 10 => 'Ya',
                    11 => 'Ya', 12 => 'Ya', 13 => 'Ya', 14 => 'Ya', 15 => 'Ya',
                    16 => 'Ya', 17 => 'Ya', 18 => 'Ya', 19 => 'Ya', 20 => 'Ya',
                    21 => 'Ya', 22 => 'Ya', 23 => 'Ya', 24 => 'Ya', 25 => 'Ya',
                    26 => 'Ya', 27 => 'Ya', 28 => 'Ya', 29 => 'Ya', 30 => 'Ya',
                    31 => 'Ya', 32 => 'Ya', 33 => 'Ya', 34 => 'Ya',
                ],
                'comments' => [8 => 'Butir ini tidak berlaku untuk kontraktor utama.'],
            ],
            [
                'no' => 3,
                'criteria' => 'Bidding',
                'company_name' => 'PT Demo Company 10',
                'address' => 'Kawasan Industri Bukit Flakes, Balikpapan, Kalimantan Timur',
                'company_site' => 'Site KIPA',
                'license_number' => '123/AB-123.99.0',
                'service_criteria' => 'CONTRACTOR',
                'classification' => 'Kontraktor Utama',
                'status' => 'On Review D/H OHS',
                'requested' => 'Requested D/H OHS',
                'published' => 'Publish',
                'date' => '2024-10-22',
                'risk_category' => 'Tinggi',
                'questionnaire' => [
                    'equipped_name'      => 'Andri Wijaya',
                    'equipped_position'  => 'HEAD HSE',
                    'equipped_telephone' => '080000000000',
                    'equipped_email'     => 'demo.user5@example.com',
                    'company_nickname'   => 'PKA',
                    'number_of_workers'  => '820',
                    'scope_of_business'  => 'Jasa Konstruksi Pertambangan',
                ],
                'checklistValues' => [1 => 'Ya', 2 => 'Ya', 3 => 'Ya', 4 => 'Ya', 5 => 'Ya',
                                      6 => 'Ya', 7 => 'Ya', 8 => 'Ya', 9 => 'N/A'],
                'comments' => [9 => 'HSE Plan sedang dalam proses persetujuan managemen.'],
            ],
            [
                'no' => 4,
                'criteria' => 'Bidding',
                'company_name' => 'PT Demo Company 11',
                'address' => 'Kawasan Industri Sekupang, Batam',
                'company_site' => 'Site Sekupang',
                'license_number' => '12345678',
                'service_criteria' => 'CONTRACTOR',
                'classification' => 'Kontraktor Langsung',
                'status' => 'Draft',
                'requested' => 'Draft',
                'published' => 'Draft',
                'date' => '2024-10-22',
                'risk_category' => 'Rendah',
                'questionnaire' => [
                    'equipped_name'      => 'Budi Santoso',
                    'equipped_position'  => 'Safety Officer',
                    'equipped_telephone' => '080000000000',
                    'equipped_email'     => 'demo.user6@example.com',
                    'company_nickname'   => 'SKB',
                    'number_of_workers'  => '150',
                    'scope_of_business'  => 'Pengangkutan Batubara',
                ],
                'checklistValues' => [1 => 'Ya', 2 => 'Ya', 3 => 'N/A', 4 => 'Ya', 5 => 'Ya',
                                      6 => 'Ya', 7 => 'Ya', 8 => 'Ya', 9 => 'Ya'],
                'comments' => [3 => 'IUPJP sedang dalam proses perpanjangan.'],
            ],
            [
                'no' => 5,
                'criteria' => 'Bidding',
                'company_name' => 'PT Demo Company 12',
                'address' => 'Jl. BMO, Bontang, Kalimantan Timur',
                'company_site' => 'Site Bontang',
                'license_number' => 'IUP/008/077/BONTANG/2018',
                'service_criteria' => 'CONTRACTOR',
                'classification' => 'Kontraktor Utama',
                'status' => 'On Review OHS',
                'requested' => 'Requested OHS',
                'published' => 'Publish',
                'date' => '2024-10-24',
                'risk_category' => 'Tinggi',
                'questionnaire' => [
                    'equipped_name'      => 'Rina Kumala',
                    'equipped_position'  => 'QHSE Manager',
                    'equipped_telephone' => '080000000000',
                    'equipped_email'     => 'demo.user7@example.com',
                    'company_nickname'   => 'SBC',
                    'number_of_workers'  => '540',
                    'scope_of_business'  => 'Jasa Pertambangan Batubara',
                ],
                // Menghasilkan temuan agar PICA otomatis terbentuk saat approval.
                'checklistValues' => [1 => 'Ya', 2 => 'Tidak', 3 => 'Ya', 4 => 'N/A', 5 => 'Ya',
                                      6 => 'Ya', 7 => 'Ya', 8 => 'Ya', 9 => 'Ya'],
                'comments' => [
                    2 => 'Belum ada program pemantauan penyalahgunaan alkohol dan narkotika.',
                    4 => 'Prosedur IBPR belum terdokumentasi lengkap.',
                ],
            ],
        ];
    }

    public function run(): void
    {
        $masterCount = DB::table('csms_master_data_checklists')->count();
        if ($masterCount === 0) {
            $this->command?->warn('Master checklist kosong. Jalankan lebih dulu:');
            $this->command?->warn('  php artisan db:seed --class="Modules\CSMS\Database\Seeders\CSMSMasterBiddingChecklistTableSeeder"');
        }

        $ccow = $this->resolveCompany('PT DemoSite Coal', 'Internal');
        $this->command?->info('CCOW: ' . $ccow);

        $ids = [];
        foreach ($this->biddings() as $b) {
            $ids[$b['no']] = $this->seedBidding($b, $ccow, $ids, $b['no']);
        }

        $this->seedPicas($ids, $ccow);

        $this->command?->info('Selesai. Data CSMS v2 siap untuk UAT.');
    }

    private function seedBidding(array $b, string $ccowId, array $ids, int $no): string
    {
        $id = $this->deterministicId('bidding', $b['no']);

        DB::table('biddings')->updateOrInsert(['id' => $id], [
            'maker_id'           => null,
            'criteria'           => $b['criteria'],
            'classification'     => $b['classification'],
            'ccow_id'            => $ccowId,
            'company_id'         => null,
            'pjo_id'             => null,
            'parent_id'          => isset($b['parentNo']) ? ($ids[$b['parentNo']] ?? null) : null,
            'grand_parent_id'    => null,
            'business_entity_id' => null,
            'company_name'       => $b['company_name'],
            'address'            => $b['address'],
            'company_site'       => $b['company_site'],
            'license_number'     => $b['license_number'],
            'service_criteria'   => $b['service_criteria'],
            'person_in_charge'   => $b['questionnaire']['equipped_name'] ?? null,
            'status'             => $b['status'],
            'requested'          => $b['requested'],
            'revision'           => '0',
            'published'          => $b['published'],
            'approved_by'        => null,
            'ktt_name'           => null,
            'questionnaire'      => json_encode($b['questionnaire'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'risk_category'      => $b['risk_category'],
            'is_obsolate'        => false,
            'csms_doc_number'    => $b['csms_doc_number'] ?? null,
            'date'               => $b['date'],
            'created_at'         => $b['date'].' 09:00:00',
            'updated_at'         => $b['date'].' 09:00:00',
        ]);

        $this->seedChecklists($id, $b, (string) $no);

        $this->command?->info(sprintf(
            '  #%d %-12s %-30s %-18s checklist: %d butir',
            $b['no'], $b['criteria'], $b['company_name'], $b['status'],
            count($b['checklistValues'])
        ));

        return $id;
    }

    private function seedChecklists(string $biddingId, array $b, string $no): void
    {
        $masters = DB::table('csms_master_data_checklists')
            ->where('criteria', $b['criteria'])
            ->orderBy('ordinal_number')
            ->get()
            ->keyBy('ordinal_number');

        $rows = [];
        foreach ($b['checklistValues'] as $ordinal => $value) {
            $master = $masters[$ordinal] ?? null;
            if (!$master) {
                $this->command?->warn("    master {$b['criteria']} #{$ordinal} tidak ada, dilewati");
                continue;
            }
            $rows[] = [
                'id'             => $this->deterministicId('checklist', $no . '-' . $ordinal),
                'bidding_id'     => $biddingId,
                'question_id'    => $master->id,
                'value'          => $value,
                'comment'        => $b['comments'][$ordinal] ?? null,
                'point'          => $master->point,
                'sub_point'      => $master->sub_point,
                'crtiteria'      => $master->crtiteria,
                'legal_base'     => $master->legal_base,
                'note'           => $master->note,
                'ordinal_number' => $ordinal,
                'created_at'     => $b['date'].' 09:10:00',
                'updated_at'     => $b['date'].' 09:10:00',
            ];
        }

        foreach ($rows as $row) {
            DB::table('csms_checklists')->updateOrInsert(['id' => $row['id']], $row);
        }
    }

    /**
     * PICA dari butir checklist bernilai Tidak/N/A pada bidding yang sudah
     * Approved. Meniru perilaku auto-create saat approval PostBidding/Renewal.
     */
    private function seedPicas(array $ids, string $ccowId): void
    {
        $created = 0;

        foreach ($ids as $no => $biddingId) {
            $bidding = DB::table('biddings')->where('id', $biddingId)->first();
            if (! $bidding || $bidding->status !== 'Approved') {
                continue;
            }

            $findings = DB::table('csms_checklists')
                ->where('bidding_id', $biddingId)
                ->whereIn('value', ['Tidak', 'N/A'])
                ->orderBy('ordinal_number')
                ->get();

            foreach ($findings as $cl) {
                $picaId = $this->deterministicId('pica', $no . '-' . $cl->ordinal_number);
                $due = \Carbon\Carbon::parse($bidding->date)->addDays(30)->toDateString();

                DB::table('csms_picas')->updateOrInsert(['id' => $picaId], [
                    'bidding_id'   => $biddingId,
                    'checklist_id' => $cl->id,
                    'description'  => $cl->crtiteria,
                    'status'       => 'Open',
                    'pic'          => $bidding->company_name.' Tim HSE',
                    'due_date'     => $due,
                    'created_at'   => $bidding->date.' 09:20:00',
                    'updated_at'   => $bidding->date.' 09:20:00',
                ]);
                $created++;
            }
        }

        $this->command?->info('PICA: ' . $created . ' temuan dibuat dari checklist Tidak/N/A.');
    }

    /**
     * Companies minimal: pakai yang sudah ada, buat bila belum.
     */
    private function resolveCompany(string $name, string $type): string
    {
        $found = DB::table('companies')->where('company_name', $name)->value('id');
        if ($found) {
            return $found;
        }

        $id = $this->deterministicId('company', $name);
        DB::table('companies')->updateOrInsert(['id' => $id], [
            'company_name' => $name,
            'type'         => $type,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
        $this->command?->info("  perusahaan dibuat: {$name}");

        return $id;
    }

    /**
     * UUID deterministik dari nama resource supaya seeder idempoten:
     * id yang sama selalu dihasilkan untuk key yang sama.
     */
    private function deterministicId(string $type, string $key): string
    {
        $digest = md5(self::NS . '|' . $type . '|' . $key);

        // Format UUID v4: 8-4-4-4-12 dengan nibble versi '4' dan varian '8'.
        return sprintf(
            '%s-%s-4%s-8%s-%s',
            self::NS,
            substr($digest, 8, 4),
            substr($digest, 13, 3),
            substr($digest, 17, 3),
            substr($digest, 20, 12)
        );
    }
}
