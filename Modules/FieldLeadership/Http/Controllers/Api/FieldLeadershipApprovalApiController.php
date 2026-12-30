<?php

namespace Modules\FieldLeadership\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Traits\SendsEmail;
use Modules\FieldLeadership\App\Support\FieldLeadershipStatus;
use Modules\FieldLeadership\App\Traits\AuthorizesFlActions;
use Modules\FieldLeadership\App\Traits\CreatesPicaDocuments;
use Modules\FieldLeadership\App\Traits\SendsFlEmailNotification;

/**
 * Workflow Baru Field Leadership:
 *
 * Maker buat FL (Open)
 *   → submit()
 *     → is_immediate_action = true  → cek is_area_suitable
 *         → true  → On Review CRS (siap verifikasi perbaikan)
 *         → false → Pending CRS (CRS perlu ganti PJA)
 *     → is_immediate_action = false → On Review PJA (PJA review dulu)
 *
 * PJA review → pjaReview()
 *   → is_area_suitable = true  → On Review CRS
 *   → is_area_suitable = false → Pending CRS
 *
 * CRS aksi → crsAction()
 *   → approve → On Review CRS
 *   → reject  → Not Followed Up
 *
 * CRS verifikasi → crsVerify()
 *   → approve → Closed (FL + PICA closed)
 *   → reject  → On Review PJA (perbaikan ulang)
 *
 * Return with comment → returnWithComment() (rollback 1 step)
 */
class FieldLeadershipApprovalApiController extends Controller
{
    use SendsEmail;
    use AuthorizesFlActions;
    use CreatesPicaDocuments;
    use SendsFlEmailNotification;

    // Status memakai sumber tunggal: FieldLeadershipStatus
    const STATUS_OPEN            = FieldLeadershipStatus::OPEN;
    const STATUS_ON_REVIEW_PJA   = FieldLeadershipStatus::ON_REVIEW_PJA;
    const STATUS_PENDING_CRS     = FieldLeadershipStatus::PENDING_CRS;
    const STATUS_ON_REVIEW_CRS   = FieldLeadershipStatus::ON_REVIEW_CRS;
    const STATUS_NOT_FOLLOWED_UP = FieldLeadershipStatus::NOT_FOLLOWED_UP;
    const STATUS_CLOSED          = FieldLeadershipStatus::CLOSED;

    private const PREV_STATUS = [
        'On Review PJA'   => 'Open',
        'Pending CRS'     => 'On Review PJA',
        'On Review CRS'   => 'On Review PJA',
        'Not Followed Up' => 'On Review PJA',
    ];

    // ── 1. Submit (Open → tergantung is_immediate_action) ────────────────────
    /**
     * POST /api/field-leadership/{id}/submit
     */
    public function submit(string $id)
    {
        $fl = DB::table('field_leaderships')->where('id', $id)->first();
        if (!$fl) return ResponseFormatter::error('Observation not found', 404);

        // Otorisasi: hanya pembuat dokumen atau admin modul
        if (!$this->flUserIsCreator($fl) && !$this->flUserIsModuleAdmin()) {
            return ResponseFormatter::error('Hanya pembuat dokumen yang dapat melakukan submit.', 403);
        }

        if (!in_array($fl->status, [self::STATUS_OPEN, FieldLeadershipStatus::DRAFT])) {
            return ResponseFormatter::error(
                "Dokumen harus berstatus 'Open' atau 'Draft' untuk disubmit. Status saat ini: {$fl->status}", 422
            );
        }

        $returnOrigin = $fl->return_origin ?? null;
        if ($returnOrigin === 'CRS') {
            $nextStatus = self::STATUS_ON_REVIEW_CRS;
            $logMsg     = 'Dokumen perbaikan disubmit ulang oleh Maker — langsung dikembalikan ke CRS';
        } elseif ($returnOrigin === 'PJA') {
            $nextStatus = self::STATUS_ON_REVIEW_PJA;
            $logMsg     = 'Dokumen perbaikan disubmit ulang oleh Maker — langsung dikembalikan ke PJA';
        } elseif ($fl->is_immediate_action) {
            $nextStatus = $fl->is_area_suitable ? self::STATUS_ON_REVIEW_CRS : self::STATUS_PENDING_CRS;
            $logMsg = $fl->is_area_suitable
                ? 'Tindak lanjut langsung — area sesuai PJA, diteruskan ke Evaluator OHS Ops untuk verifikasi'
                : 'Tindak lanjut langsung — area tidak sesuai PJA, diteruskan ke Evaluator OHS Ops untuk verifikasi & tindak lanjut';
        } else {
            $nextStatus = self::STATUS_ON_REVIEW_PJA;
            $logMsg     = 'Dokumen disubmit — dikirim ke PJA untuk review';
        }

        DB::beginTransaction();
        try {
            DB::table('field_leaderships')->where('id', $id)->update([
                'status'           => $nextStatus,
                'submitted_at'     => now(),
                'closed_at'        => null,
                'pja_reviewed_at'  => null,
                'is_area_suitable' => $fl->is_area_suitable,
                'return_origin'    => $nextStatus === self::STATUS_ON_REVIEW_CRS ? null : $fl->return_origin,
                'return_target'    => $nextStatus === self::STATUS_ON_REVIEW_CRS ? null : $fl->return_target,
                'updated_at'       => now(),
            ]);
            $this->logActivity($id, $logMsg);

            // Buat PICA hanya jika diteruskan langsung ke CRS (tindak lanjut langsung / immediate action yang sesuai area)
            if ($nextStatus === self::STATUS_ON_REVIEW_CRS && $fl->is_area_suitable) {
                $flFresh = DB::table('field_leaderships')->where('id', $id)->first();
                $this->createPicaDocumentsForFl($flFresh, 'Open');
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('submit FL failed: '.$e->getMessage(), ['id'=>$id]);
            return ResponseFormatter::error('Gagal submit: '.$e->getMessage(), 500);
        }

        // Kirim Notifikasi Email Otomatis (Azure Email Service via SendsFlEmailNotification)
        $flFresh = DB::table('field_leaderships')->where('id', $id)->first();
        if ($nextStatus === self::STATUS_ON_REVIEW_PJA) {
            $this->sendFlNotification($flFresh ?: $fl, 'submit_pja');
        } else {
            $this->sendFlNotification($flFresh ?: $fl, 'submit_crs');
        }

        return ResponseFormatter::success(
            ['id' => $id, 'status' => $nextStatus],
            "Dokumen berhasil disubmit. Status: {$nextStatus}"
        );
    }

    // ── 2. PJA Review (On Review PJA → On Review CRS / Open / Closed) ───────
    /**
     * POST /api/field-leadership/{id}/pja-review
     * Body: { action?: 'approve'|'reject', is_area_suitable?: bool, comment?: string, pja_change_reason?: string }
     */
    public function pjaReview(Request $request, string $id)
    {
        $fl = DB::table('field_leaderships')->where('id', $id)->first();
        if (!$fl) return ResponseFormatter::error('Observation not found', 404);

        // Otorisasi: hanya PJA yang ditugaskan dengan hak akses can_approval
        if (!$this->flCanPjaReview($fl)) {
            return ResponseFormatter::error('Hanya PJA yang ditugaskan dengan hak akses approval yang dapat melakukan review.', 403);
        }

        if ($fl->status !== self::STATUS_ON_REVIEW_PJA) {
            return ResponseFormatter::error(
                "Dokumen harus berstatus 'On Review PJA'. Status saat ini: {$fl->status}", 422
            );
        }

        $action = $request->input('action');
        if (!$action) {
            if ($request->has('is_area_suitable')) {
                $action = $request->boolean('is_area_suitable') ? 'approve' : 'reject';
            }
        }

        if (!in_array($action, ['approve', 'reject'])) {
            return ResponseFormatter::error("Aksi tidak valid. Pilih 'approve' atau 'reject'.", 422);
        }

        $comment = $request->input('comment') ?? $request->input('pja_change_reason') ?? '';

        if ($action === 'reject') {
            if (empty(trim((string)$comment))) {
                return ResponseFormatter::error('Komentar alasan penolakan wajib diisi.', 422);
            }

            $nextStatus = self::STATUS_ON_REVIEW_CRS;
            $logMsg     = "PJA tidak menyetujui temuan — dikembalikan ke On Review CRS untuk perbaikan area/PJA. Alasan: {$comment}";

            DB::beginTransaction();
            try {
                DB::table('field_leaderships')->where('id', $id)->update([
                    'status'            => $nextStatus,
                    'is_area_suitable'  => false,
                    'pja_change_reason' => $comment,
                    'return_origin'     => 'PJA',
                    'return_target'     => 'CRS',
                    'pja_reviewed_at'   => now(),
                    'updated_at'        => now(),
                ]);
                $this->logActivity($id, $logMsg);
                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                \Log::error('pjaReview reject failed: '.$e->getMessage(), ['id'=>$id]);
                return ResponseFormatter::error('Gagal memproses penolakan PJA: '.$e->getMessage(), 500);
            }

            // Kirim notifikasi ke Evaluator OHS Ops (CRS) bahwa PJA menolak / area tidak sesuai
            $this->sendFlNotification($fl, 'pja_reject', ['notes' => $comment]);

            return ResponseFormatter::success(
                ['id' => $id, 'status' => $nextStatus],
                "Temuan tidak disetujui. Dokumen dikembalikan ke On Review CRS."
            );
        }

        // Action === 'approve'
        $dueDates = (array) $request->input('due_dates', []);
        if (!empty($dueDates)) {
            foreach ($dueDates as $rId => $dDate) {
                if (!empty($dDate)) {
                    DB::table('field_leadership_risks')
                        ->where('id', $rId)
                        ->where('fl_id', $id)
                        ->update(['due_date' => $dDate, 'updated_at' => now()]);
                }
            }
        }

        $risks = DB::table('field_leadership_risks')->where('fl_id', $id)->get();
        $hasRisks = $risks->isNotEmpty();

        if ($hasRisks) {
            $missingDueDate = $risks->contains(function ($r) {
                return empty($r->due_date);
            });
            if ($missingDueDate) {
                return ResponseFormatter::error(
                    null,
                    'Seluruh temuan kondisi berisiko wajib memiliki batas waktu perbaikan (Due Date) sebelum disetujui.',
                    422
                );
            }
        }

        DB::beginTransaction();
        try {
            if (!$hasRisks) {
                // Temuan murni positif -> case close langsung, tidak perlu ke evaluator OHS Ops
                $nextStatus = self::STATUS_CLOSED;
                DB::table('field_leaderships')->where('id', $id)->update([
                    'status'          => $nextStatus,
                    'is_area_suitable'=> true,
                    'pja_reviewed_at' => now(),
                    'closed_at'       => now(),
                    'return_origin'   => null,
                    'return_target'   => null,
                    'updated_at'      => now(),
                ]);
                $this->logActivity($id, 'PJA menyetujui temuan (temuan positif) — Field Leadership CLOSED (Case Closed)');

                $flFresh = DB::table('field_leaderships')->where('id', $id)->first();
                $this->createPicaDocumentsForFl($flFresh, 'Closed');
            } else {
                // Terdapat temuan risiko -> buat PICA status Open & status FL menjadi Open
                $nextStatus = self::STATUS_OPEN;
                DB::table('field_leaderships')->where('id', $id)->update([
                    'status'          => $nextStatus,
                    'is_area_suitable'=> true,
                    'pja_reviewed_at' => now(),
                    'return_origin'   => null,
                    'return_target'   => null,
                    'updated_at'      => now(),
                ]);
                DB::table('field_leadership_risks')
                    ->where('fl_id', $id)
                    ->update([
                        'status'     => 'Open',
                        'updated_at' => now(),
                    ]);

                $this->logActivity($id, 'PJA menyetujui temuan risiko — Dokumen PICA diterbitkan (Open), status Field Leadership: Open menunggu perbaikan pengawas di PICA');

                $flFresh = DB::table('field_leaderships')->where('id', $id)->first();
                $this->createPicaDocumentsForFl($flFresh, 'Open');
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('pjaReview approve failed: '.$e->getMessage(), ['id'=>$id]);
            return ResponseFormatter::error('Gagal menyetujui temuan PJA: '.$e->getMessage(), 500);
        }

        // Kirim Notifikasi Email Otomatis setelah PJA approve
        $flFresh = DB::table('field_leaderships')->where('id', $id)->first();
        if (!$hasRisks) {
            $this->sendFlNotification($flFresh ?: $fl, 'pja_approve_closed');
        } else {
            $this->sendFlNotification($flFresh ?: $fl, 'pja_approve_open');
        }

        return ResponseFormatter::success(
            ['id' => $id, 'status' => $nextStatus],
            "PJA menyetujui temuan. Status: {$nextStatus}"
        );
    }

    // ── 3. CRS Action (Pending CRS → On Review CRS / Not Followed Up) ───────
    /**
     * POST /api/field-leadership/{id}/crs-action
     * Body: { action: 'approve'|'reject', pja_id_new?: uuid, reason?: string }
     */
    public function crsAction(Request $request, string $id)
    {
        $fl = DB::table('field_leaderships')->where('id', $id)->first();
        if (!$fl) return ResponseFormatter::error('Observation not found', 404);

        // Otorisasi: hanya CRS (role admin modul field-leadership)
        if (!$this->flUserIsCrs()) {
            return ResponseFormatter::error('Aksi ini hanya dapat dilakukan oleh CRS.', 403);
        }

        if ($fl->status !== self::STATUS_PENDING_CRS) {
            return ResponseFormatter::error(
                "Dokumen harus berstatus 'Pending CRS'. Status saat ini: {$fl->status}", 422
            );
        }

        $request->validate([
            'action'     => 'required|in:approve,reject',
            'pja_id_new' => 'nullable|uuid',
            'reason'     => 'nullable|string|max:1000',
        ]);

        $newStatus = $request->action === 'approve' ? self::STATUS_ON_REVIEW_CRS : self::STATUS_NOT_FOLLOWED_UP;
        DB::beginTransaction();
        try {
            if ($request->action === 'approve') {
                $updateData = ['status' => self::STATUS_ON_REVIEW_CRS, 'updated_at' => now()];
                if ($request->pja_id_new) $updateData['pja_id_new'] = $request->pja_id_new;
                DB::table('field_leaderships')->where('id', $id)->update($updateData);
                $logMsg = $request->pja_id_new
                    ? 'CRS mengganti PJA — diteruskan untuk verifikasi perbaikan'
                    : 'CRS menyetujui — diteruskan untuk verifikasi perbaikan';
            } else {
                DB::table('field_leaderships')->where('id', $id)->update([
                    'status'     => self::STATUS_NOT_FOLLOWED_UP,
                    'updated_at' => now(),
                ]);
                $logMsg = 'CRS memutuskan perbaikan tidak ditindaklanjuti oleh PJA';
                if ($request->reason) $logMsg .= ". Alasan: {$request->reason}";
            }
            $this->logActivity($id, $logMsg);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('crsAction failed: '.$e->getMessage(), ['id'=>$id]);
            return ResponseFormatter::error('Gagal aksi CRS: '.$e->getMessage(), 500);
        }

        // Kirim Notifikasi Email Otomatis setelah CRS Action
        $flFresh = DB::table('field_leaderships')->where('id', $id)->first();
        if ($request->action === 'approve' && $request->pja_id_new) {
            $this->sendFlNotification($flFresh ?: $fl, 'crs_reassign_pja', [
                'pja_id' => $request->pja_id_new,
                'notes'  => $request->reason,
            ]);
        } elseif ($request->action === 'reject') {
            $this->sendFlNotification($flFresh ?: $fl, 'crs_not_followed_up', [
                'notes' => $request->reason,
            ]);
        }

        return ResponseFormatter::success(
            ['id' => $id, 'status' => $newStatus],
            "Aksi CRS berhasil. Status: {$newStatus}"
        );
    }

    // ── 4. CRS Verify (On Review CRS → Closed / On Review PJA) ─────────────
    /**
     * POST /api/field-leadership/{id}/crs-verify
     * Body: { action: 'approve'|'reject', reason?: string }
     */
    public function crsVerify(Request $request, string $id)
    {
        $fl = DB::table('field_leaderships')->where('id', $id)->first();
        if (!$fl) return ResponseFormatter::error('Observation not found', 404);

        // Otorisasi: hanya CRS / Evaluator OHS Ops (role admin modul field-leadership)
        if (!$this->flUserIsCrs()) {
            return ResponseFormatter::error('Aksi ini hanya dapat dilakukan oleh Evaluator OHS Ops.', 403);
        }

        if (!in_array($fl->status, [self::STATUS_ON_REVIEW_CRS, FieldLeadershipStatus::PENDING_VERIFIKASI, 'Pending Verifikasi'])) {
            return ResponseFormatter::error(
                "Dokumen harus berstatus 'Pending Verifikasi' atau 'On Review CRS'. Status saat ini: {$fl->status}", 422
            );
        }

        $request->validate([
            'action'     => 'required|in:approve,reject,reassign_pja,not_followed_up',
            'pja_id_new' => 'required_if:action,reassign_pja|nullable|uuid',
            'reason'     => 'nullable|string|max:1000',
        ]);

        $action   = $request->input('action');
        $reason   = $request->input('reason', '');
        $pjaIdNew = $request->input('pja_id_new');

        DB::beginTransaction();
        try {
            if ($action === 'approve') {
                DB::table('field_leaderships')->where('id', $id)->update([
                    'status'          => self::STATUS_CLOSED,
                    'crs_approved_at' => now(),
                    'closed_at'       => now(),
                    'updated_at'      => now(),
                ]);
                DB::table('field_leadership_risks')
                    ->where('fl_id', $id)
                    ->where('status', '!=', 'Closed')
                    ->update(['status' => 'Closed', 'updated_at' => now()]);
                $this->logActivity($id, 'Evaluator OHS Ops memverifikasi perbaikan — Field Leadership CLOSED (Case Closed)');
                $this->createPicaDocumentsForFl($fl, 'Closed');
                $this->closePicaDocumentsForFl($id);
                DB::commit();
            } elseif ($action === 'reassign_pja') {
                DB::table('field_leaderships')->where('id', $id)->update([
                    'status'            => self::STATUS_ON_REVIEW_PJA,
                    'pja_id'            => $pjaIdNew,
                    'pja_id_new'        => $pjaIdNew,
                    'is_area_suitable'  => true,
                    'pja_reviewed_at'   => null,
                    'updated_at'        => now(),
                ]);
                $logMsg = 'Evaluator OHS Ops menunjuk PJA baru — dokumen dialihkan ke PJA baru untuk review';
                if ($reason) $logMsg .= ". Catatan: {$reason}";
                $this->logActivity($id, $logMsg);
                DB::commit();
            } elseif ($action === 'not_followed_up') {
                DB::table('field_leaderships')->where('id', $id)->update([
                    'status'     => self::STATUS_NOT_FOLLOWED_UP,
                    'updated_at' => now(),
                ]);
                $logMsg = 'Evaluator OHS Ops memutuskan perbaikan tidak ditindaklanjuti';
                if ($reason) $logMsg .= ". Alasan: {$reason}";
                $this->logActivity($id, $logMsg);
                DB::commit();
            } else {
                DB::table('field_leaderships')->where('id', $id)->update([
                    'status'          => self::STATUS_ON_REVIEW_PJA,
                    'pja_reviewed_at' => null,
                    'return_origin'   => 'Evaluator',
                    'return_target'   => 'pja',
                    'updated_at'      => now(),
                ]);
                $logMsg = 'Evaluator OHS Ops menolak verifikasi — dikembalikan ke PJA untuk perbaikan ulang';
                if ($reason) $logMsg .= ". Alasan: {$reason}";
                $this->logActivity($id, $logMsg);

                $this->reopenPicaDocumentsForFl($id, $reason);

                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('crsVerify failed: '.$e->getMessage(), ['id'=>$id]);
            return ResponseFormatter::error('Gagal verifikasi Evaluator OHS Ops: '.$e->getMessage(), 500);
        }

        $flFresh = DB::table('field_leaderships')->where('id', $id)->first();

        if ($action === 'approve') {
            $this->sendFlNotification($flFresh ?: $fl, 'crs_approve_closed');

            return ResponseFormatter::success(
                ['id' => $id, 'status' => self::STATUS_CLOSED],
                'Field Leadership ditutup. Case Closed.'
            );
        } elseif ($action === 'reassign_pja') {
            $this->sendFlNotification($flFresh ?: $fl, 'crs_reassign_pja', [
                'pja_id' => $pjaIdNew,
                'notes'  => $reason,
            ]);

            return ResponseFormatter::success(
                ['id' => $id, 'status' => self::STATUS_ON_REVIEW_PJA],
                'PJA baru berhasil ditunjuk. Dokumen dialihkan ke PJA baru untuk review.'
            );
        } elseif ($action === 'not_followed_up') {
            $this->sendFlNotification($flFresh ?: $fl, 'crs_not_followed_up', [
                'notes' => $reason,
            ]);

            return ResponseFormatter::success(
                ['id' => $id, 'status' => self::STATUS_NOT_FOLLOWED_UP],
                'Observasi diputuskan untuk tidak ditindaklanjuti.'
            );
        } else {
            $pjaId = $fl->pja_id_new ?: $fl->pja_id;
            $this->sendFlNotification($flFresh ?: $fl, 'crs_reject', [
                'pja_id' => $pjaId,
                'notes'  => $reason,
            ]);

            return ResponseFormatter::success(
                ['id' => $id, 'status' => self::STATUS_ON_REVIEW_PJA],
                'Dikembalikan ke PJA untuk perbaikan ulang.'
            );
        }
    }

    /**
     * POST /api/field-leadership/batch-approve
     * Menyetujui beberapa dokumen observasi terpilih sekaligus via 1 klik.
     */
    public function batchApprove(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'required|uuid',
        ]);

        $ids = $request->input('ids');
        $approvedCount = 0;
        $errors = [];

        foreach ($ids as $id) {
            $fl = DB::table('field_leaderships')->where('id', $id)->first();
            if (!$fl) continue;

            try {
                if ($fl->status === self::STATUS_OPEN) {
                    if ($this->flUserIsCreator($fl) || $this->flUserIsModuleAdmin()) {
                        $this->submit($id);
                        $approvedCount++;
                    }
                } elseif ($fl->status === self::STATUS_ON_REVIEW_PJA) {
                    if ($this->flCanPjaReview($fl)) {
                        $req = new Request(['is_area_suitable' => true]);
                        $this->pjaReview($req, $id);
                        $approvedCount++;
                    }
                } elseif ($fl->status === self::STATUS_PENDING_CRS) {
                    if ($this->flUserIsCrs()) {
                        $req = new Request(['action' => 'approve']);
                        $this->crsAction($req, $id);
                        $approvedCount++;
                    }
                } elseif ($fl->status === self::STATUS_ON_REVIEW_CRS) {
                    if ($this->flUserIsCrs()) {
                        $req = new Request(['action' => 'approve']);
                        $this->crsVerify($req, $id);
                        $approvedCount++;
                    }
                }
            } catch (\Throwable $e) {
                $errors[] = "ID {$id}: " . $e->getMessage();
            }
        }

        return ResponseFormatter::success([
            'approved_count' => $approvedCount,
            'total_selected' => count($ids),
            'errors'         => $errors,
        ], "Berhasil menyetujui {$approvedCount} dari " . count($ids) . " dokumen terpilih.");
    }

    // ── 5. Return with Comment (rollback 1 step) ─────────────────────────────
    /**
     * POST /api/field-leadership/{id}/return
     * Body: { comment: string, files?: File[] }
     */
    public function returnWithComment(Request $request, string $id)
    {
        $fl = DB::table('field_leaderships')->where('id', $id)->first();
        if (!$fl) return ResponseFormatter::error('Observation not found', 404);

        // Otorisasi: maker, PJA yang ditugaskan, atau admin modul
        if (!$this->flCanManage($fl)) {
            return ResponseFormatter::error('Anda tidak berwenang mengembalikan dokumen ini.', 403);
        }

        $target = $request->input('target'); // 'maker' or 'pja'
        $origin = null;
        $targetRole = null;

        if (in_array($fl->status, [self::STATUS_ON_REVIEW_CRS, self::STATUS_PENDING_CRS])) {
            $origin = 'CRS';
            if ($target === 'maker') {
                $prevStatus = self::STATUS_OPEN;
                $targetRole = 'maker';
            } else {
                $prevStatus = self::STATUS_ON_REVIEW_PJA;
                $targetRole = 'pja';
            }
        } elseif ($fl->status === self::STATUS_ON_REVIEW_PJA) {
            $origin = 'PJA';
            $prevStatus = self::STATUS_OPEN;
            $targetRole = 'maker';
        } else {
            $prevStatus = self::PREV_STATUS[$fl->status] ?? null;
            $targetRole = 'maker';
        }

        if (!$prevStatus) {
            return ResponseFormatter::error("Status '{$fl->status}' tidak dapat dikembalikan.", 422);
        }

        $request->validate([
            'comment' => 'required|string|max:1000',
            'target'  => 'nullable|in:maker,pja',
            'files'   => 'nullable|array',
            'files.*' => 'file|max:20480',
        ]);

        $comment    = $request->input('comment');
        $activityId = (string) Str::uuid();
        DB::beginTransaction();
        try {
            DB::table('field_leaderships')->where('id', $id)->update([
                'status'        => $prevStatus,
                'return_origin' => $origin,
                'return_target' => $targetRole,
                'updated_at'    => now(),
            ]);
            DB::table('field_leadership_activities')->insert([
                'id'          => $activityId,
                'fl_id'       => $id,
                'description' => "Dokumen dikembalikan dari '{$fl->status}' ke '{$prevStatus}'. Catatan: {$comment}",
                'user_id'     => (string) auth()->id(),
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
            if ($request->hasFile('files')) {
                foreach ($request->file('files') as $file) {
                    try {
                        $originalName = $file->getClientOriginalName();
                        $ext          = strtolower($file->getClientOriginalExtension());
                        $size         = $file->getSize() >= 1048576
                            ? round($file->getSize() / 1048576, 2) . ' MB'
                            : round($file->getSize() / 1024, 2) . ' KB';
                        $uploadResult = uploadToBlobStorage($originalName, $file->getRealPath(), 'field-leadership/activities');
                        DB::table('field_leadership_activity_files')->insert([
                            'id'             => (string) Str::uuid(),
                            'fl_activity_id' => $activityId,
                            'file'           => $uploadResult['fileBlobPathName'] ?? $originalName,
                            'blob_url'       => $uploadResult['fileBlobUrl'] ?? null,
                            'blob_response'  => $uploadResult['blobResponse'] ? json_encode($uploadResult['blobResponse']) : null,
                            'type_file'      => $ext,
                            'size'           => $size,
                            'created_at'     => now(),
                            'updated_at'     => now(),
                        ]);
                    } catch (\Throwable $e) {
                        \Log::error('Failed to upload return activity file: ' . $e->getMessage());
                    }
                }
            }
            $this->reopenPicaDocumentsForFl($id, $comment);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('returnWithComment failed: '.$e->getMessage(), ['id'=>$id]);
            return ResponseFormatter::error('Gagal mengembalikan dokumen: '.$e->getMessage(), 500);
        }

        // Kirim Notifikasi Email Otomatis setelah Dokumen Dikembalikan (Return)
        $flFresh = DB::table('field_leaderships')->where('id', $id)->first();
        \App\Services\UserActivityLogService::log(
            module: 'field_leadership',
            action: 'reject',
            resource: 'FieldLeadership',
            resourceId: $id,
            description: "Dokumen dikembalikan dari '{$fl->status}' ke '{$prevStatus}'. Catatan: {$comment}",
            oldData: (array) $fl,
            newData: $flFresh ? (array) $flFresh : null,
            request: $request,
        );
        if ($prevStatus === self::STATUS_OPEN) {
            $this->sendFlNotification($flFresh ?: $fl, 'return_maker', ['notes' => $comment]);
        } elseif ($prevStatus === self::STATUS_ON_REVIEW_PJA) {
            $pjaId = $fl->pja_id_new ?: $fl->pja_id;
            $this->sendFlNotification($flFresh ?: $fl, 'return_pja', ['pja_id' => $pjaId, 'notes' => $comment]);
        }

        return ResponseFormatter::success(
            ['id' => $id, 'status' => $prevStatus],
            "Dokumen dikembalikan. Status: {$prevStatus}"
        );
    }

    // ── Private helper ────────────────────────────────────────────────────────
    protected function logActivity(
        string $flId,
        string $description,
        string $action = 'approve',
        ?array $oldData = null,
        ?array $newData = null,
    ): void {
        DB::table('field_leadership_activities')->insert([
            'id'          => (string) Str::uuid(),
            'fl_id'       => $flId,
            'description' => $description,
            'user_id'     => (string) auth()->id(),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        if ($newData === null) {
            $flRow = DB::table('field_leaderships')->where('id', $flId)->first();
            $newData = $flRow ? (array) $flRow : null;
        }

        \App\Services\UserActivityLogService::log(
            module: 'field_leadership',
            action: $action,
            resource: 'FieldLeadership',
            resourceId: $flId,
            description: $description,
            oldData: $oldData,
            newData: $newData,
        );
    }

    /**
     * Cari user pembuat untuk notifikasi email.
     * created_by berisi user id, atau employee id (legacy) -> resolve via employees.user_id.
     * (Query langsung orWhere('employee_id') di tabel users fatal: kolom tak ada.)
     */
    private function flMakerUser(?string $createdBy): ?object
    {
        if (!$createdBy) return null;
        $user = DB::table('users')->where('id', $createdBy)->first();
        if ($user) return $user;
        $userId = DB::table('employees')->where('id', $createdBy)->value('user_id');
        return $userId ? DB::table('users')->where('id', $userId)->first() : null;
    }

    private function getCrsEmails(): array
    {
        return $this->getFlCrsEmails();
    }
}
