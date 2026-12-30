<?php

namespace App\Console\Commands;

use App\Traits\LogsSchedulerNotification;
use App\Traits\SendsEmail;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotifyFieldLeadershipBatchCommand extends Command
{
    use SendsEmail, LogsSchedulerNotification;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fl:notify-batch
                            {--batch= : Label waktu batch misal 09:00, 12:00, 15:00, 17:00}
                            {--hours= : Window jam ke belakang untuk mendeteksi temuan baru}
                            {--pja= : Target email PJA tertentu / override (pisahkan koma untuk multiple)}
                            {--sample : Gunakan data sample rekap temuan (PTO, TTT, HR) untuk pengujian tampilan}
                            {--force : Paksa kirim meskipun tidak ada temuan baru dalam periode batch}
                            {--dry-run : Uji coba tanpa mengirim email sebenarnya}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim rekap email batch notifikasi temuan Field Leadership (PTO, TTT, HR) secara terjadwal ke PJA terkait';

    /**
     * Mapping tipe ke singkatan resmi.
     */
    protected array $typeAbbrMap = [
        'planned task observation' => 'PTO',
        'plan task observation'    => 'PTO',
        'pto'                      => 'PTO',
        'take time talk'           => 'TTT',
        'ttt'                      => 'TTT',
        'hazard report'            => 'HR',
        'hr'                       => 'HR',
    ];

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

        // Hitung window jam ke belakang
        $hours = $this->resolveHoursWindow($batchLabel);
        $since = now()->subHours($hours);

        $this->info("Menjalankan Field Leadership Batch Digest [{$batchLabel}]...");
        $this->line("Window deteksi: sejak {$since->toDateTimeString()} ({$hours} jam terakhir)");

        if ($isSample) {
            $this->info("Mode sample aktif: menggunakan data rekap sampel temuan (PTO, TTT, HR)...");
            $records = $this->getSampleFindings();
        } else {
            // Ambil data temuan riil
            $records = $this->fetchFindings($since, $isForce);
        }

        if ($records->isEmpty()) {
            if ($isForce) {
                // Buat mock sample findings bila dipaksa kirim tapi DB kosong
                $this->warn('Tidak ada data temuan di database. Menggunakan sample temuan untuk pengujian (--force)...');
                $records = $this->getSampleFindings();
            } else {
                $this->info("Tidak ada temuan baru dalam batch {$batchLabel}. Pengiriman email dilewati (zero spam).");
                $this->logSchedulerActivity('FIELD_LEADERSHIP', 'SKIPPED', $batchLabel, [
                    'reason' => 'Tidak ada temuan baru (zero spam)',
                ]);
                return self::SUCCESS;
            }
        }

        // Kelompokkan berdasarkan PJA dan Area
        $grouped = $records->groupBy(function ($item) {
            $pjaKey  = $item->pja_id ?? 'default_pja';
            $areaKey = $item->area_location_id ?? 'default_area';
            return "{$pjaKey}_{$areaKey}";
        });

        $this->info("Ditemukan {$records->count()} temuan terbagi dalam {$grouped->count()} grup PJA/Area.");

        $sentCount = 0;

        foreach ($grouped as $groupKey => $findingsGroup) {
            $first = $findingsGroup->first();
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

            // Kumpulkan tipe unik dan singkatan untuk subjek
            $typesAbbr = [];
            foreach ($findingsGroup as $f) {
                $typeKey = strtolower(trim($f->fl_type ?? ''));
                $abbr = 'FL';
                if (str_contains($typeKey, 'pto') || str_contains($typeKey, 'plan')) {
                    $abbr = 'PTO';
                } elseif (str_contains($typeKey, 'ttt') || str_contains($typeKey, 'take')) {
                    $abbr = 'TTT';
                } elseif (str_contains($typeKey, 'hazard') || str_contains($typeKey, 'hr')) {
                    $abbr = 'HR';
                } else {
                    $abbr = strtoupper(substr($f->fl_type ?? 'OBS', 0, 3));
                }

                if (!in_array($abbr, $typesAbbr)) {
                    $typesAbbr[] = $abbr;
                }
            }
            $typesSubjectStr = !empty($typesAbbr) ? implode(', ', $typesAbbr) : 'PTO, TTT, HR';
            $subject = "AIMS - Field Leadership - [Batch {$batchLabel}] Rekap Temuan {$typesSubjectStr} - Area {$areaName}";

            // Susun item temuan
            $itemsData = [];
            foreach ($findingsGroup as $item) {
                $typeKey = strtolower(trim($item->fl_type ?? ''));
                $typeDisplay = match ($typeKey) {
                    'planned task observation', 'plan task observation', 'pto' => 'Plan Task Observation (PTO)',
                    'take time talk', 'ttt'                                     => 'Take Time Talk (TTT)',
                    'hazard report', 'hr'                                        => 'Hazard Report (HR)',
                    default                                                     => $item->fl_type ?: 'Observasi'
                };

                $catParts = array_filter([$item->category_name ?? null, $item->kta_tta_name ?? null]);
                $categoryDisplay = !empty($catParts) ? implode(' & ', array_unique($catParts)) : 'Kondisi / Tindakan';

                $dueDateDisplay = '-';
                if (!empty($item->due_date)) {
                    try {
                        $dueDateDisplay = Carbon::parse($item->due_date)->translatedFormat('d M Y');
                    } catch (\Throwable) {
                        $dueDateDisplay = (string) $item->due_date;
                    }
                }

                $itemsData[] = [
                    'fl_number' => $item->fl_number ?: ('FL-' . substr(str_replace('-', '', (string)$item->fl_id), 0, 8)),
                    'type'      => $typeDisplay,
                    'category'  => $categoryDisplay,
                    'condition' => $item->risk_condition ?: 'Kondisi observasi lapangan',
                    'due_date'  => $dueDateDisplay,
                ];
            }

            $mailData = [
                'batch_time'  => $batchLabel,
                'pja_name'    => $pjaName,
                'area_name'   => $areaName,
                'findings'    => $itemsData,
                'action_url'  => url('/field-leadership'),
                'action_text' => 'Buka Dokumen di AIMS',
            ];

            $html = view('emails.field_leadership_batch_digest', $mailData)->render();
            $toDisplay = implode('; ', $recipients);

            $logContext = [
                'batch'          => $batchLabel,
                'to'             => $recipients,
                'pja_name'       => $pjaName,
                'area_name'      => $areaName,
                'subject'        => $subject,
                'findings_count' => count($itemsData),
                'fl_numbers'     => array_column($itemsData, 'fl_number'),
            ];

            if ($isDryRun) {
                $this->info("[DRY-RUN] Email gabungan siap dikirim via Azure Email Service ke To: [{$toDisplay}]");
                $this->line("   Subjek: {$subject}");
                $this->line("   Jumlah temuan: " . count($itemsData));
                Log::info('FL Batch Notification [DRY-RUN]', $logContext);
                $this->logSchedulerActivity('FIELD_LEADERSHIP', 'DRY-RUN', $batchLabel, $logContext);
            } else {
                try {
                    $result = $this->sendSimpleEmail($recipients, $subject, $html, true);
                    if (!empty($result['success'])) {
                        $this->info("✓ Berhasil mengirim 1 email batch digest via Azure Email Service ke To: [{$toDisplay}] [{$subject}]");
                        Log::info('FL Batch Notification Sent', $logContext);
                        $this->logSchedulerActivity('FIELD_LEADERSHIP', 'SENT', $batchLabel, $logContext);
                        $sentCount++;
                    } else {
                        $errMsg = $result['message'] ?? 'Unknown Azure Email Service error';
                        $this->error("✗ Gagal mengirim email via Azure Email Service ke [{$toDisplay}]: {$errMsg}");
                        Log::error("FL Batch Notification Azure Error [{$toDisplay}]: {$errMsg}");
                        $this->logSchedulerActivity('FIELD_LEADERSHIP', 'FAILED', $batchLabel, array_merge($logContext, ['error' => $errMsg]));
                    }
                } catch (\Throwable $e) {
                    $this->error("✗ Gagal mengirim email via Azure Email Service ke [{$toDisplay}]: " . $e->getMessage());
                    Log::error("FL Batch Notification Error [{$toDisplay}]: " . $e->getMessage());
                    $this->logSchedulerActivity('FIELD_LEADERSHIP', 'FAILED', $batchLabel, array_merge($logContext, ['error' => $e->getMessage()]));
                }
            }
        }

        $this->info("Field Leadership Batch Digest [{$batchLabel}] selesai. Total email terkirim: {$sentCount}");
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
     * Ambil data temuan dari database.
     */
    protected function fetchFindings(Carbon $since, bool $isForce)
    {
        try {
            $query = DB::table('field_leaderships as fl')
                ->join('field_leadership_risks as flr', 'fl.id', '=', 'flr.fl_id')
                ->leftJoin('field_leadership_categories as flc', 'flr.category_id', '=', 'flc.id')
                ->leftJoin('field_leadership_kta_and_ttas as fl_kta', 'flr.type_id', '=', 'fl_kta.id')
                ->leftJoin('area_locations as loc', 'fl.area_location_id', '=', 'loc.id')
                ->leftJoin('area_managers as am', DB::raw('COALESCE(fl.pja_id_new, fl.pja_id)'), '=', 'am.id')
                ->leftJoin('users as u', 'am.user_id', '=', 'u.id')
                ->where('fl.status', 'On Review PJA')
                ->whereNull('am.deleted_at')
                ->whereNull('u.deleted_at')
                ->select([
                    'fl.id as fl_id',
                    'fl.fl_number',
                    'fl.type as fl_type',
                    'fl.date as fl_date',
                    'fl.status as fl_status',
                    'fl.area_location_id',
                    'loc.name as area_name',
                    DB::raw('COALESCE(fl.pja_id_new, fl.pja_id) as pja_id'),
                    'u.name as pja_name',
                    'u.email as pja_email',
                    'flr.id as risk_id',
                    'flr.risk_condition',
                    'flr.repair_action',
                    'flr.due_date',
                    'flr.status as risk_status',
                    'flr.created_at as risk_created_at',
                    'fl.created_at as fl_created_at',
                    'flc.name as category_name',
                    'fl_kta.name as kta_tta_name',
                ]);

            if (!$isForce) {
                $query->where(function ($q) use ($since) {
                    $q->where('fl.created_at', '>=', $since)
                      ->orWhere('fl.updated_at', '>=', $since)
                      ->orWhere('flr.created_at', '>=', $since);
                });
            }

            return $query->orderBy('fl.created_at', 'desc')->get();
        } catch (\Throwable $e) {
            Log::warning("Gagal query database field_leaderships: " . $e->getMessage());
            return collect();
        }
    }

    /**
     * Data mock sampel untuk fallback saat testing atau database kosong (--force).
     */
    protected function getSampleFindings()
    {
        return collect([
            (object) [
                'fl_id'             => 'sample-fl-1',
                'fl_number'         => 'FL-2026-0412',
                'fl_type'           => 'Plan Task Observation (PTO)',
                'area_location_id'  => 'sample-area-1',
                'area_name'         => 'Hauling Road KM 15',
                'pja_id'            => 'sample-pja-1',
                'pja_name'          => 'Ahmad Fauzi',
                'pja_email'         => 'demo.user20@example.com',
                'risk_condition'    => 'Operator excavator tidak mengenakan seatbelt saat beroperasi di area loading point.',
                'category_name'     => 'Tindakan Tidak Aman (TTA)',
                'kta_tta_name'      => 'Kesesuaian Prosedur',
                'due_date'          => '2026-11-22',
            ],
            (object) [
                'fl_id'             => 'sample-fl-2',
                'fl_number'         => 'FL-2026-0413',
                'fl_type'           => 'Take Time Talk (TTT)',
                'area_location_id'  => 'sample-area-1',
                'area_name'         => 'Hauling Road KM 15',
                'pja_id'            => 'sample-pja-1',
                'pja_name'          => 'Ahmad Fauzi',
                'pja_email'         => 'demo.user20@example.com',
                'risk_condition'    => 'Penerangan terbatas di jalur persimpangan area dumping saat shift malam.',
                'category_name'     => 'Kondisi Tidak Aman (KTA)',
                'kta_tta_name'      => null,
                'due_date'          => '2026-11-23',
            ],
            (object) [
                'fl_id'             => 'sample-fl-3',
                'fl_number'         => 'FL-2026-0414',
                'fl_type'           => 'Hazard Report (HR)',
                'area_location_id'  => 'sample-area-1',
                'area_name'         => 'Hauling Road KM 15',
                'pja_id'            => 'sample-pja-1',
                'pja_name'          => 'Ahmad Fauzi',
                'pja_email'         => 'demo.user20@example.com',
                'risk_condition'    => 'Terdapat lubang (pothole) cukup dalam di bahu jalan hauling KM 15.2 yang membahayakan unit sarana.',
                'category_name'     => 'Kondisi Tidak Aman (KTA)',
                'kta_tta_name'      => null,
                'due_date'          => '2026-11-22',
            ],
        ]);
    }
}
