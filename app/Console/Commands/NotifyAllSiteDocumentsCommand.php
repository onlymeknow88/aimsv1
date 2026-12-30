<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Traits\SendsEmail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Modules\DocumentSystem\Entities\Document;

class NotifyAllSiteDocumentsCommand extends Command
{
    use SendsEmail;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'documents:notify-all-site 
                            {--days=4 : Rentang hari ke belakang untuk dokumen baru/terupdate} 
                            {--force : Paksa kirim email meskipun tidak ada dokumen baru} 
                            {--dry-run : Uji coba tanpa mengirim email sebenarnya}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim notifikasi jadwal seminggu 2x rangkuman dokumen terbaru dan terupdate ke grup allsiteuser';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $days = (int) ($this->option('days') ?: 4);
        $since = now()->subDays($days);
        $isDryRun = (bool) $this->option('dry-run');
        $isForce = (bool) $this->option('force');

        $this->info("Mencari dokumen aktif terbaru & terupdate sejak {$since->toDateTimeString()} ({$days} hari terakhir)...");

        // Ambil dokumen aktif (status 5) yang dibuat atau diperbarui dalam window waktu
        $documents = Document::with(['company', 'businessProcess', 'department', 'owner'])
            ->where('status', Document::ACTIVE)
            ->where('is_obsolate', false)
            ->where(function ($q) use ($since) {
                $q->where('updated_at', '>=', $since)
                  ->orWhere('created_at', '>=', $since)
                  ->orWhere('doc_created', '>=', $since->toDateString());
            })
            ->orderBy('updated_at', 'desc')
            ->get();

        $newDocuments = $documents->filter(function ($doc) {
            return (int) ($doc->revision ?? 0) === 0;
        })->values();

        $updatedDocuments = $documents->filter(function ($doc) {
            return (int) ($doc->revision ?? 0) > 0;
        })->values();

        $totalNew = $newDocuments->count();
        $totalUpdated = $updatedDocuments->count();

        $this->info("Ditemukan: {$totalNew} dokumen baru, {$totalUpdated} dokumen terupdate.");

        if ($totalNew === 0 && $totalUpdated === 0 && !$isForce) {
            $this->info('Tidak ada dokumen baru maupun terupdate dalam periode ini. Pengiriman dilewati.');
            return self::SUCCESS;
        }

        // Tentukan penerima allsiteuser (To & BCC)
        $bccRecipients = $this->resolveAllSiteBccRecipients();
        $toRecipients  = $this->resolveAllSiteToRecipients();

        if (empty($bccRecipients) && empty($toRecipients)) {
            $this->warn('Penerima allsiteuser tidak ditemukan atau kosong.');
            return self::FAILURE;
        }

        $bccList = !empty($bccRecipients) ? $this->normalizeEmailRecipients($bccRecipients) : [];
        $recipientCount = !empty($bccList) ? count($bccList) : (is_array($toRecipients) ? count($toRecipients) : 1);
        $this->info("Menyiapkan broadcast ke grup allsiteuser ({$recipientCount} penerima)...");

        $subject = 'AIMS - Pembaruan Dokumen Terkini - ' . $totalNew . ' Baru, ' . $totalUpdated . ' Terupdate';
        $broadcastDate = now()->translatedFormat('l, d F Y');

        if ($isDryRun) {
            $this->info('[DRY-RUN] Email tidak dikirim.');
            $this->line("Subjek: {$subject}");
            $this->line("To: " . (is_array($toRecipients) ? implode(', ', array_slice($toRecipients, 0, 5)) . '...' : $toRecipients));
            if (!empty($bccList)) {
                $this->line("BCC: " . implode(', ', $bccList));
            }
            return self::SUCCESS;
        }

        try {
            $htmlBody = view('documentsystem::email_templates.document_allsite_digest', [
                'newDocuments'     => $newDocuments,
                'updatedDocuments' => $updatedDocuments,
                'broadcastDate'    => $broadcastDate,
            ])->render();

            if (!empty($bccList)) {
                $toString = is_array($toRecipients) ? implode(';', $toRecipients) : $toRecipients;
                $result = $this->sendSimpleEmail(
                    recipients:  $toString,
                    subject:     $subject,
                    body:        $htmlBody,
                    isHtml:      true,
                    cc:          null,
                    bcc:         $bccList,
                    attachments: [],
                    configId:    3
                );
            } else {
                $recipientString = is_array($toRecipients) ? implode(';', $toRecipients) : $toRecipients;
                $result = $this->sendEmailAuto(
                    $recipientString,
                    $subject,
                    $htmlBody
                );
            }

            if (!($result['success'] ?? false)) {
                Log::error('Gagal mengirim broadcast dokumen allsiteuser: ' . ($result['message'] ?? 'Unknown error'));
                $this->error('Gagal mengirim email: ' . ($result['message'] ?? 'Unknown error'));
                return self::FAILURE;
            }

            Log::info("Broadcast digest dokumen allsiteuser berhasil dikirim ({$totalNew} baru, {$totalUpdated} terupdate).");
            $this->info('Broadcast notifikasi allsiteuser berhasil dikirim.');
            return self::SUCCESS;
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim broadcast dokumen allsiteuser: ' . $e->getMessage());
            $this->error('Gagal mengirim email: ' . $e->getMessage());
            return self::FAILURE;
        }
    }

    /**
     * Resolusi email BCC allsiteuser dari app_settings / env / config
     */
    protected function resolveAllSiteBccRecipients()
    {
        // 1. Cek setting app_settings 'doc_allsiteuser_bcc_email'
        $settingBcc = setting('doc_allsiteuser_bcc_email');
        if (!empty($settingBcc)) {
            return $settingBcc;
        }

        // 2. Cek environment/config
        $envBcc = env('DOC_ALLSITEUSER_BCC_EMAIL') ?: config('documentsystem.allsiteuser_bcc_email');
        if (!empty($envBcc)) {
            return $envBcc;
        }

        return null;
    }

    /**
     * Resolusi email To allsiteuser dari app_settings / env / config + role approval_dc_ims
     */
    protected function resolveAllSiteToRecipients()
    {
        $toEmails = [];

        // 1. Cek setting app_settings 'doc_allsiteuser_to_email'
        $settingTo = setting('doc_allsiteuser_to_email');
        if (!empty($settingTo)) {
            $toEmails = array_merge($toEmails, $this->normalizeEmailRecipients($settingTo));
        } else {
            $envTo = env('DOC_ALLSITEUSER_TO_EMAIL') ?: env('DOC_ALLSITEUSER_EMAIL') ?: config('documentsystem.allsiteuser_to_email');
            if (!empty($envTo)) {
                $toEmails = array_merge($toEmails, $this->normalizeEmailRecipients($envTo));
            } else {
                $toEmails[] = 'demo.user19@example.com';
            }
        }

        // 2. Tambahkan seluruh user aktif dengan role approval_dc_ims pada modul document-system
        $dcImsEmails = User::query()
            ->where('is_active', true)
            ->whereHas('documentRoles', function ($q) {
                $q->where('slug', 'approval_dc_ims')
                  ->whereHas('module', function ($mq) {
                      $mq->where('slug', 'document-system');
                  });
            })
            ->pluck('email')
            ->filter()
            ->map(fn ($email) => strtolower(trim($email)))
            ->unique()
            ->values()
            ->all();

        $toEmails = array_merge($toEmails, $dcImsEmails);
        $toEmails = array_values(array_unique(array_filter($toEmails)));

        if (!empty($toEmails)) {
            return $toEmails;
        }

        // Fallback jika kosong: seluruh user aktif yang memiliki email terdaftar
        return User::whereNotNull('email')
            ->where('email', 'like', '%@%')
            ->pluck('email')
            ->map(fn($e) => strtolower(trim($e)))
            ->filter(fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Legacy helper tetap dipertahankan untuk kompatibilitas
     */
    protected function resolveAllSiteRecipients()
    {
        return $this->resolveAllSiteToRecipients();
    }
}
