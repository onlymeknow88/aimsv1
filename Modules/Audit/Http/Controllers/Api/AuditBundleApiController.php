<?php

namespace Modules\Audit\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Audit\Entities\Audit;
use Modules\Audit\Entities\AuditAnotherAttachment;
use Modules\Audit\Entities\AuditClosingAttendance;
use Modules\Audit\Entities\AuditCriteriaConfirmance;
use Modules\Audit\Entities\AuditCriteriaNonConfirmance;
use Modules\Audit\Entities\AuditEvaluator;
use Modules\Audit\Entities\AuditImplementationActivityDetail;
use Modules\Audit\Entities\AuditImplementationActivityDetailSchedule;
use Modules\Audit\Entities\AuditLocation;
use Modules\Audit\Entities\AuditNoticeLetter;
use Modules\Audit\Entities\AuditOpeningAttendance;
use Modules\Audit\Entities\AuditReportResult;
use Modules\Audit\Entities\AuditResponseAudit;
use Modules\Audit\Entities\AuditTeam;

class AuditBundleApiController extends AuditBaseApiController
{
    public function index(Request $request)
    {
        $category = $request->query('category', 'SMKP');
        $search = $request->query('search', '');
        $status = $request->query('status', '');
        $perPage = min(100, max(1, (int) $request->query('limit', 10)));

        $query = Audit::with(['company', 'auditors.role'])
            ->where('audit_category', $category);
        $this->scopeAudits($query);

        if ($status === 'Draft') {
            $query->where('status', self::STATUS_DRAFT);
        } elseif ($status === 'Ongoing' || $status === 'On Going') {
            $query->whereIn('status', [self::STATUS_ON_PROGRESS, self::STATUS_NEED_REVIEW, self::STATUS_IN_REVIEW, self::STATUS_ON_GOING]);
        } elseif ($status === 'Approved' || $status === 'Active') {
            $query->where('status', self::STATUS_APPROVED);
        } elseif ($status) {
            $query->where('status', $status);
        }

        $query->orderBy('created_at', 'desc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('audit_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhereHas('company', fn($c) => $c->where('company_name', 'like', "%{$search}%"));
            });
        }

        $paginated = $query->paginate($perPage);

        // Agregat persis Smkp/Bundle/Index.php:47-99 newaims —
        // critical/mayor/minor dari non_confirmance->category (sub + children),
        // percent dari node has_point==1. Rekursif N-level (ISO hingga 4+).
        $items = $paginated->getCollection();
        if ($items->isNotEmpty()) {
            $withStats = Audit::with([
                'criteriaModule.criteria.subCriteria' => fn($q) => $q->with([
                    'nonConfirmance', 'children.nonConfirmance',
                    'children.children' => fn($c) => $c->with([
                        'nonConfirmance', 'children' => fn($cc) => $cc->with('nonConfirmance'),
                    ]),
                ]),
            ])->find($items->pluck('id'));
            $statsById = [];
            $walk = function ($nodes, &$critical, &$mayor, &$minor, &$target, &$total) use (&$walk) {
                foreach ($nodes as $n) {
                    if ($n->has_point) {
                        $target += (float) $n->target_point;
                        $total += (float) $n->point;
                    }
                    $ncr = $n->nonConfirmance;
                    if ($ncr) {
                        if ($ncr->category === 'critical') $critical++;
                        elseif ($ncr->category === 'mayor') $mayor++;
                        elseif ($ncr->category === 'minor') $minor++;
                    }
                    $walk($n->children ?? [], $critical, $mayor, $minor, $target, $total);
                }
            };
            foreach ($withStats as $full) {
                $critical = $mayor = $minor = 0;
                $target = $total = 0;
                foreach ($full->criteriaModule?->criteria ?? [] as $criterion) {
                    $walk($criterion->subCriteria ?? [], $critical, $mayor, $minor, $target, $total);
                }
                $statsById[$full->id] = [
                    'critical' => $critical,
                    'mayor' => $mayor,
                    'minor' => $minor,
                    'percent' => $target > 0 ? round(($total / $target) * 100, 2) . ' %' : '0 %',
                ];
            }
            $items->transform(fn($item) => tap($item, function ($item) use ($statsById) {
                foreach ($statsById[$item->id] ?? [] as $k => $v) {
                    $item->setAttribute($k, $v);
                }
            }));
        }

        return ResponseFormatter::success([
            'data' => $items->values(),
            'current_page' => $paginated->currentPage(),
            'last_page' => $paginated->lastPage(),
            'total' => $paginated->total(),
            'per_page' => $paginated->perPage(),
        ], 'Audits retrieved successfully');
    }

    public function show(string $id)
    {
        $audit = Audit::with([
            'company', 'auditors.role', 'evaluators.user',
            'auditPlan.detail', 'implementationActivity.details.schedules',
            'criteriaModule', 'implementationReport.detail',
        ])->find($id);

        if (!$audit) return ResponseFormatter::error('Audit not found', 404);
        if ($deny = $this->denyOutOfScope($id)) return $deny;

        // Progress = rata-rata pemenuhan per tahapan (0-100 per tahap),
        // bukan lagi sekadar % field informasi umum terisi.
        $stages = $this->stageProgress($audit);
        $applicable = array_filter($stages, fn($s) => $s['pct'] !== null);
        $overall = count($applicable) > 0
            ? round(array_sum(array_column($applicable, 'pct')) / count($applicable), 2)
            : 0;
        $audit->setAttribute('progress', $overall);
        $audit->setAttribute('progress_detail', array_values($stages));

        return ResponseFormatter::success($audit, 'Audit retrieved successfully');
    }

    /**
     * Pemenuhan per tahapan audit (FIX-009 UAT).
     * Tiap tahap bernilai 0-100; tahap yang tidak berlaku untuk kategori
     * (location/method/report khusus SMKP) bernilai null & tidak ikut rata-rata.
     */
    private function stageProgress(Audit $audit): array
    {
        $id = $audit->id;
        $isSMKP = ($audit->audit_category ?? '') === 'SMKP';
        $filled = fn($arr, $keys) => count(array_filter($keys, fn($k) => !empty($arr[$k] ?? null)));

        $stages = [];
        // 1. Informasi Umum (7 komponen: 5 field + tim + evaluator)
        $arr = $audit->toArray();
        $stages['info'] = ['key' => 'info', 'label' => 'Informasi Umum',
            'pct' => round($filled($arr, ['company_id', 'audit_type', 'title', 'start_at', 'end_at', 'auditors', 'evaluators']) / 7 * 100, 2)];

        // 2. Master Lokasi (SMKP)
        $stages['location'] = ['key' => 'location', 'label' => 'Master Lokasi',
            'pct' => $isSMKP ? (\Modules\Audit\Entities\AuditLocation::where('audit_id', $id)->exists() ? 100 : 0) : null];

        // 3. Rencana Audit (8 field richtext)
        $plan = $audit->auditPlan?->detail?->toArray() ?? [];
        $stages['plan'] = ['key' => 'plan', 'label' => 'Rencana Audit',
            'pct' => round($filled($plan, ['address', 'site_address', 'purpose', 'audit_scope', 'audit_criteria_reference', 'relevant_document', 'facility', 'reporting_distribution']) / 8 * 100, 2)];

        // 4. Susunan Kegiatan (tanggal + item)
        $hasDate = \Modules\Audit\Entities\AuditImplementationActivityDetail::whereHas('activity', fn($q) => $q->where('audit_id', $id))->exists();
        $hasItem = \Modules\Audit\Entities\AuditImplementationActivityDetailSchedule::whereHas('detail.activity', fn($q) => $q->where('audit_id', $id))->exists();
        $stages['schedule'] = ['key' => 'schedule', 'label' => 'Susunan Kegiatan', 'pct' => ($hasDate ? 50 : 0) + ($hasItem ? 50 : 0)];

        // 5. Berita Acara Tahap Awal (SMKP; 10 field kunci)
        $rep = $audit->implementationReport?->detail?->toArray() ?? [];
        $stages['report'] = ['key' => 'report', 'label' => 'Berita Acara Tahap Awal',
            'pct' => $isSMKP ? round($filled($rep, ['total_man_power', 'audit_risk_severity_id', 'appointment_letter_number', 'letter_date', 'audited_company_id', 'initial_contact_date', 'media', 'auditi_delegation', 'determination_of_eligibility_date', 'eligibility_status']) / 10 * 100, 2) : null];

        // Basis leaf untuk tahap 6-7: sub tanpa anak non-excluded.
        $leafIds = function () use ($id) {
            return DB::table('audit_sub_criteria as sc')
                ->join('audit_criteria as c', 'c.id', '=', 'sc.audit_criteria_id')
                ->join('audit_criteria_modules as m', 'm.id', '=', 'c.audit_criteria_module_id')
                ->where('m.audit_id', $id)
                ->where('sc.excluded', false)
                ->whereNotExists(fn($sq) => $sq->select(DB::raw(1))->from('audit_sub_criteria as k')
                    ->whereColumn('k.parent_id', 'sc.id')->where('k.excluded', false))
                ->pluck('sc.id');
        };

        // 6. Metode & Sampel (SMKP; cakupan leaf bernilai)
        if ($isSMKP) {
            $scorable = DB::table('audit_sub_criteria as sc')
                ->join('audit_criteria as c', 'c.id', '=', 'sc.audit_criteria_id')
                ->join('audit_criteria_modules as m', 'm.id', '=', 'c.audit_criteria_module_id')
                ->where('m.audit_id', $id)->where('sc.excluded', false)->where('sc.has_point', true)
                ->whereNotExists(fn($sq) => $sq->select(DB::raw(1))->from('audit_sub_criteria as k')
                    ->whereColumn('k.parent_id', 'sc.id')->where('k.excluded', false))
                ->pluck('sc.id');
            $withMethod = $scorable->isEmpty() ? 0 : DB::table('audit_sub_criteria_sample_methods')
                ->whereIn('audit_sub_criteria_id', $scorable)->distinct('audit_sub_criteria_id')->count('audit_sub_criteria_id');
            $stages['method'] = ['key' => 'method', 'label' => 'Metode dan Sampel',
                'pct' => $scorable->isEmpty() ? 100 : round($withMethod / $scorable->count() * 100, 2)];
        } else {
            $stages['method'] = ['key' => 'method', 'label' => 'Metode dan Sampel', 'pct' => null];
        }

        // 7. Kriteria Audit (leaf terisi nilai/status)
        $leafCount = $leafIds()->count();
        $scored = $leafCount > 0 ? DB::table('audit_sub_criteria as sc')
            ->join('audit_criteria as c', 'c.id', '=', 'sc.audit_criteria_id')
            ->join('audit_criteria_modules as m', 'm.id', '=', 'c.audit_criteria_module_id')
            ->where('m.audit_id', $id)->where('sc.excluded', false)
            ->whereNotExists(fn($sq) => $sq->select(DB::raw(1))->from('audit_sub_criteria as k')
                ->whereColumn('k.parent_id', 'sc.id')->where('k.excluded', false))
            ->where(fn($q) => $q->whereNotNull('sc.point')->orWhereNotNull('sc.status'))->count() : 0;
        $stages['criteria'] = ['key' => 'criteria', 'label' => 'Kriteria Audit',
            'pct' => $leafCount > 0 ? round($scored / $leafCount * 100, 2) : 100];

        // 8-9. Kesesuaian & Rekomendasi (dari baris confirmance)
        $confs = \Modules\Audit\Entities\AuditCriteriaConfirmance::whereHas('subCriteria.criteria.module', fn($q) => $q->where('audit_id', $id))->get();
        $stages['conformance'] = ['key' => 'conformance', 'label' => 'Kesesuaian',
            'pct' => $confs->isEmpty() ? 0 : round($confs->whereNotNull('subCriteria.description')->filter(fn($c) => !empty($c->subCriteria?->description))->count() / $confs->count() * 100, 2)];
        $stages['fix'] = ['key' => 'fix', 'label' => 'Rekomendasi dan OFI',
            'pct' => $confs->isEmpty() ? 0 : round($confs->filter(fn($c) => !empty($c->fix_recommendation))->count() / $confs->count() * 100, 2)];

        // 10-11. Ketidaksesuaian & Rencana Tindak Lanjut (dari baris NCR)
        $ncrs = AuditCriteriaNonConfirmance::whereHas('subCriteria.criteria.module', fn($q) => $q->where('audit_id', $id))->get();
        $stages['nonconformance'] = ['key' => 'nonconformance', 'label' => 'Ketidaksesuaian',
            'pct' => $ncrs->isEmpty() ? 100 : round($ncrs->filter(fn($n) => !empty($n->problem_description) && !empty($n->fix_action) && !empty($n->due_date))->count() / $ncrs->count() * 100, 2)];
        $stages['fixplan'] = ['key' => 'fixplan', 'label' => 'Rencana Tindak Lanjut',
            'pct' => $ncrs->isEmpty() ? 100 : round($ncrs->filter(fn($n) => !empty($n->root_cause_investigation) && !empty($n->fix_action))->count() / $ncrs->count() * 100, 2)];

        // 12-17. Dokumen unggahan (6 jenis)
        $docs = [
            'docs_notice' => ['Surat Pemberitahuan', AuditNoticeLetter::class],
            'docs_opening' => ['Daftar Hadir Pembukaan', AuditOpeningAttendance::class],
            'docs_closing' => ['Daftar Hadir Penutupan', AuditClosingAttendance::class],
            'docs_response' => ['Respon Audit', AuditResponseAudit::class],
            'docs_report' => ['Laporan Hasil', AuditReportResult::class],
            'docs_attachment' => ['Lampiran Lainnya', AuditAnotherAttachment::class],
        ];
        foreach ($docs as $key => [$label, $model]) {
            $stages[$key] = ['key' => $key, 'label' => $label, 'pct' => $model::where('audit_id', $id)->exists() ? 100 : 0];
        }

        return $stages;
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'audit_category' => 'required|in:SMKP,SMK3,ISO45001,ISO9001,ISO14001',
            'company_id' => 'required|uuid',
            'title' => 'required|string|max:255',
            'audit_type' => 'required|string|max:100',
            'smk3_level' => 'nullable|string|max:50',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after_or_equal:start_at',
        ]);

        // Mitra hanya boleh membuat audit untuk perusahaannya sendiri.
        if (is_array($scope = $this->visibleCompanyIds()) && !in_array($validated['company_id'], $scope, true)) {
            return ResponseFormatter::error('Anda tidak berhak membuat audit untuk perusahaan ini.', 403);
        }

        DB::beginTransaction();
        try {
            $id = $this->newUuid();
            $audit = new Audit($validated);
            $audit->id = $id;
            $audit->audit_number = $this->generateAuditNumber($validated['audit_category'], $validated['company_id']);
            $audit->status = self::STATUS_DRAFT;
            $audit->created_by = (string) auth()->id();
            $audit->save();

            $plan = $audit->auditPlan()->create(['status' => self::STATUS_DRAFT]);
            $plan->detail()->create([]);
            $audit->implementationActivity()->create([]);
            $module = $audit->criteriaModule()->create([]);
            $report = $audit->implementationReport()->create([]);
            $report->detail()->create([]);
            $this->snapshotCriteria($audit, $module->id);

            DB::commit();
            return ResponseFormatter::success(['id' => $id, 'audit_number' => $audit->audit_number], 'Audit created successfully', 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseFormatter::error('Gagal menyimpan audit: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Snapshot master kriteria → audit_criteria*.
     * Perbaikan bug newaims Smk3/Create.php:101-156 (children diakses walau
     * parent terfilter-out → undefined variable): di sini subtree dilewati
     * utuh saat node tidak lolos filter level.
     */
    public function snapshotCriteria(\Modules\Audit\Entities\Audit $audit, ?string $moduleId = null): int
    {
        $moduleId ??= $audit->criteriaModule()->firstOrCreate([])->id;
        $masters = \Modules\Audit\Entities\AuditMasterCriteria::with([
            'subCriteria' => fn($q) => $q->whereNull('parent_id')->with(['children.children.children', 'listPoints', 'children.listPoints']),
        ])->where('audit_category', $audit->audit_category)->get();

        $count = 0;
        foreach ($masters as $mc) {
            $criteria = \Modules\Audit\Entities\AuditCriteria::create([
                'audit_criteria_module_id' => $moduleId,
                'title' => $mc->title,
                'element_value' => $mc->element_value,
            ]);
            foreach ($mc->subCriteria as $ms) {
                $count += $this->snapshotSub($audit, $criteria->id, null, $ms) ? 1 : 0;
            }
        }
        return $count;
    }

    private function snapshotSub(\Modules\Audit\Entities\Audit $audit, string $criteriaId, ?string $parentId, \Modules\Audit\Entities\AuditMasterSubCriteria $ms): bool
    {
        if ($audit->audit_category === 'SMK3' && $ms->smk3_level !== null && $audit->smk3_level !== null
            && (int) $ms->smk3_level > (int) $audit->smk3_level) {
            return false;
        }
        $sub = \Modules\Audit\Entities\AuditSubCriteria::create([
            'audit_criteria_id' => $criteriaId,
            'parent_id' => $parentId,
            'title' => $ms->title,
            'has_point' => $ms->has_point,
            'max_point' => $ms->max_point,
            'target_point' => $ms->target_point,
        ]);
        foreach ($ms->listPoints as $mp) {
            \Modules\Audit\Entities\AuditSubCriteriaPoint::create([
                'audit_sub_criteria_id' => $sub->id,
                'point' => $mp->point,
                'tooltip' => $mp->tooltip,
            ]);
        }
        foreach ($ms->children as $child) {
            $this->snapshotSub($audit, $criteriaId, $sub->id, $child);
        }
        return true;
    }

    public function importCriteria(string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $audit = Audit::find($id);
        if (!$audit) return ResponseFormatter::error('Audit not found', 404);
        DB::beginTransaction();
        try {
            $module = $audit->criteriaModule()->firstOrCreate([]);
            foreach ($module->criteria as $criteria) {
                \Modules\Audit\Entities\AuditSubCriteria::where('audit_criteria_id', $criteria->id)->delete();
                $criteria->delete();
            }
            $count = $this->snapshotCriteria($audit, $module->id);
            DB::commit();
            return ResponseFormatter::success(['imported' => $count], 'Criteria imported');
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseFormatter::error('Gagal import kriteria: ' . $e->getMessage(), 500);
        }
    }

    public function updateStatus(Request $request, string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $validated = $request->validate([
            'status' => 'required|string|in:Draft,On Progress,Need Review,In Review,Approved,Rejected,Rejected With Notes,ON_GOING',
            'evaluator_ids' => 'nullable|array',
            'evaluator_ids.*' => 'uuid|exists:users,id',
        ]);

        $audit = Audit::find($id);
        if (!$audit) return ResponseFormatter::error('Audit not found', 404);

        DB::beginTransaction();
        try {
            $audit->update(['status' => $validated['status']]);
            if (array_key_exists('evaluator_ids', $validated) && is_array($validated['evaluator_ids'])) {
                // Sinkronisasi penuh: hapus evaluator yang dilepas, tambah yang baru.
                // (Dulu hanya firstOrCreate sehingga nama yang dihapus tetap muncul.)
                AuditEvaluator::where('audit_id', $id)->whereNotIn('user_id', $validated['evaluator_ids'])->delete();
                foreach ($validated['evaluator_ids'] as $userId) {
                    AuditEvaluator::firstOrCreate(['audit_id' => $id, 'user_id' => $userId]);
                }
            }
            DB::commit();
            $this->notifyAuditUsers($id,
                "AIMS - Audit - Status Berubah: {$audit->audit_number}",
                "Status audit {$audit->audit_number} ({$audit->title}) berubah menjadi {$validated['status']}. Silakan periksa di AIMS."
            );
            return ResponseFormatter::success(['status' => $audit->status], 'Status updated successfully');
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseFormatter::error('Gagal update status: ' . $e->getMessage(), 500);
        }
    }

    public function storeTeam(Request $request, string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $validated = $request->validate([
            'audit_team_role_id' => 'required|uuid|exists:audit_team_roles,id',
            'name' => 'required|string|max:255',
            'registration_number' => 'nullable|string|max:100',
        ]);

        $audit = Audit::find($id);
        if (!$audit) return ResponseFormatter::error('Audit not found', 404);

        $team = $audit->auditors()->create($validated);
        return ResponseFormatter::success($team, 'Team member added', 201);
    }

    public function destroyTeam(string $id, string $teamId)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $team = AuditTeam::where('audit_id', $id)->where('id', $teamId)->first();
        if (!$team) return ResponseFormatter::error('Team member not found', 404);
        $team->delete();
        return ResponseFormatter::success(null, 'Team member deleted');
    }

    public function update(Request $request, string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $audit = Audit::find($id);
        if (!$audit) return ResponseFormatter::error('Audit not found', 404);
        if ($audit->status === self::STATUS_APPROVED) {
            return ResponseFormatter::error('Audit yang sudah Approved tidak dapat diubah', 422);
        }
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'company_id' => 'sometimes|uuid|exists:companies,id',
            'audit_type' => 'sometimes|string|max:100',
            'start_at' => 'sometimes|date',
            'end_at' => 'sometimes|date',
        ]);
        $start = $validated['start_at'] ?? $audit->start_at;
        $end = $validated['end_at'] ?? $audit->end_at;
        if ($start && $end && strtotime($end) < strtotime($start)) {
            return ResponseFormatter::error('Tanggal selesai tidak boleh sebelum tanggal mulai', 422);
        }
        // Nomor audit sengaja tidak diregenerasi agar referensi dokumen yang sudah terbit tidak berubah.
        $audit->update($validated);
        return ResponseFormatter::success($audit->fresh(['company']), 'Audit updated successfully');
    }

    public function destroy(string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $audit = Audit::find($id);
        if (!$audit) return ResponseFormatter::error('Audit not found', 404);
        if ($audit->status !== self::STATUS_DRAFT) {
            return ResponseFormatter::error('Hanya bundle Draft yang dapat dihapus', 422);
        }
        $audit->delete();
        return ResponseFormatter::success(null, 'Audit deleted successfully');
    }

    public function bulkDestroy(Request $request)
    {
        $ids = $request->input('ids', []);
        if (empty($ids)) return ResponseFormatter::error('Pilih data terlebih dahulu', 422);
        $draftIds = Audit::whereIn('id', $ids)->where('status', self::STATUS_DRAFT)->pluck('id')->toArray();
        if (empty($draftIds)) return ResponseFormatter::error('Hanya bundle Draft yang dapat dihapus', 422);
        Audit::whereIn('id', $draftIds)->delete();
        return ResponseFormatter::success(['deleted_ids' => $draftIds], 'Bundle Draft terpilih berhasil dihapus');
    }
}
