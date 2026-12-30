<?php

namespace Modules\CSMS\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\CSMS\Entities\CsmsPjo;
use Modules\CSMS\Entities\CsmsPjoFile;

class CSMSPjoApiController extends CSMSBaseApiController
{
    // ── INDEX ─────────────────────────────────────────────────────────────────
    public function index(Request $request)
    {
        $search  = $request->query('search', '');
        $perPage = min(100, max(1, (int) $request->query('limit', 10)));
        $status  = $request->query('status', '');

        $query = CsmsPjo::with(['company', 'files']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('number_pjo', 'like', "%{$search}%");
            });
        }

        if ($status === 'Ongoing' || $status === 'On Going') {
            // FIX-009: sertakan label legacy 'On Review Evaluator' agar record
            // lama tetap muncul di antrean.
            $query->whereIn('status', [self::STATUS_ON_REVIEW_OHS, self::STATUS_ON_REVIEW_DHOHS, self::STATUS_ON_REVIEW_KTT, 'On Review Evaluator']);
        } elseif ($status === 'Active' || $status === 'Approved') {
            $query->where('status', self::STATUS_APPROVED);
        } elseif ($status === 'Draft') {
            $query->where('status', self::STATUS_DRAFT);
        } elseif ($status) {
            $query->where('status', $status);
        }

        $query->orderBy('created_at', 'desc');

        $paginated = $query->paginate($perPage);

        // SAS URL tidak di-generate di index untuk menghindari N*M HTTP calls ke Azure.
        // blob_url akan di-generate on-demand saat user membuka detail atau preview file.

        return ResponseFormatter::success([
            'data'         => $paginated->items(),
            'current_page' => $paginated->currentPage(),
            'last_page'    => $paginated->lastPage(),
            'total'        => $paginated->total(),
            'per_page'     => $paginated->perPage(),
        ], 'PJOs retrieved successfully');
    }

    // ── SHOW ──────────────────────────────────────────────────────────────────
    public function show(string $id)
    {
        $pjo = CsmsPjo::with(['company', 'ccow', 'files'])->find($id);

        if (!$pjo) {
            return ResponseFormatter::error('PJO not found', 404);
        }

        // Do NOT generate SAS URIs here — that causes N sequential Azure HTTP calls.
        // The frontend uses /preview and /download endpoints on demand instead.

        // FIX-009: normalkan label legacy agar timeline PJO konsisten.
        $pjo->status = $this->normalizePjoStatus($pjo->status);

        // FIX-009: kirim urutan tahap + tahap yang sedang aktif supaya frontend
        // tidak perlu menebak alur dan tahap Evaluator selalu terlihat.
        $current = $pjo->status;
        $stages = [self::STATUS_DRAFT, self::STATUS_ON_REVIEW_DHOHS, self::STATUS_ON_REVIEW_KTT, self::STATUS_APPROVED];
        $currentIndex = array_search($current, $stages, true);

        $timeline = collect($stages)->map(function ($stage, $idx) use ($currentIndex) {
            return [
                'status'  => $stage,
                'label'   => $stage === self::STATUS_ON_REVIEW_DHOHS ? 'On Review D/H OHS (Evaluator)' : $stage,
                'current' => $currentIndex !== false && $idx === $currentIndex,
                'done'    => $currentIndex !== false && $idx < $currentIndex,
            ];
        })->values()->all();

        return ResponseFormatter::success([
            'pjo'      => $pjo,
            'files'    => $pjo->files,
            'timeline' => $timeline,
            'next_statuses' => $this->allowedPjoTransitions()[$current] ?? [],
        ], 'PJO retrieved successfully');
    }

    // ── STORE ─────────────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            // FIX-011: boleh dikosongkan karena backend menggenerasi nomor urut.
            'number_pjo'      => 'nullable|string|max:255',
            'company_id'      => 'nullable|uuid',
            'ccow_id'         => 'nullable|uuid',
            'criteria'        => 'nullable|string|max:255',
            'date_of_birth'   => 'nullable|date',
            'phone'           => 'nullable|string|max:50',
            'email'           => 'nullable|email|max:255',
            'date_submission' => 'nullable|date',
            'submission'      => 'nullable|string|max:255',
            'competence'      => 'nullable|string|max:255',
            'cert_number'     => 'nullable|string|max:255',
            'cert_expiry'     => 'nullable|date',
            // Validate typed files — all optional, max 20MB each
            'sertifikat_pop'             => 'nullable|file|max:20480',
            'sertifikat_pom'             => 'nullable|file|max:20480',
            'sertifikat_pou'             => 'nullable|file|max:20480',
            'sertifikat_ismkp'           => 'nullable|file|max:20480',
            'sertifikat_asmkp'           => 'nullable|file|max:20480',
            'cv'                         => 'nullable|file|max:20480',
            'surat_penunjukan'           => 'nullable|file|max:20480',
            'struktur_organisasi'        => 'nullable|file|max:20480',
            'persyaratan_administratif'  => 'nullable|file|max:20480',
            'surat_pernyataan'           => 'nullable|file|max:20480',
            'sertifikat_lainnya'         => 'nullable|array',
            'sertifikat_lainnya.*'       => 'nullable|file|max:20480',
        ]);

        // Typed file keys and their corresponding type labels
        $typedFileKeys = [
            'sertifikat_pop'             => 'sertifikat_pop',
            'sertifikat_pom'             => 'sertifikat_pom',
            'sertifikat_pou'             => 'sertifikat_pou',
            'sertifikat_ismkp'           => 'sertifikat_ismkp',
            'sertifikat_asmkp'           => 'sertifikat_asmkp',
            'cv'                         => 'cv',
            'surat_penunjukan'           => 'surat_penunjukan',
            'struktur_organisasi'        => 'struktur_organisasi',
            'persyaratan_administratif'  => 'persyaratan_administratif',
            'surat_pernyataan'           => 'surat_pernyataan',
        ];

        // FIX-011: nomor PJO dibuat berurutan otomatis bila tidak dikirim.
        // Format: PJO-{tahun}-{urutan}, contoh PJO-2026-001.
        $numberPjo = trim((string) ($validated['number_pjo'] ?? ''));
        if ($numberPjo === '' || $numberPjo === 'PJO-01') {
            $numberPjo = $this->generateNumberPjo();
        }

        DB::beginTransaction();
        try {
            $pjo = CsmsPjo::create(array_merge($validated, [
                'number_pjo' => $numberPjo,
                'status'     => self::STATUS_DRAFT,
                'created_by' => (string) auth()->id(),
            ]));

            // Upload single typed files
            foreach ($typedFileKeys as $key => $type) {
                if ($request->hasFile($key)) {
                    $this->uploadPjoFile($request->file($key), $pjo->id, $type);
                }
            }

            // Upload multiple sertifikat_lainnya files
            if ($request->hasFile('sertifikat_lainnya')) {
                $files = $request->file('sertifikat_lainnya');
                $filesArray = is_array($files) ? $files : [$files];
                foreach ($filesArray as $file) {
                    $this->uploadPjoFile($file, $pjo->id, 'sertifikat_lainnya');
                }
            }

            // Legacy generic files[] fallback
            if ($request->hasFile('files')) {
                foreach ($request->file('files') as $file) {
                    $this->uploadPjoFile($file, $pjo->id, 'other');
                }
            }

            DB::commit();
            return ResponseFormatter::success(['id' => $pjo->id], 'PJO created successfully', 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseFormatter::error('Gagal menyimpan PJO: ' . $e->getMessage(), 500);
        }
    }

    // ── UPDATE ────────────────────────────────────────────────────────────────
    public function update(Request $request, string $id)
    {
        $pjo = CsmsPjo::find($id);
        if (!$pjo) return ResponseFormatter::error('PJO not found', 404);

        $validated = $request->validate([
            'name'            => 'sometimes|string|max:255',
            'number_pjo'      => 'sometimes|string|max:255',
            'phone'           => 'nullable|string|max:50',
            'email'           => 'nullable|email|max:255',
            'date_submission' => 'nullable|date',
            'date_approved'   => 'nullable|date',
            'status'          => 'sometimes|string|max:50',
            'requested'       => 'nullable|string|max:50',
            'comment'         => 'nullable|string',
            'company_id'      => 'nullable|uuid',
            'ccow_id'         => 'nullable|uuid',
            'date_of_birth'   => 'nullable|date',
            'submission'      => 'nullable|string|max:255',
            'competence'      => 'nullable|string|max:255',
            'cert_number'     => 'nullable|string|max:255',
            'cert_expiry'     => 'nullable|date',
        ]);

        DB::beginTransaction();
        try {
            // FIX-009: lompat tahap. Sebelumnya status bisa langsung Approved
            // dari Draft sehingga tahap Evaluator dilewati tanpa terlihat.
            $allowed = $this->allowedPjoTransitions();
            if (isset($validated['status']) && $validated['status'] !== $pjo->status) {
                $current = $this->normalizePjoStatus($pjo->status);
                $next    = $this->normalizePjoStatus($validated['status']);

                if (! in_array($next, $allowed[$current] ?? [], true)) {
                    DB::rollBack();
                    return ResponseFormatter::error(
                        "Status PJO tidak dapat diubah dari \"{$current}\" ke \"{$next}\". "
                        . 'Ikuti urutan: Draft > On Review D/H OHS (Evaluator) > On Review KTT > Approved.',
                        422
                    );
                }
            }

            if (isset($validated['status'])) {
                $validated['status'] = $this->normalizePjoStatus($validated['status']);
            }

            // FIX-009: requested ikut progressed supaya panel approval tahu tahap berikutnya.
            $requestedMap = [
                self::STATUS_ON_REVIEW_DHOHS => 'Requested Evaluator',
                self::STATUS_ON_REVIEW_KTT   => 'Requested KTT',
                self::STATUS_APPROVED        => 'Approved',
                self::STATUS_DRAFT           => self::STATUS_DRAFT,
            ];
            if (isset($validated['status']) && isset($requestedMap[$validated['status']])) {
                $validated['requested'] = $requestedMap[$validated['status']];
            }
            if (isset($validated['status']) && $validated['status'] === self::STATUS_APPROVED) {
                $validated['date_approved'] ??= now()->toDateString();
            }

            $pjo->update($validated);

            // Logic to create User and link to Company when PJO status becomes Approved
            if (isset($validated['status']) && $validated['status'] === self::STATUS_APPROVED) {
                $company = \App\Models\Company::find($pjo->company_id);
                if ($company) {
                    $checkUser = \App\Models\User::where('email', $pjo->email)->first();
                    if (!$checkUser) {
                        $user = \App\Models\User::create([
                            'name'     => $pjo->name,
                            'email'    => $pjo->email,
                            'password' => bcrypt(env('DEMO_USER_PASSWORD', 'demo-password-change-me')),
                            'role'     => 'csms_vendor',
                        ]);
                    } else {
                        $user = $checkUser;
                    }
                    $company->update([
                        'user_id' => $user->id,
                    ]);
                }
            }

            if ($request->hasFile('files')) {
                foreach ($request->file('files') as $file) {
                    $this->uploadPjoFile($file, $id);
                }
            }

            DB::commit();
            return ResponseFormatter::success(['id' => $id], 'PJO updated successfully');
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseFormatter::error('Gagal memperbarui PJO: ' . $e->getMessage(), 500);
        }
    }

    /**
     * FIX-011: nomor PJO berurutan per tahun. Menghitung PJO yang sudah ada
     * pada tahun berjalan lalu menambah satu, sehingga PJO pertama menjadi
     * PJO-{tahun}-001.
     */
    private function generateNumberPjo(): string
    {
        $year = now()->year;
        $prefix = "PJO-{$year}-";

        $last = CsmsPjo::where('number_pjo', 'like', $prefix . '%')
            ->orderByDesc('number_pjo')
            ->value('number_pjo');

        $next = 1;
        if ($last) {
            $suffix = (int) substr((string) $last, strlen($prefix));
            $next = $suffix + 1;
        }

        return sprintf('%s%03d', $prefix, $next);
    }

    /**
     * FIX-009: "On Review Evaluator" adalah label lama. Normalisasi ke
     * "On Review D/H OHS" supaya timeline dan panel approval konsisten.
     */
    public function normalizePjoStatus(?string $status): string
    {
        return match ($status) {
            'On Review Evaluator', 'On Review DH OHS', 'On Review DHOHS' => self::STATUS_ON_REVIEW_DHOHS,
            'On Review OHS'          => self::STATUS_ON_REVIEW_DHOHS,
            null, ''                 => self::STATUS_DRAFT,
            default                  => $status,
        };
    }

    /**
     * FIX-009: urutan tahap PJO. Tanpa ini, approve bisa dilakukan langsung
     * dari Draft sehingga tahap Evaluator tidak pernah terlihat.
     */
    private function allowedPjoTransitions(): array
    {
        return [
            self::STATUS_DRAFT           => [self::STATUS_ON_REVIEW_DHOHS, self::STATUS_DRAFT],
            self::STATUS_ON_REVIEW_DHOHS => [self::STATUS_ON_REVIEW_KTT, self::STATUS_DRAFT],
            self::STATUS_ON_REVIEW_KTT   => [self::STATUS_APPROVED, self::STATUS_ON_REVIEW_DHOHS, self::STATUS_DRAFT],
            self::STATUS_APPROVED        => [self::STATUS_APPROVED],
        ];
    }

    // ── PREVIEW PJO FILE ─────────────────────────────────────────────────────
    public function previewFile(string $id)
    {
        $file = CsmsPjoFile::find($id);
        if (!$file) abort(404, 'File tidak ditemukan.');

        $filePath = $file->file;
        $fileName = basename($filePath);
        $ext      = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $mimeType = match ($ext) {
            'pdf'         => 'application/pdf',
            'png'         => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            default       => 'application/octet-stream',
        };

        $sas = GetBlobSasUri('aims-cntr', $filePath, 60);
        $url = is_array($sas)
            ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? null)
            : $sas;

        if ($url) {
            $contents = @file_get_contents($url);
            if ($contents !== false) {
                return response($contents, 200, [
                    'Content-Type'        => $mimeType,
                    'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
                    'Cache-Control'       => 'private, max-age=300',
                ]);
            }
        }
        abort(404, 'File tidak dapat diakses.');
    }

    // ── DOWNLOAD PJO FILE ────────────────────────────────────────────────────
    public function downloadFile(string $id)
    {
        $file = CsmsPjoFile::find($id);
        if (!$file) abort(404, 'File tidak ditemukan.');

        $sas = GetBlobSasUri('aims-cntr', $file->file, 60);
        $url = is_array($sas) ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? null) : $sas;
        if ($url) return redirect($url);
        abort(404, 'File tidak ditemukan.');
    }

    // ── DESTROY ───────────────────────────────────────────────────────────────
    public function destroy(string $id)
    {
        $pjo = CsmsPjo::find($id);
        if (!$pjo) return ResponseFormatter::error('PJO not found', 404);
        $pjo->delete();
        return ResponseFormatter::success(null, 'PJO deleted successfully');
    }
}
