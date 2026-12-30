<?php

namespace Modules\Audit\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AuditBaseApiController extends Controller
{
    use \App\Traits\SendsEmail;
    const STATUS_DRAFT = 'Draft';
    const STATUS_ON_PROGRESS = 'On Progress';
    const STATUS_NEED_REVIEW = 'Need Review';
    const STATUS_IN_REVIEW = 'In Review';
    const STATUS_APPROVED = 'Approved';
    const STATUS_REJECTED = 'Rejected';
    const STATUS_ON_GOING = 'ON_GOING';
    const SUBMITTED = 'Submitted';

    const CATEGORIES = ['SMKP', 'SMK3', 'ISO45001', 'ISO9001', 'ISO14001'];

    protected function generateAuditNumber(string $category, ?string $companyId): string
    {
        $company = $companyId ? \App\Models\Company::find($companyId) : null;
        $code = $company?->document_code ?? 'XXX';
        $prefix = strtoupper($category) . '-' . $code . '-' . date('Y') . '-';
        $count = \Modules\Audit\Entities\Audit::where('audit_number', 'like', $prefix . '%')->count();
        do {
            $count++;
            $number = $prefix . str_pad((string) $count, 6, '0', STR_PAD_LEFT);
        } while (\Modules\Audit\Entities\Audit::where('audit_number', $number)->exists());
        return $number;
    }

    protected function uploadAuditFile($file, string $auditId, string $folder): array
    {
        $originalName = $file->getClientOriginalName();
        $size = $this->formatFileSize($file->getSize());
        $path = 'audit/' . $auditId . '/' . $folder;
        $uploadResult = uploadToBlobStorage($originalName, $file->getRealPath(), $path);

        return [
            'original_name' => $originalName,
            'url' => $uploadResult['fileBlobPathName'] ?? ($path . '/' . $originalName),
            'blob_url' => $uploadResult['fileBlobUrl'] ?? null,
            'size' => $size,
        ];
    }

    protected function previewBlob(string $filePath, int $minutes = 60)
    {
        $sas = GetBlobSasUri('aims-cntr', $filePath, $minutes);
        $url = is_array($sas) ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? null) : $sas;
        if (!$url) abort(404, 'File tidak dapat diakses.');
        $contents = @file_get_contents($url);
        if ($contents === false) abort(404, 'File tidak dapat diakses.');
        $ext = strtolower(pathinfo(basename($filePath), PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'pdf' => 'application/pdf',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            default => 'application/octet-stream',
        };

        return response($contents, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . addslashes(basename($filePath)) . '"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    protected function downloadBlob(string $filePath, int $minutes = 60)
    {
        $sas = GetBlobSasUri('aims-cntr', $filePath, $minutes);
        $url = is_array($sas) ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? null) : $sas;
        if ($url) return redirect($url);
        abort(404, 'File tidak ditemukan.');
    }

    protected function calculateMandays(int $manPower, string $severityId, int $auditorCount, int $adjustment, bool $certifiedReduction = false): array
    {
        $manDays = \Modules\Audit\Entities\AuditManDays::where('minimum_people', '<=', $manPower)
            ->where('maximum_people', '>=', $manPower)
            ->whereHas('severities', fn($q) => $q->where('audit_risk_severities.id', $severityId))
            ->with(['severities' => fn($q) => $q->where('audit_risk_severities.id', $severityId)])
            ->firstOrFail();
        $total = (float) $manDays->severities[0]->pivot->value;
        // Lampiran II Surat DJMB B-6450: Total = Dasar + Penyesuaian (+1 hari
        // per kondisi Ya, maksimal 10% dari total waktu tabel referensi);
        // tersertifikasi SMKP sebelumnya -> pengurangan hingga 10%.
        // Hari Pelaksanaan = Total / Jumlah Auditor; Tahap I maks 10% dan
        // Tahap II min 90% dari Total.
        $cap = round($total * 0.1, 1);
        $add = min(max(0, $adjustment), $cap);
        $reduce = $certifiedReduction ? $cap : 0;
        $factor = round($add - $reduce, 1);
        $final = max(0, $total + $factor);
        $days = $auditorCount > 0 ? $final / $auditorCount : 0;

        return [
            'mandays_id' => $manDays->id,
            'mandays_label' => $manDays->minimum_people . '-' . $manDays->maximum_people . ' orang',
            'severity' => $manDays->severities[0]->name,
            'mandays' => $total,
            'adjustment_added' => $add,
            'adjustment_reduced' => $reduce,
            'adjustment_factor' => $factor,
            'adjustment_cap' => $cap,
            'final' => $final,
            'days' => $days,
            'first_step' => round(10 / 100 * $final, 1),
            'second_step' => round(90 / 100 * $final, 1),
        ];
    }

    protected function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024) return round($bytes / 1024, 2) . ' KB';
        return $bytes . ' B';
    }

    protected function newUuid(): string
    {
        return (string) Str::uuid();
    }

    /**
     * FIX-021 UAT — visibilitas mitra kerja vs AMI.
     *
     * Aturan (berlapis):
     *  1. super_admin/system_admin global tanpa role modul (unscoped) -> semua.
     *  2. Pemegang role modul audit_admin / audit_lead_auditor / audit_auditor
     *     (tim AMI) -> semua, di mana pun employeenya tercatat.
     *  3. Sisanya (auditee viewer dkk): bila terhubung employee pada
     *     perusahaan non-INTERNAL (perbandingan case-insensitive) -> hanya
     *     audit perusahaannya; bila di INTERNAL / tanpa employee -> semua.
     *
     * @return string[]|null daftar company_id yang boleh dilihat, atau null = semua.
     */
    protected function visibleCompanyIds(): ?array
    {
        $uid = auth()->id();
        if (!$uid) return [];
        $user = auth()->user();
        if ($user && method_exists($user, 'isSystemAdmin') && method_exists($user, 'isScopedByModuleRoles')) {
            if ($user->isSystemAdmin() && !$user->isScopedByModuleRoles()) return null;
        } elseif ($user && in_array($user->role ?? null, ['super_admin', 'system_admin'], true)) {
            return null;
        }
        $roleSlugs = DB::table('aims_user_roles as ur')
            ->join('aims_roles as r', 'r.id', '=', 'ur.role_id')
            ->join('aims_modules as m', 'm.id', '=', 'r.module_id')
            ->where('ur.user_id', $uid)
            ->where('m.slug', 'audit')
            ->pluck('r.slug');
        $amiRoles = ['audit_admin', 'audit_lead_auditor', 'audit_auditor', 'system_admin', 'super_admin'];
        if ($roleSlugs->intersect($amiRoles)->isNotEmpty()) return null;

        $companyId = DB::table('employees')->where('user_id', $uid)->value('company_id');
        if (!$companyId) return null;
        $type = DB::table('companies')->where('id', $companyId)->value('type');
        if (strtoupper(trim((string) $type)) === 'INTERNAL') return null;
        return [$companyId];
    }

    protected function scopeAudits($query, string $table = 'audits')
    {
        if (is_array($ids = $this->visibleCompanyIds())) {
            $query->whereIn("{$table}.company_id", $ids);
        }
        return $query;
    }

    /** 403 bila audit di luar cakupan user. Kembalikan response atau null. */
    protected function denyOutOfScope(string $auditId)
    {
        $scope = $this->visibleCompanyIds();
        if ($scope === null) return null;
        $cid = DB::table('audits')->where('id', $auditId)->value('company_id');
        if (!in_array($cid, $scope, true)) {
            return \App\Helpers\ResponseFormatter::error('Anda tidak berhak mengakses audit ini.', 403);
        }
        return null;
    }

    /**
     * FIX-021 UAT — daftar email penerima notifikasi audit:
     * evaluator (user), anggota tim (cocok nama -> user), pembuat audit.
     */
    protected function auditNotifyRecipients(string $auditId): array
    {
        $db = DB::class;
        $emails = [];

        $evalIds = DB::table('audit_evaluators')->where('audit_id', $auditId)->pluck('user_id');
        if ($evalIds->isNotEmpty()) {
            $emails = array_merge($emails, DB::table('users')->whereIn('id', $evalIds)->whereNotNull('email')->pluck('email')->all());
        }
        $teamNames = DB::table('audit_teams')->where('audit_id', $auditId)->pluck('name');
        foreach ($teamNames as $name) {
            if (!$name) continue;
            $email = DB::table('users')->where('name', $name)->whereNotNull('email')->value('email');
            if ($email) $emails[] = $email;
        }
        $creatorId = DB::table('audits')->where('id', $auditId)->value('created_by');
        if ($creatorId) {
            $email = DB::table('users')->where('id', $creatorId)->whereNotNull('email')->value('email');
            if ($email) $emails[] = $email;
        }

        return array_values(array_unique(array_filter($emails)));
    }

    /** Kirim notifikasi best-effort: kegagalan email tidak menggagalkan aksi. */
    protected function notifyAuditUsers(string $auditId, string $subject, string $body): void
    {
        try {
            $to = $this->auditNotifyRecipients($auditId);
            if (!empty($to)) $this->sendSimpleEmail($to, $subject, $body);
        } catch (\Throwable $e) {
            Log::warning('Notifikasi email audit gagal: ' . $e->getMessage(), ['audit_id' => $auditId]);
        }
    }
}
