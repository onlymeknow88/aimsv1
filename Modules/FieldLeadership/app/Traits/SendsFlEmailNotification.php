<?php

namespace Modules\FieldLeadership\App\Traits;

use App\Traits\SendsEmail;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

trait SendsFlEmailNotification
{
    use SendsEmail;

    protected const FL_CRS_ROLE_SLUGS = [
        'super_admin',
        'system_admin',
        'fls_admin',
        'field_leadership_crs',
        'evaluator_ohs',
        'evaluator_crs',
        'crs_reviewer',
    ];

    /**
     * Kirim notifikasi email Field Leadership secara otomatis ke aktor terkait
     * (PJA, Maker, Evaluator OHS Ops / CRS).
     *
     * @param object|string $flOrId
     * @param string $trigger
     * @param array $options
     * @return void
     */
    public function sendFlNotification($flOrId, string $trigger, array $options = []): void
    {
        try {
            $fl = is_object($flOrId) ? $flOrId : DB::table('field_leaderships')->where('id', $flOrId)->first();
            if (!$fl) {
                return;
            }

            $flId     = (string) ($fl->id ?? '');
            $flNumber = $fl->fl_number ?: ('FL-' . substr(str_replace('-', '', $flId), 0, 8));
            $type     = $fl->type ?? 'Observasi Lapangan';
            $date     = !empty($fl->date) ? Carbon::parse($fl->date)->translatedFormat('d M Y') : '-';

            // Resolve relasi Perusahaan
            $companyName = $fl->detail_company ?? '-';
            try {
                if (!empty($fl->company_id)) {
                    $comp = DB::table('companies')->where('id', $fl->company_id)->value('company_name');
                    if ($comp) $companyName = $comp;
                }
            } catch (\Throwable) {}

            // Resolve relasi Lokasi / Area
            $locationName = $fl->detail_location ?? '-';
            try {
                if (!empty($fl->area_location_id)) {
                    $loc = DB::table('area_locations')->where('id', $fl->area_location_id)->value('name');
                    if ($loc) $locationName = $loc;
                }
            } catch (\Throwable) {}

            // Resolve Pembuat / Maker
            $maker = null;
            try {
                $maker = method_exists($this, 'flMakerUser') ? $this->flMakerUser($fl->created_by ?? null) : null;
                if (!$maker && !empty($fl->created_by)) {
                    $maker = DB::table('users')->where('id', $fl->created_by)->first();
                    if (!$maker) {
                        $makerUserId = DB::table('employees')->where('id', $fl->created_by)->value('user_id');
                        if ($makerUserId) {
                            $maker = DB::table('users')->where('id', $makerUserId)->first();
                        }
                    }
                }
            } catch (\Throwable) {}
            $creatorName = $maker?->name ?? 'User AIMS';

            // Resolve PJA
            $pjaIdTarget = $options['pja_id'] ?? ($fl->pja_id_new ?? ($fl->pja_id ?? null));
            $pja = null;
            try {
                $pja = method_exists($this, 'flPjaUser') ? $this->flPjaUser($pjaIdTarget) : null;
                if (!$pja && !empty($pjaIdTarget)) {
                    $pja = DB::table('area_managers as am')
                        ->join('users as u', 'am.user_id', '=', 'u.id')
                        ->where('am.id', $pjaIdTarget)
                        ->select('u.*')
                        ->first();
                }
            } catch (\Throwable) {}
            $pjaName = $pja?->name ?? 'Penanggung Jawab Area (PJA)';

            // Resolve CRS Emails
            $crsEmails = [];
            try {
                $crsEmails = method_exists($this, 'getCrsEmails') ? $this->getCrsEmails() : [];
                if (empty($crsEmails)) {
                    $crsEmails = $this->getFlCrsEmails();
                }
            } catch (\Throwable) {}

            $recipients   = [];
            $ccCandidates = [];
            $title        = 'Pemberitahuan Observasi Field Leadership';
            $subject      = "AIMS - Field Leadership - Notifikasi [{$flNumber}]";
            $message      = 'Berikut adalah rincian informasi dan status terkini observasi Field Leadership:';
            $status       = $fl->status ?? 'Open';
            $notes        = $options['notes'] ?? ($options['comment'] ?? ($options['reason'] ?? null));

            switch ($trigger) {
                case 'submit_pja':
                    $recipients = !empty($pja?->email) ? [$pja->email] : [];
                    $title      = 'Penugasan Review Observasi Field Leadership';
                    $subject    = "AIMS - Field Leadership - Penugasan Review PJA [{$flNumber}]";
                    $message    = "Halo {$pjaName},\n\nSebuah observasi Field Leadership baru telah dikirimkan dan membutuhkan review Anda sebagai Penanggung Jawab Area (PJA).";
                    $status     = 'On Review PJA';
                    break;

                case 'submit_crs':
                    $recipients = $crsEmails;
                    $title      = 'Penugasan Tindak Lanjut Observasi Field Leadership';
                    $subject    = "AIMS - Field Leadership - Penugasan Tindak Lanjut Evaluator OHS Ops [{$flNumber}]";
                    $message    = "Halo Tim Evaluator OHS Ops,\n\nSebuah observasi Field Leadership telah diteruskan untuk diverifikasi dan ditindaklanjuti.";
                    $status     = $fl->status ?? 'On Review CRS';
                    break;

                case 'pja_approve_closed':
                    $recipients   = !empty($maker?->email) ? [$maker->email] : [];
                    $ccCandidates = (array) $crsEmails;
                    $title        = 'Observasi Field Leadership Selesai (Closed)';
                    $subject      = "AIMS - Field Leadership - Observasi Selesai [{$flNumber}]";
                    $message      = "PJA telah menyetujui observasi Field Leadership (temuan murni positif) dan observasi dinyatakan selesai (Case Closed).";
                    $status       = 'Closed';
                    break;

                case 'pja_approve_open':
                    $recipients   = !empty($maker?->email) ? [$maker->email] : [];
                    $ccCandidates = (array) $crsEmails;
                    $title        = 'PJA Menyetujui Temuan Observasi Field Leadership';
                    $subject      = "AIMS - Field Leadership - PJA Menyetujui Temuan [{$flNumber}]";
                    $message      = "PJA telah menyetujui temuan risiko dan dokumen perbaikan PICA telah diterbitkan.";
                    $status       = 'Open';
                    break;

                case 'pja_reject':
                    $recipients = $crsEmails;
                    $title      = 'Penolakan Review PJA Observasi Field Leadership';
                    $subject    = "AIMS - Field Leadership - PJA Menolak Temuan [{$flNumber}]";
                    $message    = "PJA menyatakan area observasi tidak sesuai dan mengembalikan dokumen ke Evaluator OHS Ops untuk evaluasi/reassign PJA.";
                    $status     = 'On Review CRS';
                    $notes      = $notes ?: ($fl->pja_change_reason ?? 'Area tidak sesuai');
                    break;

                case 'crs_approve_closed':
                    $recipients = !empty($maker?->email) ? [$maker->email] : [];
                    $title      = 'Observasi Field Leadership Selesai Diverifikasi (Closed)';
                    $subject    = "AIMS - Field Leadership - Observasi Selesai (Closed) [{$flNumber}]";
                    $message    = "Evaluator OHS Ops telah memverifikasi perbaikan dan observasi Field Leadership resmi ditutup (Case Closed).";
                    $status     = 'Closed';
                    break;

                case 'crs_reject':
                    $recipients = !empty($pja?->email) ? [$pja->email] : [];
                    $title      = 'Verifikasi Perbaikan Field Leadership Ditolak';
                    $subject    = "AIMS - Field Leadership - Verifikasi Perbaikan Ditolak [{$flNumber}]";
                    $message    = "Verifikasi perbaikan ditolak oleh Evaluator OHS Ops dan dikembalikan ke PJA untuk perbaikan ulang.";
                    $status     = 'On Review PJA';
                    break;

                case 'crs_reassign_pja':
                    $recipients = !empty($pja?->email) ? [$pja->email] : [];
                    $title      = 'Penunjukan PJA Baru Observasi Field Leadership';
                    $subject    = "AIMS - Field Leadership - Penugasan PJA Baru [{$flNumber}]";
                    $message    = "Halo {$pjaName},\n\nAnda telah ditunjuk oleh Evaluator OHS Ops sebagai Penanggung Jawab Area (PJA) baru untuk observasi Field Leadership berikut.";
                    $status     = 'On Review PJA';
                    break;

                case 'crs_not_followed_up':
                    $recipients = !empty($maker?->email) ? [$maker->email] : [];
                    $title      = 'Observasi Field Leadership Tidak Ditindaklanjuti';
                    $subject    = "AIMS - Field Leadership - Observasi Tidak Ditindaklanjuti [{$flNumber}]";
                    $message    = "Observasi Field Leadership yang Anda laporkan telah diputuskan oleh Evaluator OHS Ops untuk tidak ditindaklanjuti.";
                    $status     = 'Not Followed Up';
                    break;

                case 'return_maker':
                    $recipients = !empty($maker?->email) ? [$maker->email] : [];
                    $title      = 'Observasi Field Leadership Dikembalikan ke Maker';
                    $subject    = "AIMS - Field Leadership - Observasi Dikembalikan ke Maker [{$flNumber}]";
                    $message    = "Observasi Field Leadership yang Anda laporkan telah dikembalikan untuk direvisi.";
                    $status     = $fl->status ?? 'Open';
                    break;

                case 'return_pja':
                    $recipients = !empty($pja?->email) ? [$pja->email] : [];
                    $title      = 'Review Observasi Field Leadership Dikembalikan';
                    $subject    = "AIMS - Field Leadership - Review Dikembalikan [{$flNumber}]";
                    $message    = "Review observasi Field Leadership berikut dikembalikan untuk dievaluasi ulang.";
                    $status     = 'On Review PJA';
                    break;
            }

            // Override recipient bila dispesifikasikan (misal saat testing)
            if (!empty($options['recipient'])) {
                $recipients = is_array($options['recipient']) ? $options['recipient'] : [$options['recipient']];
            }

            $recipients = $this->normalizeEmailRecipients($recipients);
            if (empty($recipients)) {
                return;
            }

            if (!empty($options['cc'])) {
                $ccCandidates = array_merge($ccCandidates, (array) $options['cc']);
            }

            $ccEmails = $this->normalizeEmailRecipients($ccCandidates);
            $ccEmails = array_values(array_diff($ccEmails, $recipients));

            try {
                $actionUrl = route('fls.field-leadership');
            } catch (\Throwable) {
                $actionUrl = url('/field-leadership');
            }

            $pjaDate    = !empty($fl->pja_reviewed_at) ? Carbon::parse($fl->pja_reviewed_at)->translatedFormat('d M Y') : null;
            $closedDate = !empty($fl->closed_at) ? Carbon::parse($fl->closed_at)->translatedFormat('d M Y') : null;

            $mailData = [
                'subject'      => $subject,
                'title'        => $title,
                'message_body' => $message,
                'fl_number'    => $flNumber,
                'type'         => $type,
                'date'         => $date,
                'pja_date'     => $pjaDate,
                'closed_date'  => $closedDate,
                'company'      => $companyName,
                'location'     => $locationName,
                'pja_name'     => $pjaName,
                'creator'      => $creatorName,
                'status'       => $status,
                'notes'        => $notes,
                'action_url'   => $actionUrl,
                'action_text'  => 'Buka Dokumen di AIMS',
            ];

            $html = view('emails.field_leadership', $mailData)->render();
            $this->sendSimpleEmail($recipients, $subject, $html, true, $ccEmails);

            Log::info("FL Notification Sent [{$trigger}]", [
                'to' => $recipients,
                'cc' => $ccEmails,
            ]);

        } catch (\Throwable $e) {
            Log::error("FL Notification Error [{$trigger}]: " . $e->getMessage());
        }
    }

    /**
     * Ambil daftar email unik & ter-normalisasi untuk seluruh role CRS/Evaluator/Admin aktif pada modul Field Leadership.
     *
     * @return array<string>
     */
    protected function getFlCrsEmails(): array
    {
        return $this->normalizeEmailRecipients(
            $this->getFlModuleEmailsByRoles(self::FL_CRS_ROLE_SLUGS)
        );
    }

    /**
     * Ambil daftar email user aktif berdasarkan role pada modul field-leadership.
     *
     * @param array<string> $roleSlugs
     * @return array<string>
     */
    protected function getFlModuleEmailsByRoles(array $roleSlugs): array
    {
        return DB::table('users as u')
            ->join('aims_user_roles as ur', 'u.id', '=', 'ur.user_id')
            ->join('aims_roles as r', 'ur.role_id', '=', 'r.id')
            ->join('aims_modules as m', 'r.module_id', '=', 'm.id')
            ->where('m.slug', 'field-leadership')
            ->whereIn('r.slug', $roleSlugs)
            ->where('u.is_active', 1)
            ->whereNull('u.deleted_at')
            ->whereNotNull('u.email')
            ->pluck('u.email')
            ->toArray();
    }
}
