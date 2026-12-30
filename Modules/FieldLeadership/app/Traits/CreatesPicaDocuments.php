<?php

namespace Modules\FieldLeadership\App\Traits;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipApiController;

trait CreatesPicaDocuments
{
    /**
     * Auto-create pica_documents untuk setiap risk FL yang memiliki repair_action & due_date,
     * atau untuk temuan positif jika FL tidak memiliki risiko (Case Closed).
     */
    public function createPicaDocumentsForFl(object $fl, ?string $forcedStatus = null): void
    {
        // Pastikan nomor FL selalu terisi
        if (empty($fl->fl_number)) {
            $flFresh = DB::table('field_leaderships')->where('id', $fl->id)->first();
            if ($flFresh && !empty($flFresh->fl_number)) {
                $fl = $flFresh;
            } else {
                $flNumber = FieldLeadershipApiController::generateFlNumber($fl->date ?? null);
                DB::table('field_leaderships')->where('id', $fl->id)->update(['fl_number' => $flNumber]);
                $fl->fl_number = $flNumber;
            }
        }

        $risks = DB::table('field_leadership_risks')
            ->where('fl_id', $fl->id)
            ->get();

        if ($risks->isEmpty()) {
            // Temuan murni positif (tanpa risiko): buat dokumen PICA status Closed (Case Close)
            $positives = DB::table('field_leadership_positives')->where('fl_id', $fl->id)->get();
            if ($positives->isNotEmpty()) {
                $totalPos = $positives->count();
                foreach ($positives->values() as $idx => $pos) {
                    $existingPica = DB::table('pica_documents')
                        ->where('source', 'Field Leadership')
                        ->where('source_id', $pos->id)
                        ->first();
                    if ($existingPica) {
                        $this->copyFlFilesToPica($existingPica->id, $fl->id, $pos->id);
                        continue;
                    }
                    $this->insertPicaDocumentPositive($fl, $pos, $idx, $totalPos);
                }
            } else {
                $existingPica = DB::table('pica_documents')
                    ->where('source', 'Field Leadership')
                    ->where('source_id', $fl->id)
                    ->first();
                if ($existingPica) {
                    $this->copyFlFilesToPica($existingPica->id, $fl->id, $fl->id);
                } else {
                    $this->insertPicaDocumentFlClosed($fl);
                }
            }
            return;
        }

        $totalRisks = $risks->count();
        foreach ($risks->values() as $idx => $risk) {
            $existingPica = DB::table('pica_documents')
                ->where('source', 'Field Leadership')
                ->where('source_id', $risk->id)
                ->first();
            if ($existingPica) {
                $this->copyFlFilesToPica($existingPica->id, $fl->id, $risk->id);
                continue;
            }

            $this->insertPicaDocument($fl, $risk, $idx, $totalRisks, 0, $forcedStatus);
        }
    }

    /**
     * Tentukan identity_id PICA dari nomor Field Leadership (fl_number).
     */
    public function resolveFlPicaIdentityId(object $fl, int $index = 0, int $total = 1): string
    {
        $base = $fl->fl_number ?: $this->generatePicaIdentityId('Field Leadership');

        if ($total <= 1 && !DB::table('pica_documents')->where('identity_id', $base)->exists()) {
            return $base;
        }

        $suffixNum = $index + 1;
        $candidate = "{$base}-{$suffixNum}";
        while (DB::table('pica_documents')->where('identity_id', $candidate)->exists()) {
            $suffixNum++;
            $candidate = "{$base}-{$suffixNum}";
        }
        return $candidate;
    }

    /**
     * Resolusi pembuat/auditor asli dari dokumen Field Leadership.
     */
    protected function resolveFlMakerInfo(object $fl): array
    {
        $makerId = $fl->created_by ?? auth()->id();
        $makerName = null;
        if ($makerId) {
            $makerName = DB::table('users')->where('id', $makerId)->value('name');
        }
        return [
            'id'   => (string) ($makerId ?? auth()->id()),
            'name' => $makerName ?? auth()->user()?->name ?? 'Maker',
        ];
    }

    /**
     * Insert satu pica_documents untuk temuan risiko dengan retry.
     */
    public function insertPicaDocument(object $fl, object $risk, int $index = 0, int $total = 1, int $attempt = 0, ?string $forcedStatus = null): void
    {
        $identityId = $this->resolveFlPicaIdentityId($fl, $index, $total);
        $picaStatus = $forcedStatus ?? 'Open';
        $isClosed   = ($picaStatus === 'Closed');
        $maker      = $this->resolveFlMakerInfo($fl);

        $picaId = (string) Str::uuid();
        try {
            DB::table('pica_documents')->insert([
                'id'                     => $picaId,
                'identity_id'            => $identityId,
                'source'                 => 'Field Leadership',
                'source_id'              => $risk->id,
                'type'                   => $fl->type ?? null,
                'date'                   => $fl->date,
                'ccow_id'                => $fl->ccow_id ?? null,
                'company_id'             => $fl->company_id ?? null,
                'section_id'             => $fl->section_id ?? null,
                'location_id'            => $fl->area_location_id ?? null,
                'location_detail'        => $fl->detail_location ?? null,
                'company_detail'         => $fl->detail_company ?? null,
                'pja_id'                 => $fl->pja_id ?? null,
                'pjo_id'                 => $fl->pjo_id ?? null,
                'auditor'                => $maker['name'],
                'non_compliance'         => $risk->risk_condition ?? null,
                'non_compliance_root_cause' => $fl->non_compliance_root ?? null,
                'corrective_action'      => $risk->repair_action ?? null,
                'target_settlement_date' => $risk->due_date ?? null,
                'settlement_date'        => $isClosed ? now()->toDateString() : null,
                'status'                 => $picaStatus,
                'published'              => 'Publish',
                'requested'              => 'Approved',
                'created_by'             => $maker['id'],
                'created_at'             => $fl->submitted_at ?? $fl->created_at ?? now(),
                'updated_at'             => now(),
            ]);

            if ($maker['id']) {
                try {
                    DB::table('pica_auditors')->insert([
                        'id'         => (string) Str::uuid(),
                        'pica_id'    => $picaId,
                        'user_id'    => $maker['id'],
                        'name'       => $maker['name'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('Gagal insert pica_auditor: ' . $e->getMessage());
                }
            }

            // Catat riwayat aktivitas pembuatan PICA dari Field Leadership
            try {
                $flIdentity = $fl->identity_id ?? 'Field Leadership';
                $activityDesc = $isClosed
                    ? "Dokumen diterbitkan otomatis dan diselesaikan (Closed) dari Field Leadership ({$flIdentity}) — Temuan murni positif."
                    : "Dokumen diterbitkan otomatis dari Field Leadership ({$flIdentity}) setelah disetujui PJA untuk tindakan perbaikan.";

                DB::table('pica_activities')->insert([
                    'id'          => (string) Str::uuid(),
                    'pica_id'     => $picaId,
                    'description' => $activityDesc,
                    'user_id'     => (string) auth()->id(),
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            } catch (\Throwable $e) {
                Log::warning('Gagal insert pica_activity for FL: ' . $e->getMessage());
            }

            // Salin lampiran positif dan negatif ke pica_files
            $this->copyFlFilesToPica($picaId, $fl->id, $risk->id);

        } catch (\Throwable $e) {
            $isDuplicate = str_contains(strtolower($e->getMessage()), 'duplicate');
            if ($isDuplicate && $attempt < 3) {
                $this->insertPicaDocument($fl, $risk, $index + $attempt + 1, $total, $attempt + 1, $forcedStatus);
                return;
            }
            throw $e;
        }
    }

    /**
     * Insert satu pica_documents untuk temuan positif (Closed / Case Closed).
     */
    public function insertPicaDocumentPositive(object $fl, object $pos, int $index = 0, int $total = 1, int $attempt = 0): void
    {
        $identityId = $this->resolveFlPicaIdentityId($fl, $index, $total);
        $picaId     = (string) Str::uuid();
        $maker      = $this->resolveFlMakerInfo($fl);

        try {
            DB::table('pica_documents')->insert([
                'id'                     => $picaId,
                'identity_id'            => $identityId,
                'source'                 => 'Field Leadership',
                'source_id'              => $pos->id,
                'type'                   => $fl->type ?? null,
                'date'                   => $fl->date,
                'ccow_id'                => $fl->ccow_id ?? null,
                'company_id'             => $fl->company_id ?? null,
                'section_id'             => $fl->section_id ?? null,
                'location_id'            => $fl->area_location_id ?? null,
                'location_detail'        => $fl->detail_location ?? null,
                'company_detail'         => $fl->detail_company ?? null,
                'pja_id'                 => $fl->pja_id ?? null,
                'pjo_id'                 => $fl->pjo_id ?? null,
                'auditor'                => $maker['name'],
                'non_compliance'         => $pos->description ?? 'Temuan Positif',
                'non_compliance_root_cause' => $fl->non_compliance_root ?? null,
                'corrective_action'      => 'Temuan Positif (Case Closed)',
                'target_settlement_date' => $fl->date,
                'settlement_date'        => $fl->date ?? now()->toDateString(),
                'status'                 => 'Closed',
                'published'              => 'Publish',
                'requested'              => 'Approved',
                'created_by'             => $maker['id'],
                'created_at'             => $fl->submitted_at ?? $fl->created_at ?? now(),
                'updated_at'             => now(),
            ]);

            if ($maker['id']) {
                try {
                    DB::table('pica_auditors')->insert([
                        'id'         => (string) Str::uuid(),
                        'pica_id'    => $picaId,
                        'user_id'    => $maker['id'],
                        'name'       => $maker['name'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (\Throwable $e) {}
            }

            // Salin lampiran positif ke pica_files
            $this->copyFlFilesToPica($picaId, $fl->id, $pos->id);

        } catch (\Throwable $e) {
            $isDuplicate = str_contains(strtolower($e->getMessage()), 'duplicate');
            if ($isDuplicate && $attempt < 3) {
                $this->insertPicaDocumentPositive($fl, $pos, $index + $attempt + 1, $total, $attempt + 1);
                return;
            }
            throw $e;
        }
    }

    /**
     * Insert pica_documents bila FL Closed tanpa list temuan positif terpisah.
     */
    public function insertPicaDocumentFlClosed(object $fl, int $attempt = 0): void
    {
        $identityId = $this->resolveFlPicaIdentityId($fl, 0, 1);
        $picaId     = (string) Str::uuid();
        $maker      = $this->resolveFlMakerInfo($fl);

        try {
            DB::table('pica_documents')->insert([
                'id'                     => $picaId,
                'identity_id'            => $identityId,
                'source'                 => 'Field Leadership',
                'source_id'              => $fl->id,
                'type'                   => $fl->type ?? null,
                'date'                   => $fl->date,
                'ccow_id'                => $fl->ccow_id ?? null,
                'company_id'             => $fl->company_id ?? null,
                'section_id'             => $fl->section_id ?? null,
                'location_id'            => $fl->area_location_id ?? null,
                'location_detail'        => $fl->detail_location ?? null,
                'company_detail'         => $fl->detail_company ?? null,
                'pja_id'                 => $fl->pja_id ?? null,
                'pjo_id'                 => $fl->pjo_id ?? null,
                'auditor'                => $maker['name'],
                'non_compliance'         => 'Temuan Positif',
                'non_compliance_root_cause' => $fl->non_compliance_root ?? null,
                'corrective_action'      => 'Temuan Positif (Case Closed)',
                'target_settlement_date' => $fl->date,
                'settlement_date'        => $fl->date ?? now()->toDateString(),
                'status'                 => 'Closed',
                'published'              => 'Publish',
                'requested'              => 'Approved',
                'created_by'             => $maker['id'],
                'created_at'             => $fl->submitted_at ?? $fl->created_at ?? now(),
                'updated_at'             => now(),
            ]);

            if ($maker['id']) {
                try {
                    DB::table('pica_auditors')->insert([
                        'id'         => (string) Str::uuid(),
                        'pica_id'    => $picaId,
                        'user_id'    => $maker['id'],
                        'name'       => $maker['name'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (\Throwable $e) {}
            }

            $this->copyFlFilesToPica($picaId, $fl->id, $fl->id);

        } catch (\Throwable $e) {
            $isDuplicate = str_contains(strtolower($e->getMessage()), 'duplicate');
            if ($isDuplicate && $attempt < 3) {
                $this->insertPicaDocumentFlClosed($fl, $attempt + 1);
                return;
            }
            throw $e;
        }
    }

    /**
     * Salin lampiran dari FL (baik temuan positif maupun negatif) ke tabel pica_files.
     */
    public function copyFlFilesToPica(string $picaId, string $flId, ?string $sourceRiskOrPosId = null): void
    {
        $posIds = DB::table('field_leadership_positives')->where('fl_id', $flId)->pluck('id')->toArray();
        $targetIds = array_values(array_unique(array_filter(array_merge([$sourceRiskOrPosId], $posIds))));

        if (empty($targetIds)) {
            return;
        }

        $flFiles = DB::table('field_leadership_risk_files')
            ->whereIn('fl_risk_id', $targetIds)
            ->get();

        foreach ($flFiles as $file) {
            if (empty($file->file)) continue;

            $exists = DB::table('pica_files')
                ->where('pica_id', $picaId)
                ->where(function ($q) use ($file) {
                    $q->where('file', $file->file);
                    if (!empty($file->blob_url)) {
                        $q->orWhere('blob_url', $file->blob_url);
                    }
                })
                ->exists();

            if ($exists) continue;

            DB::table('pica_files')->insert([
                'id'            => (string) Str::uuid(),
                'pica_id'       => $picaId,
                'file'          => $file->file,
                'type'          => $file->type ?: (pathinfo($file->file, PATHINFO_EXTENSION) ?: 'file'),
                'size'          => $file->size,
                'blob_url'      => $file->blob_url,
                'blob_response' => $file->blob_response,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        }
    }

    /**
     * Close semua pica_documents yang source_id-nya adalah risk dari FL ini.
     */
    public function closePicaDocumentsForFl(string $flId): void
    {
        $riskIds = DB::table('field_leadership_risks')
            ->where('fl_id', $flId)
            ->pluck('id');

        if ($riskIds->isEmpty()) return;

        DB::table('pica_documents')
            ->where('source', 'Field Leadership')
            ->whereIn('source_id', $riskIds)
            ->where('status', '!=', 'Closed')
            ->update([
                'status'          => 'Closed',
                'settlement_date' => now()->toDateString(),
                'updated_at'      => now(),
            ]);
    }

    /**
     * Buka kembali pica_documents & risk FL.
     */
    public function reopenPicaDocumentsForFl(string $flId, ?string $reason = null): void
    {
        $riskIds = DB::table('field_leadership_risks')
            ->where('fl_id', $flId)
            ->pluck('id');

        DB::table('field_leadership_risks')
            ->where('fl_id', $flId)
            ->where('status', 'Closed')
            ->update([
                'status'     => 'Open',
                'updated_at' => now(),
            ]);

        $picaQuery = DB::table('pica_documents')
            ->where('source', 'Field Leadership')
            ->where(function ($q) use ($riskIds, $flId) {
                if ($riskIds->isNotEmpty()) {
                    $q->whereIn('source_id', $riskIds);
                }
                $q->orWhere('source_id', $flId);
            });

        $picaDocs = (clone $picaQuery)->get();
        if ($picaDocs->isEmpty()) return;

        (clone $picaQuery)->update([
            'status'            => 'Open',
            'requested'         => 'Return Document',
            'rejected_by_stage' => 'crs',
            'settlement_date'   => null,
            'updated_at'        => now(),
        ]);

        $actDesc = "Rejected by CRS (Return Document): " . ($reason ?: 'Evaluator OHS Ops menolak verifikasi — dikembalikan ke PJA untuk perbaikan ulang');

        foreach ($picaDocs as $pica) {
            try {
                DB::table('pica_activities')->insert([
                    'id'          => (string) Str::uuid(),
                    'pica_id'     => $pica->id,
                    'description' => $actDesc,
                    'user_id'     => (string) auth()->id(),
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            } catch (\Throwable $e) {}
        }
    }

    /**
     * Generate identity ID untuk PICA berdasarkan source.
     */
    public function generatePicaIdentityId(string $source): string
    {
        $prefixMap = [
            'Field Leadership' => 'FL',
            'Inspeksi KPLH'    => 'KP',
            'Audit'            => 'AU',
            'CSMS'             => 'CS',
            'Manual'           => 'MA',
        ];

        $code  = $prefixMap[$source] ?? 'PC';
        $date  = Carbon::now()->format('mY');
        $count = DB::table('pica_documents')->where('source', $source)->count();

        do {
            $count++;
            $identityId = $code . $date . '-' . $code . str_pad($count, 6, '0', STR_PAD_LEFT);
        } while (DB::table('pica_documents')->where('identity_id', $identityId)->exists());

        return $identityId;
    }
}
