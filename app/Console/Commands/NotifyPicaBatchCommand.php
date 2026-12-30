<?php

namespace App\Console\Commands;

use App\Traits\LogsSchedulerNotification;
use App\Traits\SendsEmail;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotifyPicaBatchCommand extends Command
{
    use SendsEmail, LogsSchedulerNotification;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pica:notify-batch
                            {--batch= : Label waktu batch misal 09:00, 12:00, 15:00, 17:00}
                            {--hours= : Window jam ke belakang untuk mendeteksi temuan baru}
                            {--pja= : Target email PJA tertentu / override (pisahkan koma untuk multiple)}
                            {--sample : Gunakan data sample rekap temuan PICA untuk pengujian tampilan}
                            {--force : Paksa kirim meskipun tidak ada temuan baru dalam periode batch}
                            {--dry-run : Uji coba tanpa mengirim email sebenarnya}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim rekap email batch notifikasi temuan PICA aktif yang menunggu tindak lanjut secara terjadwal ke PJA terkait';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $batchLabel = $this->option('batch') ?: now()->format('H:i');
        $isDryRun   = (bool) $this->option('dry-run');
        $isForce    = (bool) $this->option('force');
        $isSample   = (bool) $this->option('sample');
        $targetPja  = $this->option('pja');

        $this->info("Menjalankan PICA Batch Digest Notification [{$batchLabel}]...");

        if ($isSample) {
            $this->info("Mode sample aktif: menggunakan data rekap sampel temuan PICA...");
            $records = $this->getSampleFindings($targetPja);
        } else {
            $hours = $this->resolveHoursWindow($batchLabel);
            $since = now()->subHours($hours);
            $this->line("Window deteksi: sejak {$since->toDateTimeString()} ({$hours} jam terakhir)");

            $records = $this->fetchFindings($since, $isForce);
        }

        if ($records->isEmpty()) {
            if ($isForce) {
                $this->warn('Tidak ada data temuan di database. Menggunakan sample temuan untuk pengujian (--force)...');
                $records = $this->getSampleFindings($targetPja);
            } else {
                $this->info("Tidak ada temuan PICA aktif menunggu tindak lanjut dalam batch {$batchLabel}. Pengiriman email dilewati (zero spam).");
                $this->logSchedulerActivity('PICA', 'SKIPPED', $batchLabel, [
                    'reason' => 'Tidak ada temuan PICA aktif (zero spam)',
                ]);
                return self::SUCCESS;
            }
        }

        // Kelompokkan berdasarkan PJA dan Area
        $grouped = $records->groupBy(function ($item) {
            $pjaKey  = $item->pja_id ?? ($item->pja_email ?? 'default_pja');
            $areaKey = $item->location_id ?? ($item->area_name ?? 'default_area');
            return "{$pjaKey}_{$areaKey}";
        });

        $this->info("Ditemukan {$records->count()} temuan terbagi dalam {$grouped->count()} grup PJA/Area.");

        $sentCount = 0;

        foreach ($grouped as $groupKey => $findingsGroup) {
            $first    = $findingsGroup->first();
            $pjaName  = $first->pja_name ?? 'Bapak/Ibu PJA';
            $areaName = $first->area_name ?? 'Area Operasional';

            // Tentukan email penerima
            $recipients = [];
            if (!empty($targetPja)) {
                $recipients = array_map('trim', explode(',', $targetPja));
            } elseif (!empty($first->pja_email)) {
                $recipients = [$first->pja_email];
            }

            if (empty($recipients)) {
                $this->warn("Grup [{$groupKey}] dilewati: email PJA ({$pjaName}) tidak ditemukan.");
                continue;
            }

            $subject = "AIMS - PICA - Rekap Temuan PICA - Area {$areaName}";

            // Susun item temuan
            $itemsData = [];
            foreach ($findingsGroup as $item) {
                $sourceOrType = $item->source ?: ($item->type ?: 'Temuan PICA');

                $dueDateDisplay = '-';
                if (!empty($item->target_settlement_date)) {
                    try {
                        $dueDateDisplay = Carbon::parse($item->target_settlement_date)->translatedFormat('d M Y');
                    } catch (\Throwable) {
                        $dueDateDisplay = (string) $item->target_settlement_date;
                    }
                }

                $itemsData[] = [
                    'identity_id'       => $item->identity_id ?: ('PICA-' . substr(str_replace('-', '', (string)$item->pica_id), 0, 8)),
                    'source_or_type'    => $sourceOrType,
                    'non_compliance'    => $item->non_compliance ?: 'Kondisi memerlukan perbaikan dan perhatian PJA.',
                    'corrective_action' => $item->corrective_action ?: 'Tindakan perbaikan dan pencegahan harus segera dilakukan.',
                    'due_date'          => $dueDateDisplay,
                ];
            }

            $mailData = [
                'batch_time'  => $batchLabel,
                'pja_name'    => $pjaName,
                'area_name'   => $areaName,
                'findings'    => $itemsData,
                'action_url'  => url('/pica'),
                'action_text' => 'Tinjau & Tindak Lanjuti di Sistem PICA',
            ];

            $viewName = view()->exists('emails.pica_batch_digest')
                ? 'emails.pica_batch_digest'
                : 'pica::email_templates.pica_batch_digest';

            $html = view($viewName, $mailData)->render();
            $toDisplay = implode('; ', $recipients);

            $logContext = [
                'to'             => $recipients,
                'pja_name'       => $pjaName,
                'area_name'      => $areaName,
                'subject'        => $subject,
                'findings_count' => count($itemsData),
                'pica_numbers'   => array_column($itemsData, 'pica_number'),
            ];

            if ($isDryRun) {
                $this->info("[DRY-RUN] Email gabungan siap dikirim via Azure Email Service ke To: [{$toDisplay}]");
                $this->line("   Subjek: {$subject}");
                $this->line("   Jumlah temuan: " . count($itemsData));
                $this->logSchedulerActivity('PICA', 'DRY-RUN', $batchLabel, $logContext);
            } else {
                try {
                    $result = $this->sendEmailAuto($recipients, $subject, $html);
                    if (!empty($result['success'])) {
                        $this->info("✓ Berhasil mengirim 1 email batch digest ke To: [{$toDisplay}] [{$subject}]");
                        $this->logSchedulerActivity('PICA', 'SENT', $batchLabel, $logContext);
                        $sentCount++;
                    } else {
                        $errMsg = $result['message'] ?? 'Unknown email sending error';
                        $this->error("✗ Gagal mengirim email ke [{$toDisplay}]: {$errMsg}");
                        Log::error("PICA Batch Notification Error [{$toDisplay}]: {$errMsg}");
                        $this->logSchedulerActivity('PICA', 'FAILED', $batchLabel, array_merge($logContext, ['error' => $errMsg]));
                    }
                } catch (\Throwable $e) {
                    $this->error("✗ Gagal mengirim email ke [{$toDisplay}]: " . $e->getMessage());
                    Log::error("PICA Batch Notification Error [{$toDisplay}]: " . $e->getMessage());
                    $this->logSchedulerActivity('PICA', 'FAILED', $batchLabel, array_merge($logContext, ['error' => $e->getMessage()]));
                }
            }
        }

        $this->info("PICA Batch Digest Notification [{$batchLabel}] selesai. Total email terkirim: {$sentCount}");
        return self::SUCCESS;
    }

    /**
     * Hitung window jam ke belakang berdasarkan parameter atau waktu batch.
     */
    protected function resolveHoursWindow(string $batchLabel): float
    {
        if ($this->option('hours')) {
            return (float) $this->option('hours');
        }

        return match ($batchLabel) {
            '09:00' => 16.0, // Dari jam 17:00 kemarin
            '12:00' => 3.0,  // Dari jam 09:00
            '15:00' => 3.0,  // Dari jam 12:00
            '17:00' => 2.0,  // Dari jam 15:00
            default => 4.0,
        };
    }

    /**
     * Ambil data temuan PICA aktif dari database.
     */
    protected function fetchFindings(Carbon $since, bool $isForce)
    {
        try {
            $query = DB::table('pica_documents as p')
                ->leftJoin('area_locations as loc', 'p.location_id', '=', 'loc.id')
                ->leftJoin('area_managers as am', 'p.pja_id', '=', 'am.id')
                ->leftJoin('users as u', 'am.user_id', '=', 'u.id')
                ->select([
                    'p.id as pica_id',
                    'p.identity_id',
                    'p.source',
                    'p.type',
                    'p.non_compliance',
                    'p.corrective_action',
                    'p.target_settlement_date',
                    'p.status',
                    'p.location_id',
                    'loc.name as area_name',
                    'p.pja_id',
                    'u.name as pja_name',
                    'u.email as pja_email',
                ])
                ->where(function ($q) {
                    $q->whereIn('p.status', ['Open', 'Overdue', 'open', 'overdue'])
                      ->orWhereNull('p.status');
                })
                ->whereNull('p.settlement_date');

            // Jika tidak dipaksa dan opsi hours diberikan, persempit ke dokumen baru/diupdate
            if (!$isForce && $this->option('hours')) {
                $query->where(function ($q) use ($since) {
                    $q->where('p.created_at', '>=', $since)
                      ->orWhere('p.updated_at', '>=', $since);
                });
            }

            return $query->orderBy('loc.name')->orderBy('p.target_settlement_date')->get();
        } catch (\Throwable $e) {
            $this->error("Gagal mengambil data temuan PICA: " . $e->getMessage());
            Log::error("PICA Fetch Findings Error: " . $e->getMessage());
            return collect();
        }
    }

    /**
     * Data sample temuan PICA untuk pengujian tampilan email.
     */
    protected function getSampleFindings(?string $overrideEmail = null)
    {
        $email = $overrideEmail ?: 'demo.user21@example.com';

        return collect([
            (object) [
                'pica_id'                => 'pica-sample-01',
                'identity_id'            => 'PICA-2026-0341',
                'source'                 => 'Inspeksi Bulanan K3',
                'type'                   => 'Inspeksi',
                'non_compliance'         => 'Kerusakan guard railing pada area tangga akses lantai 2 workshop, berisiko jatuh dari ketinggian.',
                'corrective_action'      => 'Perbaikan struktur railing dan pemasangan barikade sementara.',
                'target_settlement_date' => now()->addDays(5)->format('Y-m-d'),
                'status'                 => 'Open',
                'location_id'            => 'loc-workshop-utama',
                'area_name'              => 'Workshop Utama',
                'pja_id'                 => 'pja-budi-santoso',
                'pja_name'               => 'Budi Santoso',
                'pja_email'              => $email,
            ],
            (object) [
                'pica_id'                => 'pica-sample-02',
                'identity_id'            => 'PICA-2026-0342',
                'source'                 => 'Monitoring Lingkungan Kerja',
                'type'                   => 'Monitoring',
                'non_compliance'         => 'Ceceran oli pelumas di lantai area perbaikan engine unit heavy equipment, licin dan berisiko mencemari lingkungan.',
                'corrective_action'      => 'Pembersihan ceceran dengan absorbent, periksa kebocoran wadah, dan update safety sign.',
                'target_settlement_date' => now()->addDays(6)->format('Y-m-d'),
                'status'                 => 'Open',
                'location_id'            => 'loc-workshop-utama',
                'area_name'              => 'Workshop Utama',
                'pja_id'                 => 'pja-budi-santoso',
                'pja_name'               => 'Budi Santoso',
                'pja_email'              => $email,
            ],
        ]);
    }
}
