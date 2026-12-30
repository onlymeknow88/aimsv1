<?php

namespace Modules\Audit\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Audit\Entities\Audit;
use Modules\Audit\Entities\AuditCriteriaNonConfirmance;
use Modules\Audit\Entities\AuditImplementationActivity;
use Modules\Audit\Entities\AuditImplementationActivityDetail;
use Modules\Audit\Entities\AuditImplementationActivityDetailSchedule;
use Modules\Audit\Entities\AuditSubCriteria;

class AuditWorkflowApiController extends AuditBaseApiController
{
    /**
     * Normalisasi status ke bentuk kanonis (Confirmance / Non Confirmance /
     * Non Relation) secara case-insensitive. Data lama tersimpan lowercase
     * ("non confirmance") sehingga tanpa ini request ditolak 422 dan NCR
     * tidak pernah terbentuk.
     */
    protected function normalizeStatus(Request $request): void
    {
        $raw = $request->input('status');
        if (!is_string($raw)) return;
        $map = [
            'confirmance' => 'Confirmance',
            'non confirmance' => 'Non Confirmance',
            'non relation' => 'Non Relation',
        ];
        $key = strtolower(trim($raw));
        if (isset($map[$key])) {
            $request->merge(['status' => $map[$key]]);
        }
    }
    // ── PLAN ──
    public function getPlan(string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $audit = Audit::with(['company', 'auditors.role', 'auditPlan.detail'])->find($id);
        if (!$audit) return ResponseFormatter::error('Audit not found', 404);
        $excludedIds = DB::table('audit_sub_criteria as sc')
            ->join('audit_criteria as c', 'c.id', '=', 'sc.audit_criteria_id')
            ->join('audit_criteria_modules as m', 'm.id', '=', 'c.audit_criteria_module_id')
            ->where('m.audit_id', $id)
            ->where('sc.excluded', true)
            ->pluck('sc.id');
        return ResponseFormatter::success([
            'plan' => $audit->auditPlan,
            'audit' => $audit,
            'excluded_criteria_ids' => $excludedIds,
        ], 'Plan retrieved');
    }

    public function updatePlan(Request $request, string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $validated = $request->validate([
            'address' => 'nullable|string',
            'site_address' => 'nullable|string',
            'purpose' => 'nullable|string',
            'audit_scope' => 'nullable|string',
            'audit_criteria_reference' => 'nullable|string',
            'relevant_document' => 'nullable|string',
            'facility' => 'nullable|string',
            'reporting_distribution' => 'nullable|string',
            'exceptions' => 'nullable|array',
            'company_id' => 'nullable|uuid|exists:companies,id',
        ]);

        $audit = Audit::with('auditPlan.detail')->find($id);
        if (!$audit || !$audit->auditPlan) return ResponseFormatter::error('Plan not found', 404);

        DB::beginTransaction();
        try {
            $audit->auditPlan->detail->update(collect($validated)->except(['exceptions', 'company_id'])->toArray());
            // Perusahaan bisa diganti dari halaman Rencana Audit. Nomor audit sengaja tidak
            // diregenerasi agar referensi dokumen yang sudah terbit tidak berubah.
            if (!empty($validated['company_id']) && $validated['company_id'] !== $audit->company_id) {
                $audit->update(['company_id' => $validated['company_id']]);
            }
            if (array_key_exists('exceptions', $validated)) {
                // Ambil ID dulu baru update: MySQL (1093) menolak UPDATE ... WHERE id IN (SELECT ... tabel yang sama).
                $ids = DB::table('audit_sub_criteria as sc')
                    ->join('audit_criteria as c', 'c.id', '=', 'sc.audit_criteria_id')
                    ->join('audit_criteria_modules as m', 'm.id', '=', 'c.audit_criteria_module_id')
                    ->where('m.audit_id', $audit->id)
                    ->pluck('sc.id');
                DB::table('audit_sub_criteria')->whereIn('id', $ids)->update(['excluded' => false]);
                if (!empty($validated['exceptions'])) {
                    AuditSubCriteria::whereIn('id', $validated['exceptions'])->update(['excluded' => true]);
                }
            }
            DB::commit();
            return ResponseFormatter::success(null, 'Plan updated');
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseFormatter::error('Gagal update plan: ' . $e->getMessage(), 500);
        }
    }

    // ── SCHEDULE ──
    public function getSchedule(string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $activity = AuditImplementationActivity::with(['details.schedules.auditors', 'details.schedules.subCriteria', 'details.schedules.locations'])
            ->where('audit_id', $id)->first();
        return ResponseFormatter::success($activity, 'Schedule retrieved');
    }

    public function storeScheduleDate(Request $request, string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $validated = $request->validate(['date' => 'required|date']);
        $activity = AuditImplementationActivity::firstOrCreate(['audit_id' => $id]);
        $detail = $activity->details()->create(['date' => $validated['date']]);
        return ResponseFormatter::success($detail, 'Activity date added', 201);
    }

    public function destroyScheduleDate(string $id, string $dateId)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $detail = AuditImplementationActivityDetail::whereHas('activity', fn($q) => $q->where('audit_id', $id))
            ->where('id', $dateId)->first();
        if (!$detail) return ResponseFormatter::error('Date not found', 404);
        $detail->delete();
        return ResponseFormatter::success(null, 'Activity date deleted');
    }

    public function storeSchedule(Request $request, string $id, string $dateId)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $validated = $request->validate([
            'start_time' => 'required',
            'end_time' => 'required',
            'schedule_activity_type' => 'required|string',
            'title' => 'nullable|string',
            'description' => 'nullable|string',
            'location' => 'nullable|string',
            'method' => 'nullable|string',
            'auditor' => 'nullable|string',
            'auditee' => 'nullable|string',
            'auditor_ids' => 'nullable|array',
            'criteria_ids' => 'nullable|array',
            'location_ids' => 'nullable|array',
            'location_ids.*' => 'uuid|exists:audit_locations,id',
        ], [
            'start_time.required' => 'Jam mulai wajib diisi.',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'schedule_activity_type.required' => 'Tipe kegiatan wajib dipilih.',
        ]);

        $detail = AuditImplementationActivityDetail::whereHas('activity', fn($q) => $q->where('audit_id', $id))
            ->where('id', $dateId)->first();
        if (!$detail) return ResponseFormatter::error('Date not found', 404);

        DB::beginTransaction();
        try {
            $schedule = $detail->schedules()->create(collect($validated)->except(['auditor_ids', 'criteria_ids', 'location_ids'])->toArray());
            if (!empty($validated['auditor_ids'])) $schedule->auditors()->sync($validated['auditor_ids']);
            if (!empty($validated['criteria_ids'])) $schedule->subCriteria()->sync($validated['criteria_ids']);
            if (array_key_exists('location_ids', $validated) && is_array($validated['location_ids'])) {
                $schedule->locations()->sync($validated['location_ids']);
            }
            DB::commit();
            return ResponseFormatter::success($schedule, 'Schedule added', 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseFormatter::error('Gagal simpan jadwal: ' . $e->getMessage(), 500);
        }
    }

    public function destroySchedule(string $id, string $scheduleId)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $schedule = AuditImplementationActivityDetailSchedule::whereHas('detail.activity', fn($q) => $q->where('audit_id', $id))
            ->where('id', $scheduleId)->first();
        if (!$schedule) return ResponseFormatter::error('Schedule not found', 404);
        $schedule->delete();
        return ResponseFormatter::success(null, 'Schedule deleted');
    }

    public function updateSchedule(Request $request, string $id, string $scheduleId)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $validated = $request->validate([
            'start_time' => 'required',
            'end_time' => 'required',
            'schedule_activity_type' => 'required|string',
            'title' => 'nullable|string',
            'description' => 'nullable|string',
            'location' => 'nullable|string',
            'method' => 'nullable|string',
            'auditor' => 'nullable|string',
            'auditee' => 'nullable|string',
            'auditor_ids' => 'nullable|array',
            'criteria_ids' => 'nullable|array',
            'location_ids' => 'nullable|array',
            'location_ids.*' => 'uuid|exists:audit_locations,id',
        ], [
            'start_time.required' => 'Jam mulai wajib diisi.',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'schedule_activity_type.required' => 'Tipe kegiatan wajib dipilih.',
        ]);

        $schedule = AuditImplementationActivityDetailSchedule::with(['auditors', 'subCriteria'])
            ->whereHas('detail.activity', fn($q) => $q->where('audit_id', $id))
            ->where('id', $scheduleId)->first();
        if (!$schedule) return ResponseFormatter::error('Schedule not found', 404);

        DB::beginTransaction();
        try {
            $schedule->update(collect($validated)->except(['auditor_ids', 'criteria_ids', 'location_ids'])->toArray());
            if (array_key_exists('auditor_ids', $validated)) $schedule->auditors()->sync($validated['auditor_ids'] ?? []);
            if (array_key_exists('criteria_ids', $validated)) $schedule->subCriteria()->sync($validated['criteria_ids'] ?? []);
            if (array_key_exists('location_ids', $validated) && is_array($validated['location_ids'])) {
                $schedule->locations()->sync($validated['location_ids']);
            }
            DB::commit();
            return ResponseFormatter::success($schedule->fresh(['auditors', 'subCriteria']), 'Schedule updated');
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseFormatter::error('Gagal ubah jadwal: ' . $e->getMessage(), 500);
        }
    }

    // ── CRITERIA SCORING ──
    public function getCriteria(Request $request, string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        // FIX-015 UAT: ?include_excluded=1 memuat juga sub yang dikecualikan
        // (untuk dropdown Pengecualian di Rencana Audit — tanpa ini pilihan
        // yang sudah disimpan hilang dari opsi saat reload).
        $withExcluded = $request->boolean('include_excluded');
        $child = $withExcluded ? 'allChildren' : 'children';
        $subRel = $withExcluded ? 'allSubCriteria' : 'subCriteria';
        $audit = Audit::with(["criteriaModule.criteria.{$subRel}" => function ($q) use ($withExcluded, $child) {
            // Muat relasi NCR/konfirmasi hingga 3 level agar temuan di
            // anak/cucu sub-kriteria ikut tampil di FixPlan & NonConformance.
            if (!$withExcluded) $q->where('excluded', false);
            $q->with([
                "{$child}.{$child}.{$child}",
                "{$child}.{$child}.nonConfirmance", "{$child}.{$child}.confirmance",
                "{$child}.nonConfirmance", "{$child}.confirmance",
                'locations', 'confirmance', 'nonConfirmance',
            ])->orderBy('created_at');
        }])->find($id);
        if (!$audit) return ResponseFormatter::error('Audit not found', 404);
        // FIX-014 UAT: urutkan tree berdasar kode (romawi-aware) agar Elemen,
        // Sub, dan Sub-sub selalu runtut sesuai Laporan Audit.
        if ($audit->criteriaModule) {
            $sorted = $audit->criteriaModule->criteria->sort(fn($a, $b) => self::compareCodes($a->title, $b->title))->values();
            foreach ($sorted as $c) {
                // Samakan key relasi agar FE tidak bercabang: allSubCriteria ->
                // subCriteria, allChildren -> children.
                if ($c->relationLoaded('allSubCriteria')) {
                    $c->setRelation('subCriteria', self::sortNodes($c->allSubCriteria));
                    $c->unsetRelation('allSubCriteria');
                } else {
                    $c->setRelation('subCriteria', self::sortNodes($c->subCriteria ?? collect()));
                }
            }
            $audit->criteriaModule->setRelation('criteria', $sorted);
        }
        return ResponseFormatter::success($audit->criteriaModule, 'Criteria retrieved');
    }

    private static function sortNodes($nodes)
    {
        $sorted = collect($nodes)->sort(fn($a, $b) => self::compareCodes($a->title ?? '', $b->title ?? ''))->values();
        foreach ($sorted as $n) {
            // Normalisasi allChildren -> children agar key JSON seragam.
            if ($n->relationLoaded('allChildren')) {
                $n->setRelation('children', self::sortNodes($n->allChildren));
                $n->unsetRelation('allChildren');
            } elseif ($n->relationLoaded('children')) {
                $n->setRelation('children', self::sortNodes($n->children));
            }
        }
        return $sorted;
    }

    private static function compareCodes(?string $ta, ?string $tb): int
    {
        $pa = explode('.', preg_split('/\s+/', trim((string) $ta))[0] ?? '');
        $pb = explode('.', preg_split('/\s+/', trim((string) $tb))[0] ?? '');
        $l = max(count($pa), count($pb));
        for ($i = 0; $i < $l; $i++) {
            if (!isset($pa[$i])) return -1;
            if (!isset($pb[$i])) return 1;
            $d = self::compareSeg($pa[$i], $pb[$i]);
            if ($d !== 0) return $d;
        }
        return 0;
    }

    private static function compareSeg(string $a, string $b): int
    {
        $ra = (bool) preg_match('/^[IVXLCDM]+$/i', $a);
        $rb = (bool) preg_match('/^[IVXLCDM]+$/i', $b);
        if ($ra && $rb) return self::romanVal($a) <=> self::romanVal($b);
        if ($ra !== $rb) return $ra ? -1 : 1;
        if (is_numeric($a) && is_numeric($b)) return ((float) $a) <=> ((float) $b);
        return strcmp($a, $b);
    }

    private static function romanVal(string $r): int
    {
        $map = ['I' => 1, 'V' => 5, 'X' => 10, 'L' => 50, 'C' => 100, 'D' => 500, 'M' => 1000];
        $v = 0;
        $prev = 0;
        foreach (str_split(strtoupper($r)) as $ch) {
            $cur = $map[$ch] ?? 0;
            $v += $cur > $prev ? $cur - 2 * $prev : $cur;
            $prev = $cur;
        }
        return $v;
    }

    public function getSubCriteria(string $id, string $subId)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $sub = AuditSubCriteria::with(['children', 'points', 'locations.location', 'confirmance', 'nonConfirmance', 'sampleMethods', 'criteria'])->find($subId);
        if (!$sub) return ResponseFormatter::error('Sub criteria not found', 404);
        // Node dengan anak bersifat agregat — form detail hanya untuk leaf (tanpa children).
        if ($sub->children()->where('excluded', false)->exists()) {
            return ResponseFormatter::error('Kriteria ini memiliki sub-kriteria anak. Silakan buka salah satu anak untuk mengisi nilai.', 400);
        }
        $parents = [];
        $node = $sub;
        while ($node->parent_id) {
            $node = AuditSubCriteria::find($node->parent_id);
            if (!$node) break;
            array_unshift($parents, ['id' => $node->id, 'title' => $node->title]);
        }
        $audit = Audit::with('auditors.role')->find($id);
        return ResponseFormatter::success([
            'sub' => $sub,
            'parents' => $parents,
            'teams' => $audit?->auditors ?? [],
            'locations' => \Modules\Audit\Entities\AuditLocation::where('audit_id', $id)->get(),
            'location_rows' => \Modules\Audit\Entities\AuditSubCriteriaLocation::with('location')->where('audit_sub_criteria_id', $subId)->get(),
            'methods' => \Modules\Audit\Entities\AuditMethod::orderBy('name')->get(),
        ], 'Sub criteria retrieved');
    }

    // ── METHOD & SAMPLE (SMKP) ──
    public function storeSampleMethod(Request $request, string $id, string $subId)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $validated = $request->validate([
            'audit_method_id' => 'required|uuid|exists:audit_methods,id',
            'sample' => 'nullable|string',
        ]);
        $sub = AuditSubCriteria::find($subId);
        if (!$sub) return ResponseFormatter::error('Sub criteria not found', 404);
        $sub->sampleMethods()->syncWithoutDetaching([$validated['audit_method_id'] => ['sample' => $validated['sample'] ?? null]]);
        return ResponseFormatter::success(null, 'Sample method added', 201);
    }

    public function destroySampleMethod(string $id, string $subId, string $methodId)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $sub = AuditSubCriteria::find($subId);
        if (!$sub) return ResponseFormatter::error('Sub criteria not found', 404);
        $sub->sampleMethods()->detach($methodId);
        return ResponseFormatter::success(null, 'Sample method removed');
    }

    public function updateSampleMethod(Request $request, string $id, string $subId, string $methodId)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $validated = $request->validate(['sample' => 'nullable|string']);
        $sub = AuditSubCriteria::find($subId);
        if (!$sub) return ResponseFormatter::error('Sub criteria not found', 404);
        if (!$sub->sampleMethods()->where('audit_methods.id', $methodId)->exists()) {
            return ResponseFormatter::error('Sample method not found', 404);
        }
        $sub->sampleMethods()->updateExistingPivot($methodId, ['sample' => $validated['sample'] ?? null]);
        return ResponseFormatter::success(null, 'Sample method updated');
    }

    // ── IMPLEMENTATION REPORT (SMKP) ──
    public function getReport(string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $audit = Audit::with([
            'company', 'auditors.role',
            'implementationReport.detail.eligibilities',
            'implementationReport.detail.safetyPerformances',
            'implementationReport.detail.adjustmentFactors',
            'implementationReport.detail.auditManDays',
        ])->find($id);
        if (!$audit) return ResponseFormatter::error('Audit not found', 404);
        $report = $audit->implementationReport;
        if ($report?->detail) {
            $tables = \Illuminate\Support\Facades\DB::table('audit_report_data_tables')
                ->where('report_detail_id', $report->detail->id)->pluck('rows', 'table_key');
            $report->detail->setAttribute('data_tables', $tables->map(fn($r) => json_decode($r, true) ?? []));
        }
        return ResponseFormatter::success($report, 'Report retrieved');
    }

    public function updateReport(Request $request, string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $audit = Audit::with('implementationReport.detail')->find($id);
        if (!$audit || !$audit->implementationReport) return ResponseFormatter::error('Report not found', 404);
        $detail = $audit->implementationReport->detail;

        $validated = $request->validate([
            'company_id' => 'nullable|uuid',
            'permission_type' => 'nullable|string|max:255',
            'commodity_type' => 'nullable|string|max:255',
            'total_man_power' => 'nullable|integer|min:0',
            'audit_risk_severity_id' => 'nullable|uuid',
            'head_company_id' => 'nullable|uuid',
            'appointment_letter_number' => 'nullable|string|max:255',
            'letter_date' => 'nullable|date',
            'audited_company_id' => 'nullable|uuid',
            'initial_contact_date' => 'nullable|date',
            'media' => 'nullable|string|max:255',
            'auditi_delegation' => 'nullable|string|max:255',
            'auditi_delegation_position' => 'nullable|string|max:255',
            'determination_of_eligibility_date' => 'nullable|date',
            'organizational_profile' => 'nullable|string|max:50',
            'risk_profile' => 'nullable|string|max:50',
            'safety_performance_data' => 'nullable|string|max:50',
            'auditi_collaboration' => 'nullable|string|max:50',
            'time_availability' => 'nullable|string|max:50',
            'other_resources_availability' => 'nullable|string|max:50',
            'fulfillment_of_safety' => 'nullable|string|max:50',
            'eligibility_status' => 'nullable|string|max:255',
            'adequacy_company_id' => 'nullable|uuid',
            'element_1' => 'nullable|string|max:50',
            'element_2' => 'nullable|string|max:50',
            'element_3' => 'nullable|string|max:50',
            'element_4' => 'nullable|string|max:50',
            'element_5' => 'nullable|string|max:50',
            'element_6' => 'nullable|string|max:50',
            'element_7' => 'nullable|string|max:50',
            'evaluation_of_documentation' => 'nullable|string|max:255',
            'audited_company_id_2' => 'nullable|uuid',
            'proven_by' => 'nullable|string|max:255',
            'company_form_number' => 'nullable|string|max:255',
            'risk_of_present_year' => 'nullable|string|max:20',
            'risk_of_future_year' => 'nullable|string|max:20',
            'trend_factor_year' => 'nullable|string|max:20',
            'trend_location_year' => 'nullable|string|max:20',
            'trend_activity_year' => 'nullable|string|max:20',
            'trend_position_year' => 'nullable|string|max:20',
            'trend_deviation_year' => 'nullable|string|max:20',
            'trend_factors_causing_year' => 'nullable|string|max:20',
            'mining_equipment_work_year' => 'nullable|string|max:20',
            'key_leading_indicator_year' => 'nullable|string|max:20',
            'internal_audit_year' => 'nullable|string|max:20',
            'previous_period_year' => 'nullable|string|max:20',
            'internal_audit_verification_year' => 'nullable|string|max:20',
            'achievement_assessment_verification_year' => 'nullable|string|max:20',
            'data_audit_1' => 'nullable|string',
            'data_audit_2' => 'nullable|string',
            'data_audit_3' => 'nullable|string',
            'data_audit_4' => 'nullable|string',
            'data_audit_5' => 'nullable|string',
            'data_audit_6' => 'nullable|string',
            'data_audit_7' => 'nullable|string',
            'data_audit_8' => 'nullable|string',
            'data_audit_9' => 'nullable|string',
            'data_audit_10' => 'nullable|string',
            'sampling_plan_number' => 'nullable|string|max:255',
            'audit_conformity_number' => 'nullable|string|max:255',
            'audit_non_conformity_number' => 'nullable|string|max:255',
            'non_conformity_recapitulation_number' => 'nullable|string|max:255',
            'follow_up_plan_number' => 'nullable|string|max:255',
            'recommendation_number' => 'nullable|string|max:255',
            'meeting_recording_number' => 'nullable|string|max:255',
            'initial_implementation_date' => 'nullable|date',
            'safety_values' => 'nullable|array',
            'adjustment_values' => 'nullable|array',
            'unlock_tahap2' => 'nullable|boolean',
            'certified_reduction' => 'nullable|boolean',
            'data_tables' => 'nullable|array',
        ]);

        DB::beginTransaction();
        try {
            $detail->update(collect($validated)->except(['safety_values', 'adjustment_values'])->toArray());
            // Parity newaims Smkp/ImplementationReport/Index.php:295,305,409,411 —
            // kedua status ini computed & disabled di blade, bukan input bebas.
            // FIX-010 UAT (Ref 6-9): kosakata standar acuan — Tersedia/
            // Tidak Tersedia -> Layak/Tidak Layak; Lengkap/Tidak Lengkap ->
            // Dapat Dilanjutkan/Tidak Dapat Dilanjutkan. Kosong -> null.
            $detail->eligibility_status = self::autoTernary([
                $detail->fulfillment_of_safety, $detail->other_resources_availability,
                $detail->time_availability, $detail->auditi_collaboration,
                $detail->safety_performance_data, $detail->risk_profile,
                $detail->organizational_profile,
            ], 'Tidak Tersedia', 'Layak', 'Tidak Layak');
            $detail->evaluation_of_documentation = self::autoTernary([
                $detail->element_1, $detail->element_2, $detail->element_3,
                $detail->element_4, $detail->element_5, $detail->element_6,
                $detail->element_7,
            ], 'Tidak Lengkap', 'Dapat Dilanjutkan', 'Tidak Dapat Dilanjutkan');
            // Tombol eksplisit Lanjut Audit Tahap 2 (Ref 9): hanya bisa dibuka
            // bila evaluasi sudah Dapat Dilanjutkan.
            if ($request->boolean('unlock_tahap2') && $detail->evaluation_of_documentation === 'Dapat Dilanjutkan') {
                $detail->tahap2_unlocked = true;
            }
            $detail->save();
            foreach (($validated['safety_values'] ?? []) as $safetyId => $value) {
                $detail->safetyPerformances()->syncWithoutDetaching([$safetyId => ['value' => $value]]);
            }
            foreach (($validated['adjustment_values'] ?? []) as $adjId => $value) {
                $detail->adjustmentFactors()->syncWithoutDetaching([$adjId => ['value' => $value]]);
            }
            // FIX-023/024 UAT: tabel dinamis (repeater) — ganti utuh per key.
            if (array_key_exists('data_tables', $validated) && is_array($validated['data_tables'])) {
                foreach ($validated['data_tables'] as $key => $rows) {
                    if (!is_string($key) || $key === '' || !is_array($rows)) continue;
                    \Illuminate\Support\Facades\DB::table('audit_report_data_tables')->updateOrInsert(
                        ['report_detail_id' => $detail->id, 'table_key' => substr($key, 0, 60)],
                        ['id' => (string) \Illuminate\Support\Str::uuid(), 'rows' => json_encode(array_values($rows)),
                         'created_at' => now(), 'updated_at' => now()]
                    );
                }
            }

            if ($detail->total_man_power && $detail->audit_risk_severity_id) {
                $auditorCount = max(1, $audit->auditors()->count());
                // FIX-025 UAT: penyesuaian = jumlah kondisi Ya (+1 hari per kondisi).
                $adjCount = count(array_filter(
                    $validated['adjustment_values'] ?? [],
                    fn($v) => (string) $v === '1'
                ));
                try {
                    $calc = $this->calculateMandays(
                        (int) $detail->total_man_power,
                        $detail->audit_risk_severity_id,
                        $auditorCount,
                        $adjCount,
                        (bool) ($validated['certified_reduction'] ?? $detail->certified_reduction ?? false)
                    );
                    $detail->update([
                        'audit_man_days_id' => $calc['mandays_id'],
                        'total_auditor' => $auditorCount,
                        'man_days' => $calc['mandays'],
                        'adjustment' => $calc['adjustment_factor'],
                        'certified_reduction' => (bool) ($validated['certified_reduction'] ?? $detail->certified_reduction ?? false),
                        'total_man_days' => $calc['final'],
                        'first_step_total_man_days' => $calc['first_step'],
                        'second_step_total_man_days' => $calc['second_step'],
                    ]);
                } catch (\Throwable $ignored) {
                }
            }
            DB::commit();
            return ResponseFormatter::success($detail->fresh(), 'Report updated');
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseFormatter::error('Gagal update report: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Status otomatis ternary: null bila masih ada penentu yang kosong,
     * $negative bila salah satunya bernilai buruk, selain itu $positive.
     */
    private static function autoTernary(array $vals, string $bad, string $positive, ?string $negative = null): ?string
    {
        foreach ($vals as $v) {
            if ($v === null || $v === '') return null;
        }
        return in_array($bad, $vals, true) ? ($negative ?? $bad) : $positive;
    }

    /**
     * FIX-022 UAT — optimistic locking: tolak penyimpanan bila data berubah
     * sejak dimuat (FE mengirim expected_updated_at). 409 + pesan jelas
     * agar tidak ada input yang hilang diam-diam saat multi-user.
     */
    protected function checkConflict(Request $request, $model)
    {
        if (!$request->filled('expected_updated_at') || !$model) return null;
        $current = $model->updated_at ? strtotime((string) $model->updated_at) : null;
        $expected = strtotime((string) $request->input('expected_updated_at'));
        if ($current && $expected && $current !== $expected) {
            return ResponseFormatter::error(
                'Data telah diubah pengguna lain setelah Anda membukanya. Muat ulang halaman lalu ulangi isian Anda.', 409
            );
        }
        return null;
    }

    public function scoreSubCriteria(Request $request, string $id, string $subId)
    {
        $this->normalizeStatus($request);
        $validated = $request->validate([
            'point' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'system_references' => 'nullable|string',
            'current_system_verification' => 'nullable|string',
            'status' => 'nullable|string|in:Confirmance,Non Confirmance,Non Relation',
            'fix_recommendation' => 'nullable|string',
            'problem_description' => 'nullable|string',
            'area_location_department' => 'nullable|string',
            'proof' => 'nullable|string',
            'non_confirmance_description' => 'nullable|string',
            'category' => 'nullable|string|in:critical,mayor,minor',
            'due_date' => 'nullable|date',
            'audit_team_id' => 'nullable|uuid',
            'auditor_date' => 'nullable|date',
            'auditee' => 'nullable|string',
            'auditee_date' => 'nullable|date',
            'root_cause_investigation' => 'nullable|string',
            'fix_action' => 'nullable|string',
            'is_critical' => 'nullable|boolean',
            'is_critical_done' => 'nullable|boolean',
        ]);

        $sub = AuditSubCriteria::where('id', $subId)->first();
        if (!$sub) return ResponseFormatter::error('Sub criteria not found', 404);
        if ($conflict = $this->checkConflict($request, $sub)) return $conflict;
        // Node dengan anak bersifat agregat — form detail hanya untuk leaf (tanpa children).
        if ($sub->children()->where('excluded', false)->exists()) {
            return ResponseFormatter::error('Kriteria ini memiliki sub-kriteria anak. Silakan buka salah satu anak untuk mengisi nilai.', 400);
        }

        DB::beginTransaction();
        try {
            $sub->update(collect($validated)->only([
                'point', 'description', 'system_references', 'current_system_verification',
                'status', 'is_critical', 'is_critical_done',
            ])->toArray());

            if (($validated['status'] ?? null) === 'Confirmance' || isset($validated['fix_recommendation'])) {
                $sub->confirmance()->updateOrCreate(
                    ['audit_sub_criteria_id' => $sub->id],
                    [
                        'audit_team_id' => $validated['audit_team_id'] ?? null,
                        'auditor_date' => $validated['auditor_date'] ?? null,
                        'auditee' => $validated['auditee'] ?? null,
                        'auditee_date' => $validated['auditee_date'] ?? null,
                        'fix_recommendation' => $validated['fix_recommendation'] ?? null,
                    ]
                );
            }

            if (($validated['status'] ?? null) === 'Non Confirmance') {
                $ncr = AuditCriteriaNonConfirmance::firstOrNew(['audit_sub_criteria_id' => $sub->id]);
                $isNewNcr = !$ncr->exists;
                if ($isNewNcr) {
                    $audit = Audit::find($id);
                    $count = AuditCriteriaNonConfirmance::whereHas('subCriteria.criteria.module', fn($q) => $q->where('audit_id', $id))->count() + 1;
                    $ncr->non_confirmance_number = sprintf('NCR-%s-%s-%03d', date('Y'), strtoupper($audit->audit_category ?? 'SMKP'), $count);
                    $ncr->status = 'Open';
                }
                $ncr->fill(collect($validated)->except(['point', 'description', 'status', 'fix_recommendation', 'is_critical', 'is_critical_done'])->toArray());
                $ncr->save();

                if (class_exists(\Modules\Pica\Entities\PicaDocument::class)) {
                    // firstOrCreate by source+source_id: simpan ulang NCR yang sama
                    // tidak boleh menduplikasi pica_documents/picas (temuan newaims).
                    $auditCtx = Audit::find($id);
                    \Modules\Pica\Entities\PicaDocument::firstOrCreate(
                        ['source' => 'Audit', 'source_id' => $ncr->id],
                        [
                            'identity_id' => 'AU' . date('mY') . '-AU' . str_pad((string) (\Modules\Pica\Entities\PicaDocument::where('source', 'Audit')->count() + 1), 6, '0', STR_PAD_LEFT),
                            'type' => 'Audit Internal',
                            'date' => now()->toDateString(),
                            'company_id' => $auditCtx?->company_id,
                            'ccow_id' => $auditCtx?->company_id,
                            'auditor' => $auditCtx?->auditors()->first()?->name,
                            'non_compliance' => $validated['problem_description'] ?? null,
                            'non_compliance_root_cause' => $validated['root_cause_investigation'] ?? null,
                            'corrective_action' => $validated['fix_action'] ?? null,
                            'status' => 'Open',
                            'created_by' => (string) auth()->id(),
                        ]
                    );
                }
            }
            DB::commit();
            if (($validated['status'] ?? null) === 'Non Confirmance' && ($isNewNcr ?? false) && isset($ncr)) {
                $this->notifyAuditUsers($id,
                    "AIMS - Audit - Temuan NCR Baru: {$ncr->non_confirmance_number}",
                    "Temuan ketidaksesuaian baru {$ncr->non_confirmance_number} pada '{$sub->title}'. Silakan tindak lanjuti di AIMS."
                );
            }
            return ResponseFormatter::success($sub->fresh(), 'Score saved');
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseFormatter::error('Gagal simpan nilai: ' . $e->getMessage(), 500);
        }
    }

    // ── SCORING PER-LOKASI (SMKP, parity detail-smkp tabs) ──
    public function scoreSubCriteriaLocation(Request $request, string $id, string $subId, string $locId)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $sub = AuditSubCriteria::find($subId);
        if (!$sub) return ResponseFormatter::error('Sub criteria not found', 404);
        if (!\Modules\Audit\Entities\AuditLocation::where('audit_id', $id)->where('id', $locId)->exists()) {
            return ResponseFormatter::error('Location not found', 404);
        }

        $this->normalizeStatus($request);
        $validated = $request->validate([
            'point' => 'nullable|numeric|min:0',
            'status' => 'nullable|string|in:Confirmance,Non Confirmance,Non Relation',
            'description' => 'nullable|string',
            'fix_recommendation' => 'nullable|string',
            'problem_description' => 'nullable|string',
            'area_location_department' => 'nullable|string',
            'proof' => 'nullable|string',
            'non_confirmance_description' => 'nullable|string',
            'category' => 'nullable|string|in:critical,mayor,minor',
            'due_date' => 'nullable|date',
            'audit_team_id' => 'nullable|uuid|exists:audit_teams,id',
            'auditor_date' => 'nullable|date',
            'auditee' => 'nullable|string|max:255',
            'auditee_date' => 'nullable|date',
            'root_cause_investigation' => 'nullable|string',
            'fix_action' => 'nullable|string',
            'is_critical' => 'nullable|boolean',
            'is_critical_done' => 'nullable|boolean',
        ]);

        $existing = \Modules\Audit\Entities\AuditSubCriteriaLocation::where('audit_sub_criteria_id', $subId)
            ->where('audit_location_id', $locId)->first();
        if ($conflict = $this->checkConflict($request, $existing ?? $sub)) return $conflict;

        $row = \Modules\Audit\Entities\AuditSubCriteriaLocation::updateOrCreate(
            ['audit_sub_criteria_id' => $subId, 'audit_location_id' => $locId],
            $validated
        );

        return ResponseFormatter::success($row, 'Location score saved');    }

    // ── CONFORMANCE BULK ──
    public function getConformances(string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        // Persis Smkp/ConfirmanceCriteriaAudit/Index.php newaims: listar RECORD
        // audit_criteria_confirmances milik audit, bukan filter status.
        $items = \Modules\Audit\Entities\AuditCriteriaConfirmance::with(['subCriteria.criteria'])
            ->whereHas('subCriteria.criteria.module', fn($q) => $q->where('audit_id', $id))
            ->get();
        return ResponseFormatter::success($items, 'Conformances retrieved');
    }

    public function updateConformance(Request $request, string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $validated = $request->validate(['descriptions' => 'required|array']);
        foreach ($validated['descriptions'] as $subId => $desc) {
            AuditSubCriteria::where('id', $subId)->update(['description' => $desc]);
        }
        return ResponseFormatter::success(null, 'Conformance updated');
    }

    public function updateFixRecommendation(Request $request, string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $validated = $request->validate(['recommendations' => 'required|array']);
        foreach ($validated['recommendations'] as $confirmId => $text) {
            \Modules\Audit\Entities\AuditCriteriaConfirmance::where('id', $confirmId)->update(['fix_recommendation' => $text]);
        }
        return ResponseFormatter::success(null, 'Recommendations updated');
    }
}
