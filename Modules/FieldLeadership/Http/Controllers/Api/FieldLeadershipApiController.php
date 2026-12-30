<?php

namespace Modules\FieldLeadership\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Traits\SendsEmail;
use Modules\FieldLeadership\App\Support\FieldLeadershipStatus;
use Modules\FieldLeadership\App\Traits\AuthorizesFlActions;
use Modules\FieldLeadership\App\Traits\CreatesPicaDocuments;
use Modules\FieldLeadership\App\Traits\SendsFlEmailNotification;
use Modules\FieldLeadership\App\Exports\FieldLeadershipObservationExport;
use Modules\FieldLeadership\App\Exports\FieldLeadershipTemplateExport;
use Modules\FieldLeadership\App\Services\FieldLeadershipImportService;
use Maatwebsite\Excel\Facades\Excel;

class FieldLeadershipApiController extends Controller
{
    use SendsEmail;
    use AuthorizesFlActions;
    use CreatesPicaDocuments;
    use SendsFlEmailNotification;

    // ── Status constants (sumber tunggal: FieldLeadershipStatus) ─────────────
    const STATUS_OPEN              = FieldLeadershipStatus::OPEN;
    const STATUS_ON_REVIEW_PICA   = FieldLeadershipStatus::ON_REVIEW_PICA;
    const STATUS_ON_REVIEW_PJA    = FieldLeadershipStatus::ON_REVIEW_PJA;
    const STATUS_ON_REVIEW_APPROVAL = FieldLeadershipStatus::ON_REVIEW_APPROVAL;
    const STATUS_OVERDUE          = FieldLeadershipStatus::OVERDUE;
    const STATUS_CLOSED           = FieldLeadershipStatus::CLOSED;

    const TYPES = [
        'Planned Task Observation',
        'Take Time Talk',
        'Hazard Report',
    ];

    // ── LIST observations ─────────────────────────────────────────────────────
    /**
     * GET /api/field-leadership/observations
     */
    public function index(Request $request)
    {
        $search     = $request->query('search', '');
        $page       = max(1, (int) $request->query('page', 1));
        $limit      = min(100, max(1, (int) $request->query('limit', 10)));
        $type       = $request->query('type', '');
        $status     = $request->query('status', '');
        $companyId  = $request->query('company_id', '');
        $dateFrom   = $request->query('date_from', '');
        $dateTo     = $request->query('date_to', '');

        $ccowSub = DB::table('companies')->select('id', DB::raw('MAX(company_name) as company_name'))->groupBy('id');
        $cSub    = DB::table('companies')->select('id', DB::raw('MAX(company_name) as company_name'))->groupBy('id');
        $dSub    = DB::table('departments')->select('id', DB::raw('MAX(name) as name'))->groupBy('id');
        $secSub  = DB::table('sections')->select('id', DB::raw('MAX(name) as name'))->groupBy('id');
        $locSub  = DB::table('area_locations')->select('id', DB::raw('MAX(name) as name'))->groupBy('id');
        $eSub    = DB::table('employees')->select('id', DB::raw('MAX(name) as name'))->groupBy('id');

        $query = DB::table('field_leaderships as fl')
            ->leftJoinSub($ccowSub, 'ccow', 'fl.ccow_id',          '=', 'ccow.id')
            ->leftJoinSub($cSub,    'c',    'fl.company_id',       '=', 'c.id')
            ->leftJoinSub($dSub,    'd',    'fl.department_id',   '=', 'd.id')
            ->leftJoinSub($secSub,  'sec',  'fl.section_id',      '=', 'sec.id')
            ->leftJoinSub($locSub,  'loc',  'fl.area_location_id','=', 'loc.id')
            ->leftJoinSub($eSub,    'e',    'fl.created_by',       '=', 'e.id')
            ->select([
                'fl.id', 'fl.fl_number', 'fl.date', 'fl.type', 'fl.status', 'fl.job',
                'fl.detail_company', 'fl.detail_location', 'fl.visit_time',
                'fl.is_area_suitable', 'fl.created_at', 'fl.updated_at', 'fl.created_by',
                'c.id as company_id',
                DB::raw('COALESCE(ccow.company_name, \'—\') as ccow_name'),
                DB::raw('COALESCE(c.company_name, fl.detail_company) as company_name'),
                DB::raw('COALESCE(d.name, \'—\') as department_name'),
                DB::raw('COALESCE(sec.name, \'—\') as section_name'),
                DB::raw('COALESCE(loc.name, \'—\') as area_location_name'),
                DB::raw('COALESCE(e.name, \'—\') as created_by_name'),
                DB::raw('(SELECT count(*) FROM field_leadership_members WHERE fl_id = fl.id) as members_count'),
                DB::raw('(SELECT count(*) FROM field_leadership_positives WHERE fl_id = fl.id) as positives_count'),
                DB::raw('(SELECT count(*) FROM field_leadership_risks WHERE fl_id = fl.id) as risks_count'),
                DB::raw('(SELECT risk_condition FROM field_leadership_risks WHERE fl_id = fl.id LIMIT 1) as risk_condition'),
                DB::raw('(SELECT repair_action FROM field_leadership_risks WHERE fl_id = fl.id LIMIT 1) as repair_action'),
            ]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('fl.fl_number', 'like', "%{$search}%")
                  ->orWhere('fl.job', 'like', "%{$search}%")
                  ->orWhere('fl.detail_company', 'like', "%{$search}%")
                  ->orWhere('fl.detail_location', 'like', "%{$search}%")
                  ->orWhere('e.name', 'like', "%{$search}%");
            });
        }

        $colFlNumber      = $request->query('col_fl_number', '');
        $colDate          = $request->query('col_date', '');
        $colCompany       = $request->query('col_company', '');
        $colCcow          = $request->query('col_ccow', '');
        $colDetailCompany = $request->query('col_detail_company', '');
        $colDepartment    = $request->query('col_department', '');
        $colSection       = $request->query('col_section', '');
        $colLocation      = $request->query('col_location', '');
        $colDetailLocation= $request->query('col_detail_location', '');
        $colRepairAction  = $request->query('col_repair_action', '');

        if ($type)      $query->where('fl.type', $type);
        if ($status === 'Overdue') {
            $query->where(function ($q) {
                $q->where('fl.status', 'Overdue')
                  ->orWhereExists(function ($sub) {
                      $sub->select(DB::raw(1))
                          ->from('field_leadership_risks')
                          ->whereColumn('fl_id', 'fl.id')
                          ->where('status', '!=', 'Closed')
                          ->whereNotNull('due_date')
                          ->where('due_date', '<', now()->toDateString());
                  });
            });
        } elseif ($status) {
            $query->where('fl.status', $status);
        }
        if ($companyId) $query->where('fl.company_id', $companyId);
        if ($dateFrom)  $query->where('fl.date', '>=', $dateFrom);
        if ($dateTo)    $query->where('fl.date', '<=', $dateTo);

        // Column search per-kolom dari header tabel
        if ($colFlNumber)       $query->where('fl.fl_number', 'like', "%{$colFlNumber}%");
        if ($colDate)           $query->whereDate('fl.date', $colDate);
        if ($colCompany) {
            $query->where(function ($q) use ($colCompany) {
                if (is_numeric($colCompany)) {
                    $q->where('fl.company_id', $colCompany);
                } else {
                    $q->where('c.company_name', 'like', "%{$colCompany}%")
                      ->orWhere('fl.detail_company', 'like', "%{$colCompany}%");
                }
            });
        }
        if ($colCcow)           $query->where('ccow.company_name', 'like', "%{$colCcow}%");
        if ($colDetailCompany)  $query->where('fl.detail_company', 'like', "%{$colDetailCompany}%");
        if ($colDepartment) {
            if (is_numeric($colDepartment) || preg_match('/^[0-9a-fA-F-]{36}$/', $colDepartment)) {
                $query->where('fl.department_id', $colDepartment);
            } else {
                $query->where('d.name', 'like', "%{$colDepartment}%");
            }
        }
        if ($colSection) {
            if (is_numeric($colSection) || preg_match('/^[0-9a-fA-F-]{36}$/', $colSection)) {
                $query->where('fl.section_id', $colSection);
            } else {
                $query->where('sec.name', 'like', "%{$colSection}%");
            }
        }
        if ($colLocation)       $query->where('loc.name', 'like', "%{$colLocation}%");
        if ($colDetailLocation) $query->where('fl.detail_location', 'like', "%{$colDetailLocation}%");
        if ($colRepairAction) {
            $query->whereExists(function ($sub) use ($colRepairAction) {
                $sub->select(DB::raw(1))
                    ->from('field_leadership_risks')
                    ->whereColumn('fl_id', 'fl.id')
                    ->where('repair_action', 'like', "%{$colRepairAction}%");
            });
        }

        // Terapkan batasan akses observasi (field_leadership hanya created_by; PJA assigned+created; CRS/Evaluator/Admin semua)
        $this->flApplyObservationScope($query);

        $query->orderBy('fl.date', 'desc')->orderBy('fl.created_at', 'desc');

        $total    = $query->count();
        $lastPage = max(1, (int) ceil($total / $limit));
        $offset   = ($page - 1) * $limit;

        $items = $query->offset($offset)->limit($limit)->get();

        $flIds = $items->pluck('id')->filter()->values();
        $risksByFl = DB::table('field_leadership_risks')
            ->whereIn('fl_id', $flIds)
            ->select('id', 'fl_id', 'risk_condition', 'repair_action')
            ->get()
            ->groupBy('fl_id');

        $items->transform(function ($item) use ($risksByFl) {
            $item->can_edit = $this->flCanEditObservation($item);
            $flRisks = $risksByFl->get($item->id, collect());
            $item->non_compliances = $flRisks->pluck('risk_condition')
                ->filter(fn ($v) => trim((string) $v) !== '')
                ->values()
                ->all();
            $item->repair_actions = $flRisks->pluck('repair_action')
                ->filter(fn ($v) => trim((string) $v) !== '')
                ->values()
                ->all();
            return $item;
        });

        return ResponseFormatter::success([
            'data'         => $items,
            'current_page' => $page,
            'last_page'    => $lastPage,
            'total'        => $total,
            'per_page'     => $limit,
        ], 'Observations retrieved successfully');
    }

    // ── SHOW single observation ───────────────────────────────────────────────
    /**
     * GET /api/field-leadership/observations/{id}
     */
    public function show(string $id)
    {
        $fl = DB::table('field_leaderships as fl')
            ->leftJoin('companies as ccow',    'fl.ccow_id',         '=', 'ccow.id')
            ->leftJoin('companies as c',       'fl.company_id',      '=', 'c.id')
            ->leftJoin('users as pjo',         'fl.pjo_id',          '=', 'pjo.id')
            ->leftJoin('users as pjo_company', 'c.user_id',          '=', 'pjo_company.id')
            ->leftJoin('departments as d',     'fl.department_id',   '=', 'd.id')
            ->leftJoin('sections as s',        'fl.section_id',      '=', 's.id')
            ->leftJoin('area_locations as al', 'fl.area_location_id','=', 'al.id')
            ->leftJoin('users as creator',     'fl.created_by',      '=', 'creator.id')
            ->leftJoin('area_managers as am',  'fl.pja_id',          '=', 'am.id')
            ->leftJoin('users as pja_user',    'am.user_id',         '=', 'pja_user.id')
            ->leftJoin('area_managers as am_new', 'fl.pja_id_new',   '=', 'am_new.id')
            ->leftJoin('users as pja_new_user','am_new.user_id',     '=', 'pja_new_user.id')
            ->where('fl.id', $id)
            ->select([
                'fl.*',
                DB::raw('COALESCE(ccow.company_name, \'—\') as ccow_name'),
                DB::raw('COALESCE(c.company_name, fl.detail_company) as company_name'),
                DB::raw('COALESCE(d.name, \'—\') as department_name'),
                DB::raw('COALESCE(s.name, \'—\') as section_name'),
                DB::raw('COALESCE(al.name, \'—\') as area_location_name'),
                DB::raw('COALESCE(creator.name, \'—\') as created_by_name'),
                DB::raw('COALESCE(pjo.name, pjo_company.name, \'—\') as pjo_name'),
                DB::raw('COALESCE(pja_new_user.name, pja_user.name, \'—\') as pja_name'),
            ])
            ->first();

        if (!$fl) {
            return ResponseFormatter::error('Observation not found', 404);
        }

        if (!$this->flCanViewObservation($fl)) {
            return ResponseFormatter::error(
                'Anda tidak berwenang melihat dokumen ini.',
                403
            );
        }

        // Cek kesesuaian area PJA dari relasi area_manager_locations jika belum di-review oleh PJA
        if (empty($fl->pja_reviewed_at) && !empty($fl->pja_id) && !empty($fl->area_location_id)) {
            $fl->is_area_suitable = (bool) DB::table('area_manager_locations')
                ->where('area_manager_id', $fl->pja_id)
                ->where('area_location_id', $fl->area_location_id)
                ->exists();
        }

        // Load child data
        $members   = DB::table('field_leadership_members as m')
            ->leftJoin('employees as e', 'm.employee_id', '=', 'e.id')
            ->where('m.fl_id', $id)
            ->select(['m.*', DB::raw('COALESCE(e.name, \'—\') as employee_name')])
            ->get();

        $positivesRaw = DB::table('field_leadership_positives')
            ->where('fl_id', $id)->get();

        $positives = $positivesRaw->map(function ($pos) use ($id) {
            $files = DB::table('field_leadership_risk_files')
                ->where('fl_risk_id', $pos->id)
                ->select(['id', 'file', 'type', 'size', 'blob_url'])
                ->get();
            $pos->files = $files;

            $posPica = DB::table('pica_documents')
                ->where('source', 'Field Leadership')
                ->where('source_id', $pos->id)
                ->first();
            if (!$posPica) {
                $posPica = DB::table('pica_documents')
                    ->where('source', 'Field Leadership')
                    ->where('source_id', $id)
                    ->first();
            }
            $pos->pica = $posPica ? [
                'id'          => $posPica->id,
                'identity_id' => $posPica->identity_id,
                'status'      => $posPica->status,
            ] : null;

            return $pos;
        });

        $questionPtos = DB::table('field_leadership_question_ptos')
            ->where('fl_id', $id)->get();

        $risksRaw = DB::table('field_leadership_risks as r')
            ->leftJoin('field_leadership_categories as cat', 'r.category_id', '=', 'cat.id')
            ->leftJoin('field_leadership_kta_and_ttas as kta', 'r.type_id', '=', 'kta.id')
            ->leftJoin('field_leadership_potency_and_consequnces as pot', 'r.potency_id', '=', 'pot.id')
            ->where('r.fl_id', $id)
            ->select([
                'r.*',
                DB::raw('COALESCE(cat.name, \'—\') as category_name'),
                DB::raw('COALESCE(kta.name, \'—\') as kta_name'),
                DB::raw('COALESCE(kta.code, \'—\') as kta_code'),
                DB::raw('COALESCE(kta.type, \'—\') as kta_type'),
                DB::raw('COALESCE(pot.name, \'—\') as potency_name'),
            ])
            ->get();

        // Attach files and PICA info for each risk
        $risks = $risksRaw->map(function ($risk) {
            $pica = DB::table('pica_documents')
                ->where('source', 'Field Leadership')
                ->where('source_id', $risk->id)
                ->first();

            if ($pica && in_array($pica->status, ['On Review CRS', 'Closed'])) {
                $this->syncPicaFilesToRisk($risk->id, $pica->id);
                if (!empty($pica->corrective_action) && empty($risk->repair_action)) {
                    $risk->repair_action = $pica->corrective_action;
                    DB::table('field_leadership_risks')->where('id', $risk->id)->update([
                        'repair_action' => $pica->corrective_action,
                        'updated_at'    => now(),
                    ]);
                }
            }

            $risk->pica = $pica ? [
                'id'          => $pica->id,
                'identity_id' => $pica->identity_id,
                'status'      => $pica->status,
            ] : null;

            $files = DB::table('field_leadership_risk_files')
                ->where('fl_risk_id', $risk->id)
                ->select(['id', 'file', 'type', 'size', 'blob_url'])
                ->get();
            $risk->files = $files;
            return $risk;
        });

        // Self-healing status: Jika status FL saat ini 'Open', sinkronkan ke 'Pending Verifikasi' bila semua PICA terkait sudah disubmit tindakan perbaikannya
        if ($fl && $fl->status === 'Open' && $risks->isNotEmpty()) {
            $picaDocs = DB::table('pica_documents')
                ->where('source', 'Field Leadership')
                ->whereIn('source_id', $risks->pluck('id'))
                ->get();

            if ($picaDocs->isNotEmpty()) {
                $allClosed = $picaDocs->every(fn($p) => $p->status === 'Closed');
                $hasUnsubmitted = $picaDocs->contains(fn($p) => in_array($p->status, ['Open', 'Overdue']));

                if ($allClosed) {
                    $fl->status = 'Closed';
                    $fl->closed_at = now();
                    $fl->crs_approved_at = now();
                    DB::table('field_leaderships')->where('id', $id)->update([
                        'status'          => 'Closed',
                        'closed_at'       => now(),
                        'crs_approved_at' => now(),
                        'updated_at'      => now(),
                    ]);

                    try {
                        DB::table('field_leadership_activities')->insert([
                            'id'          => (string) \Illuminate\Support\Str::uuid(),
                            'fl_id'       => $id,
                            'description' => 'Dokumen PICA telah di-close oleh Evaluator OHS Ops — status Field Leadership disinkronkan menjadi CLOSED (Case Closed)',
                            'user_id'     => (string) (auth()->id() ?: $fl->created_by),
                            'created_at'  => now(),
                        ]);
                    } catch (\Throwable $e) {}
                } elseif (!$hasUnsubmitted) {
                    $fl->status = 'Pending Verifikasi';
                    DB::table('field_leaderships')->where('id', $id)->update([
                        'status'     => 'Pending Verifikasi',
                        'updated_at' => now(),
                    ]);

                    try {
                        DB::table('field_leadership_activities')->insert([
                            'id'          => (string) \Illuminate\Support\Str::uuid(),
                            'fl_id'       => $id,
                            'description' => 'Tindakan perbaikan di PICA telah disubmit — status Field Leadership disinkronkan menjadi Pending Verifikasi (Evaluator OHS Ops)',
                            'user_id'     => (string) (auth()->id() ?: $fl->created_by),
                            'created_at'  => now(),
                        ]);
                    } catch (\Throwable $e) {}
                }
            }
        }

        $activitiesRaw = DB::table('field_leadership_activities')
            ->where('fl_id', $id)
            ->orderBy('created_at', 'asc')
            ->get();

        $toIsoUtc = fn ($val) => $val ? Carbon::parse($val, 'UTC')->toIso8601ZuluString() : null;
        if ($fl) {
            if (!empty($fl->submitted_at))    $fl->submitted_at    = $toIsoUtc($fl->submitted_at);
            if (!empty($fl->pja_reviewed_at)) $fl->pja_reviewed_at = $toIsoUtc($fl->pja_reviewed_at);
            if (!empty($fl->crs_approved_at)) $fl->crs_approved_at = $toIsoUtc($fl->crs_approved_at);
            if (!empty($fl->closed_at))       $fl->closed_at       = $toIsoUtc($fl->closed_at);
            if (!empty($fl->created_at))      $fl->created_at      = $toIsoUtc($fl->created_at);
            if (!empty($fl->updated_at))      $fl->updated_at      = $toIsoUtc($fl->updated_at);
        }

        $activities = $activitiesRaw->map(function ($act) use ($toIsoUtc) {
            if (!empty($act->created_at)) {
                $act->created_at = $toIsoUtc($act->created_at);
            }
            $act->files = DB::table('field_leadership_activity_files')
                ->where('fl_activity_id', $act->id)
                ->select(['id', 'file', 'type_file', 'size', 'blob_url'])
                ->get();
            return $act;
        });

        return ResponseFormatter::success([
            'observation'    => $fl,
            'members'        => $members,
            'positives'      => $positives,
            'question_ptos'  => $questionPtos,
            'risks'          => $risks,
            'activities'     => $activities,
            'can_manage'     => $this->flCanEditObservation($fl),
            'can_edit'       => $this->flCanEditObservation($fl),
            'is_crs'         => $this->flUserIsCrs(),
            'is_pja'         => $this->flUserIsAssignedPja($fl),
            'is_creator'     => $this->flUserIsCreator($fl),
            'can_approval'   => $this->flCanApproveObservation($fl),
            'can_pja_review' => $this->flCanPjaReview($fl),
        ], 'Observation retrieved successfully');
    }

    public static function generateFlNumber(?string $date = null): string
    {
        $d = $date ? Carbon::parse($date) : now();
        $dateStr = $d->format('mY');
        $prefix = "FL{$dateStr}-FL";
        $count = DB::table('field_leaderships')
            ->where('fl_number', 'like', "{$prefix}%")
            ->count();
        $num = $count + 1;
        do {
            $formatted = $prefix . str_pad($num, 6, '0', STR_PAD_LEFT);
            $num++;
        } while (DB::table('field_leaderships')->where('fl_number', $formatted)->exists());
        return $formatted;
    }

    /**
     * Membangun instance Validator::make untuk create & edit observasi.
     * Ketika publish = 'Publish', semua field dan lampiran wajib (mandatory).
     */
    private function buildObservationValidator(Request $request, bool $isUpdate = false): \Illuminate\Validation\Validator
    {
        // Auto-fill detail_company dari data perusahaan bila tidak dikirim dari form
        if ($request->filled('company_id') && !$request->filled('detail_company')) {
            $comp = DB::table('companies')->where('id', $request->company_id)->first();
            if ($comp) {
                $request->merge(['detail_company' => $comp->company_name]);
            }
        }

        // Convert empty strings to null for all UUID / nullable fields
        $request->merge([
            'ccow_id'                 => $request->ccow_id                 ?: null,
            'company_id'              => $request->company_id              ?: null,
            'department_id'           => $request->department_id           ?: null,
            'section_id'              => $request->section_id              ?: null,
            'area_location_id'        => $request->area_location_id        ?: null,
            'detail_location'         => $request->detail_location         ?: null,
            'pja_id'                  => $request->pja_id                  ?: null,
            'pjo_id'                  => $request->pjo_id                  ?: null,
            'job'                     => $request->job                     ?: null,
            'personil_on_review'      => ($request->personil_on_review !== '' && $request->personil_on_review !== null) ? (int) $request->personil_on_review : null,
            'personil_on_review_name' => $request->personil_on_review_name ?: null,
            'visit_time'              => ($request->visit_time !== '' && $request->visit_time !== null) ? (int) $request->visit_time : null,
        ]);

        if ($request->type === 'Hazard Report') {
            $ktaCatId = DB::table('field_leadership_categories')->where('name', 'Kondisi Tidak Aman')->value('id');
            if ($ktaCatId && $request->filled('risks')) {
                $risks = (array) $request->input('risks');
                foreach ($risks as $i => $r) {
                    if (empty($r['category_id'])) {
                        $risks[$i]['category_id'] = $ktaCatId;
                    }
                }
                $request->merge(['risks' => $risks]);
            }
        }

        $isPublish = $request->input('publish') === 'Publish';
        $hasRiskObserved = $request->type === 'Hazard Report'
            ? true
            : ($request->has('has_risk_condition')
                ? $request->boolean('has_risk_condition')
                : $request->filled('risks'));

        if ($isPublish) {
            $rules = [
                'date'                    => 'required|date',
                'ccow_id'                 => 'nullable|uuid',
                'company_id'              => 'required|uuid',
                'detail_company'          => 'nullable|string|max:255',
                'department_id'           => 'required|uuid',
                'section_id'              => 'required|uuid',
                'area_location_id'        => 'required|uuid',
                'detail_location'         => 'required|string',
                'pja_id'                  => 'required|uuid',
                'pjo_id'                  => 'nullable|uuid',
                'type'                    => 'required|in:Planned Task Observation,Take Time Talk,Hazard Report',
                'job'                     => 'required|string',
                'visit_time'              => 'required|integer|min:1|max:30',
                'is_area_suitable'        => 'boolean',
                'personil_on_review'      => 'required|integer|min:0|max:5',
                'personil_on_review_name' => 'required|string|max:255',
                'publish'                 => 'required|in:Draft,Publish',
                'has_risk_condition'      => 'nullable|boolean',

                'members'                 => 'required|array|min:1',
                'members.*.type'          => 'required|string',
                'members.*.employee_id'   => 'required|uuid',

                'positives'               => $request->type === 'Hazard Report' ? 'nullable|array' : 'required|array|min:1',
                'positives.*.description' => $request->type === 'Hazard Report' ? 'nullable|string' : 'required|string',
                'positives.*.files.*'     => 'nullable|file|max:10240',

                'questions'               => $request->type === 'Planned Task Observation' ? 'required|array|min:1' : 'nullable|array',
                'questions.*.question'    => $request->type === 'Planned Task Observation' ? 'required|string' : 'nullable|string',
                'questions.*.answer'      => 'nullable|string',
                'questions.*.description' => 'nullable|string',

                'risks'                   => $hasRiskObserved ? 'required|array|min:1' : 'nullable|array',
                'risks.*.description'     => $hasRiskObserved ? 'required|string' : 'nullable|string',
                'risks.*.category_id'     => $hasRiskObserved ? 'required|uuid' : 'nullable|uuid',
                'risks.*.type_id'         => $hasRiskObserved ? 'required|uuid' : 'nullable|uuid',
                'risks.*.potency_id'      => $hasRiskObserved ? 'required|uuid' : 'nullable|uuid',
                'risks.*.due_date'        => 'nullable|date',
                'risks.*.repaired'        => 'nullable|boolean',
                'risks.*.repair_action'   => 'nullable|string',
                'risks.*.type_action'     => 'nullable|string',
                'risks.*.supervisor'      => 'nullable|string',
                'risks.*.files.*'         => 'nullable|file|max:10240',
                'risks.*.filesCA.*'       => 'nullable|file|max:10240',
            ];
        } else {
            $rules = [
                'date'                    => ($isUpdate ? 'sometimes|' : '') . 'required|date',
                'ccow_id'                 => 'nullable|uuid',
                'company_id'              => ($isUpdate ? 'sometimes|' : '') . 'required|uuid',
                'detail_company'          => 'nullable|string|max:255',
                'department_id'           => 'nullable|uuid',
                'section_id'              => 'nullable|uuid',
                'area_location_id'        => 'nullable|uuid',
                'detail_location'         => 'nullable|string',
                'pja_id'                  => ($isUpdate ? 'sometimes|' : '') . 'required|uuid',
                'pjo_id'                  => 'nullable|uuid',
                'type'                    => ($isUpdate ? 'sometimes|' : '') . 'required|in:Planned Task Observation,Take Time Talk,Hazard Report',
                'job'                     => 'nullable|string',
                'visit_time'              => 'nullable|integer|min:1|max:30',
                'is_area_suitable'        => 'boolean',
                'personil_on_review'      => 'nullable|integer|min:0|max:5',
                'personil_on_review_name' => 'nullable|string|max:255',
                'publish'                 => 'nullable|in:Draft,Publish',
                'has_risk_condition'      => 'nullable|boolean',

                'members'                 => 'nullable|array',
                'members.*.type'          => 'required_with:members|string',
                'members.*.employee_id'   => 'required_with:members|uuid',

                'positives'               => 'nullable|array',
                'positives.*.description' => 'required_with:positives|string',
                'positives.*.files.*'     => 'nullable|file|max:10240',

                'questions'               => 'nullable|array',
                'questions.*.question'    => 'required_with:questions|string',
                'questions.*.answer'      => 'nullable|string',
                'questions.*.description' => 'nullable|string',

                'risks'                   => 'nullable|array',
                'risks.*.description'     => 'required_with:risks|string',
                'risks.*.category_id'     => 'nullable|uuid',
                'risks.*.type_id'         => 'nullable|uuid',
                'risks.*.potency_id'      => 'nullable|uuid',
                'risks.*.due_date'        => 'nullable|date',
                'risks.*.repaired'        => 'nullable|boolean',
                'risks.*.repair_action'   => 'nullable|string',
                'risks.*.type_action'     => 'nullable|string',
                'risks.*.supervisor'      => 'nullable|string',
                'risks.*.files.*'         => 'nullable|file|max:10240',
                'risks.*.filesCA.*'       => 'nullable|file|max:10240',
            ];
        }

        $messages = [
            'date.required'                         => 'Tanggal wajib diisi.',
            'date.date'                             => 'Format tanggal tidak valid.',
            'company_id.required'                   => 'Perusahaan wajib dipilih.',
            'company_id.uuid'                       => 'Perusahaan tidak valid.',
            'department_id.required'                => 'Department wajib dipilih.',
            'department_id.uuid'                    => 'Department tidak valid.',
            'section_id.required'                   => 'Section wajib dipilih.',
            'section_id.uuid'                       => 'Section tidak valid.',
            'area_location_id.required'             => 'Area lokasi wajib dipilih.',
            'area_location_id.uuid'                 => 'Area lokasi tidak valid.',
            'detail_location.required'              => 'Detail lokasi wajib diisi.',
            'pja_id.required'                       => 'Penanggung Jawab Area (PJA) wajib dipilih.',
            'pja_id.uuid'                           => 'Penanggung Jawab Area tidak valid.',
            'type.required'                         => 'Jenis Field Leadership wajib dipilih.',
            'type.in'                               => 'Jenis Field Leadership tidak valid.',
            'job.required'                          => 'Tugas / SOP / WI yang diamati wajib diisi.',
            'visit_time.required'                   => 'Jumlah waktu kunjungan wajib diisi.',
            'visit_time.min'                        => 'Jumlah waktu kunjungan minimal 1 menit.',
            'visit_time.max'                        => 'Jumlah waktu kunjungan maksimal 30 menit.',
            'personil_on_review.required'           => 'Jumlah personil yang diamati wajib diisi.',
            'personil_on_review.min'                => 'Jumlah personil yang diamati minimal 0.',
            'personil_on_review.max'                => 'Jumlah personil yang diamati maksimal 5 orang.',
            'personil_on_review_name.required'      => 'Nama personil yang diamati wajib diisi.',
            'members.required'                      => 'Minimal 1 anggota tim wajib ditambahkan.',
            'members.min'                           => 'Minimal 1 anggota tim wajib ditambahkan.',
            'members.*.type.required'               => 'Tipe anggota tim wajib diisi.',
            'members.*.type.required_with'          => 'Tipe anggota tim wajib diisi.',
            'members.*.employee_id.required'        => 'Nama anggota tim wajib dipilih.',
            'members.*.employee_id.required_with'   => 'Nama anggota tim wajib dipilih.',
            'positives.required'                    => 'Kondisi positif wajib diisi minimal 1.',
            'positives.min'                         => 'Kondisi positif wajib diisi minimal 1.',
            'positives.*.description.required'      => 'Deskripsi kondisi positif wajib diisi.',
            'positives.*.description.required_with' => 'Deskripsi kondisi positif wajib diisi.',
            'questions.required'                    => 'Daftar pertanyaan PTO wajib diisi.',
            'questions.*.question.required'         => 'Pertanyaan PTO wajib diisi.',
            'questions.*.question.required_with'    => 'Pertanyaan PTO wajib diisi.',
            'questions.*.answer.required'           => 'Jawaban pertanyaan PTO wajib dipilih.',
            'risks.required'                        => 'Temuan risiko wajib diisi minimal 1.',
            'risks.min'                             => 'Temuan risiko wajib diisi minimal 1.',
            'risks.*.description.required'          => 'Deskripsi temuan risiko wajib diisi.',
            'risks.*.description.required_with'     => 'Deskripsi temuan risiko wajib diisi.',
            'risks.*.category_id.required'          => 'Kategori risiko wajib dipilih.',
            'risks.*.type_id.required'              => 'Jenis KTA / TTA wajib dipilih.',
            'risks.*.potency_id.required'           => 'Tingkat risiko / potensi wajib dipilih.',
            'risks.*.due_date.required'             => 'Tanggal pemenuhan perbaikan wajib diisi.',
            'risks.*.due_date.required_with'        => 'Tanggal rencana perbaikan wajib diisi.',
            'risks.*.due_date.date'                 => 'Format tanggal rencana perbaikan tidak valid.',
            'risks.*.files.*.max'                   => 'Ukuran lampiran temuan risiko maksimal 10MB per berkas.',
            'risks.*.filesCA.*.max'                 => 'Ukuran lampiran tindakan perbaikan maksimal 10MB per berkas.',
        ];

        $validator = \Validator::make($request->all(), $rules, $messages);

        if ($isPublish && $hasRiskObserved) {
            $validator->after(function ($validator) use ($request) {
                $risks = (array) $request->input('risks', []);
                foreach ($risks as $i => $r) {
                    // Cek lampiran temuan risiko wajib (file baru atau existing)
                    $hasRiskFiles = $request->hasFile("risks.{$i}.files")
                        || !empty($request->input("risks.{$i}.existing_file_ids"));
                    if (!$hasRiskFiles) {
                        $validator->errors()->add("risks.{$i}.files", 'Lampiran temuan risiko wajib diunggah.');
                    }

                    // Cek jika tindakan perbaikan langsung (repaired)
                    $isRepaired = (!empty($r['repaired']) && ($r['repaired'] === true || $r['repaired'] === '1' || $r['repaired'] === 1))
                        || !empty(trim($r['repair_action'] ?? ''));

                    if ($isRepaired) {
                        if (empty(trim($r['repair_action'] ?? ''))) {
                            $validator->errors()->add("risks.{$i}.repair_action", 'Tindakan perbaikan wajib diisi.');
                        }
                        if (empty($r['type_action'])) {
                            $validator->errors()->add("risks.{$i}.type_action", 'Jenis tindakan perbaikan wajib dipilih.');
                        }
                        if (empty(trim($r['supervisor'] ?? ''))) {
                            $validator->errors()->add("risks.{$i}.supervisor", 'Nama pengawas (yang melakukan perbaikan) wajib diisi.');
                        }
                        $hasCaFiles = $request->hasFile("risks.{$i}.filesCA")
                            || !empty($request->input("risks.{$i}.existing_file_ca_ids"));
                        if (!$hasCaFiles) {
                            $validator->errors()->add("risks.{$i}.filesCA", 'Lampiran tindakan perbaikan wajib diunggah.');
                        }
                    }
                }
            });
        }

        return $validator;
    }

    // ── STORE new observation ────────────────────────────────────────────────
    /**
     * POST /api/field-leadership/observations
     */
    public function store(Request $request)
    {
        $validator = $this->buildObservationValidator($request, false);
        if ($validator->fails()) {
            return ResponseFormatter::error($validator->errors(), 422);
        }

        DB::beginTransaction();
        try {
            $id                = (string) Str::uuid();
            $published         = $request->input('publish', 'Draft');
            $isImmediateAction = $request->boolean('is_immediate_action', false);

            // Validasi kesesuaian area PJA dari relasi area_manager_locations
            if ($request->filled('pja_id') && $request->filled('area_location_id')) {
                $isAreaSuitable = DB::table('area_manager_locations')
                    ->where('area_manager_id', $request->pja_id)
                    ->where('area_location_id', $request->area_location_id)
                    ->exists();
            } else {
                $isAreaSuitable = $request->boolean('is_area_suitable', false);
            }

            $hasRiskObserved = $request->type === 'Hazard Report'
                ? true
                : ($request->has('has_risk_condition')
                    ? $request->boolean('has_risk_condition')
                    : $request->filled('risks'));

            $isClosed = false;
            if ($published === 'Draft') {
                $status = FieldLeadershipStatus::DRAFT;
            } elseif ($isImmediateAction) {
                $status = $isAreaSuitable ? FieldLeadershipStatus::ON_REVIEW_CRS : FieldLeadershipStatus::PENDING_CRS;
            } else {
                $status = FieldLeadershipStatus::ON_REVIEW_PJA;
            }

            $flNumber  = self::generateFlNumber($request->date);

            // Auto-resolve ccow_id from selected company if not provided
            $ccowId = $request->ccow_id;
            if (!$ccowId && $request->company_id) {
                $comp = DB::table('companies')->where('id', $request->company_id)->first();
                $ccowId = $comp ? ($comp->ccow_id ?: (strtoupper($comp->type ?? '') === 'INTERNAL' ? $comp->id : null)) : null;
            }

            DB::table('field_leaderships')->insert([
                'id'                      => $id,
                'fl_number'               => $flNumber,
                'date'                    => $request->date,
                'ccow_id'                 => $ccowId,
                'company_id'              => $request->company_id,
                'detail_company'          => $request->detail_company,
                'department_id'           => $request->department_id,
                'section_id'              => $request->section_id,
                'area_location_id'        => $request->area_location_id,
                'detail_location'         => $request->detail_location,
                'personil_on_review'      => $request->personil_on_review,
                'personil_on_review_name' => $request->personil_on_review_name,
                'pja_id'                  => $request->pja_id,
                'pjo_id'                  => $request->pjo_id ?: null,
                'type'                    => $request->type,
                'job'                     => $request->job,
                'visit_time'              => $request->visit_time,
                'is_area_suitable'        => $isAreaSuitable,
                'is_immediate_action'     => $isImmediateAction,
                'status'                  => $status,
                'published'               => $published,
                'submitted_at'            => $status !== FieldLeadershipStatus::DRAFT ? now() : null,
                'closed_at'               => null,
                'pja_reviewed_at'         => null,
                'created_by'              => auth()->user()?->employee_id ?? (string) auth()->id(),
                'created_at'              => now(),
                'updated_at'              => now(),
            ]);

            // Data anak: questions, members, positives, risks + lampiran
            $this->replaceChildren($id, $request, $status);

            // Activity log
            $logDescription = match($status) {
                FieldLeadershipStatus::DRAFT => 'Observasi dibuat (Draft)',
                FieldLeadershipStatus::ON_REVIEW_CRS => 'Observasi dibuat (Tindak Lanjut Langsung) — diteruskan ke Evaluator OHS Ops untuk verifikasi',
                FieldLeadershipStatus::PENDING_CRS => 'Observasi dibuat (Tindak Lanjut Langsung — Area Tidak Sesuai) — diteruskan ke Evaluator OHS Ops untuk ganti PJA',
                default => 'Observasi dibuat — dikirim ke PJA untuk review',
            };

            DB::table('field_leadership_activities')->insert([
                'id'          => (string) Str::uuid(),
                'fl_id'       => $id,
                'description' => $logDescription,
                'user_id'     => (string) auth()->id(),
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            // Buat PICA hanya jika tindak lanjut langsung ke CRS dan area sesuai
            if ($status === FieldLeadershipStatus::ON_REVIEW_CRS && $isAreaSuitable) {
                $flFresh = DB::table('field_leaderships')->where('id', $id)->first();
                $this->createPicaDocumentsForFl($flFresh, 'Open');
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseFormatter::error('Gagal menyimpan: ' . $e->getMessage(), 500);
        }

        // Kirim notifikasi email ke PJA atau CRS saat diterbitkan (Publish), kecuali Draft
        $flFresh = DB::table('field_leaderships')->where('id', $id)->first();
        $trigger = $this->resolveSubmitNotificationTrigger((string) $request->input('publish', 'Draft'), $status);
        if ($trigger !== null && $flFresh) {
            $this->sendFlNotification($flFresh, $trigger);
        }

        \App\Services\UserActivityLogService::log(
            module: 'field_leadership',
            action: 'create',
            resource: 'FieldLeadership',
            resourceId: $id,
            description: "Membuat observasi {$flNumber} ({$status})",
            newData: $flFresh ? (array) $flFresh : null,
            request: $request,
        );

        return ResponseFormatter::success(['id' => $id], 'Observation created successfully', 201);
    }

    // ── UPDATE observation ───────────────────────────────────────────────────
    /**
     * PUT /api/field-leadership/observations/{id}
     * Catatan: `status` TIDAK dapat diubah dari sini — hanya melalui endpoint
     * workflow (submit/pja-review/crs-action/crs-verify/return).
     */
    public function update(Request $request, string $id)
    {
        $fl = DB::table('field_leaderships')->where('id', $id)->first();
        if (!$fl) {
            return ResponseFormatter::error('Observation not found', 404);
        }

        // Otorisasi: maker atau admin modul
        if (!$this->flCanEditObservation($fl)) {
            return ResponseFormatter::error('Anda tidak berwenang mengubah dokumen ini.', 403);
        }

        $validator = $this->buildObservationValidator($request, true);
        if ($validator->fails()) {
            return ResponseFormatter::error($validator->errors(), 422);
        }

        $validated = $validator->validated();

        $updateFields = [
            'date', 'ccow_id', 'company_id', 'detail_company',
            'department_id', 'section_id', 'area_location_id', 'detail_location',
            'pja_id', 'pjo_id', 'type', 'job', 'visit_time',
            'personil_on_review', 'personil_on_review_name',
        ];
        $updateData = [];
        foreach ($updateFields as $field) {
            if (array_key_exists($field, $validated)) {
                $updateData[$field] = $validated[$field];
            }
        }

        $updateData['published']  = $request->input('publish', $fl->published ?? 'Draft');
        $updateData['updated_at'] = now();

        // Auto-resolve ccow_id from selected company if not explicitly provided
        if ($request->has('company_id') && !$request->filled('ccow_id')) {
            $comp = DB::table('companies')->where('id', $request->company_id)->first();
            if ($comp) {
                $updateData['ccow_id'] = $comp->ccow_id ?: (strtoupper($comp->type ?? '') === 'INTERNAL' ? $comp->id : null);
            }
        }

        // is_area_suitable: cek relasi area_manager_locations jika belum pernah di-review PJA atau sedang perbaikan dari On Review CRS
        $isRevisingCrs = in_array($fl->status, [FieldLeadershipStatus::ON_REVIEW_CRS, FieldLeadershipStatus::PENDING_CRS]);
        if (empty($fl->pja_reviewed_at) || $isRevisingCrs) {
            $pjaId = $request->input('pja_id', $fl->pja_id);
            $locId = $request->input('area_location_id', $fl->area_location_id);
            if ($pjaId && $locId) {
                $updateData['is_area_suitable'] = DB::table('area_manager_locations')
                    ->where('area_manager_id', $pjaId)
                    ->where('area_location_id', $locId)
                    ->exists();
            } elseif ($request->has('is_area_suitable')) {
                $updateData['is_area_suitable'] = $request->boolean('is_area_suitable');
            } else {
                unset($updateData['is_area_suitable']);
            }
        } elseif ($request->has('is_area_suitable')) {
            $updateData['is_area_suitable'] = $request->boolean('is_area_suitable');
        } else {
            unset($updateData['is_area_suitable']);
        }

        // is_immediate_action
        if ($request->has('is_immediate_action')) {
            $updateData['is_immediate_action'] = $request->boolean('is_immediate_action');
        }

        // pja_id hanya boleh berubah bila dikirim terisi (jangan sampai ter-wipe)
        if (!$request->filled('pja_id')) {
            unset($updateData['pja_id']);
        }

        $hasRiskObserved = $request->type === 'Hazard Report'
            ? true
            : ($request->has('has_risk_condition')
                ? $request->boolean('has_risk_condition')
                : $request->filled('risks'));
        $isClosed = false;

        // Workflow status handling
        if ($request->input('publish') === 'Draft') {
            $updateData['status'] = FieldLeadershipStatus::DRAFT;
        } elseif ($request->input('publish') === 'Publish') {
            if (in_array($fl->status, [FieldLeadershipStatus::DRAFT, FieldLeadershipStatus::OPEN])) {
                $returnOrigin = $fl->return_origin ?? null;
                $isImmediate  = $updateData['is_immediate_action'] ?? (bool) ($fl->is_immediate_action ?? false);
                $isSuitable   = $updateData['is_area_suitable'] ?? (bool) ($fl->is_area_suitable ?? false);

                if ($returnOrigin === 'CRS') {
                    $nextStatus = FieldLeadershipStatus::ON_REVIEW_CRS;
                } elseif ($returnOrigin === 'PJA') {
                    $nextStatus = FieldLeadershipStatus::ON_REVIEW_PJA;
                } elseif ($isImmediate) {
                    $nextStatus = $isSuitable ? FieldLeadershipStatus::ON_REVIEW_CRS : FieldLeadershipStatus::PENDING_CRS;
                } else {
                    $nextStatus = FieldLeadershipStatus::ON_REVIEW_PJA;
                }

                $updateData['status']           = $nextStatus;
                $updateData['submitted_at']     = now();
                $updateData['closed_at']        = null;
                $updateData['pja_reviewed_at']  = null;
                $updateData['return_origin']    = null;
                $updateData['return_target']    = null;
            } elseif (in_array($fl->status, [FieldLeadershipStatus::ON_REVIEW_CRS, FieldLeadershipStatus::PENDING_CRS])) {
                // Bila dokumen On Review CRS diedit ulang untuk penyesuaian area/PJA baru, kembalikan ke On Review PJA
                $updateData['status']            = FieldLeadershipStatus::ON_REVIEW_PJA;
                $updateData['submitted_at']      = now();
                $updateData['pja_reviewed_at']   = null;
                $updateData['pja_change_reason'] = null;
                $updateData['pja_id_new']        = null;
                $updateData['return_origin']     = null;
                $updateData['return_target']     = null;
            } elseif ($fl->status === FieldLeadershipStatus::CLOSED) {
                // Bila dokumen Closed diedit ulang dan di-publish, kembalikan ke review PJA
                $updateData['status']          = FieldLeadershipStatus::ON_REVIEW_PJA;
                $updateData['submitted_at']    = now();
                $updateData['pja_reviewed_at'] = null;
                $updateData['closed_at']       = null;
            }
        }

        $deletedBlobPaths = [];
        DB::beginTransaction();
        try {
            DB::table('field_leaderships')->where('id', $id)->update($updateData);

            if (isset($updateData['status']) && $updateData['status'] !== $fl->status) {
                $activityDesc = $isRevisingCrs
                    ? "Perbaikan area/PJA baru diperbarui — dikembalikan ke PJA untuk review ulang"
                    : "Dokumen disubmit — status diubah ke '{$updateData['status']}'";

                DB::table('field_leadership_activities')->insert([
                    'id'          => (string) Str::uuid(),
                    'fl_id'       => $id,
                    'description' => $activityDesc,
                    'user_id'     => (string) auth()->id(),
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }

            // Sinkronkan data anak (members/positives/questions/risks + lampiran)
            // bila dikirim dari form edit.
            if ($request->hasAny(['members', 'positives', 'questions', 'risks'])) {
                $deletedBlobPaths = $this->replaceChildren($id, $request, $updateData['status'] ?? $fl->status);
            }

            // Auto-create / sync PICA documents on Publish jika langsung ke On Review CRS
            $effectiveStatus = $updateData['status'] ?? $fl->status;
            if ($request->input('publish') === 'Publish' && $effectiveStatus === FieldLeadershipStatus::ON_REVIEW_CRS) {
                $flFresh = DB::table('field_leaderships')->where('id', $id)->first();
                $this->createPicaDocumentsForFl($flFresh, 'Open');
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('FieldLeadership update failed: ' . $e->getMessage(), ['id' => $id]);
            return ResponseFormatter::error('Gagal memperbarui: ' . $e->getMessage(), 500);
        }

        $this->deleteBlobsIfUnreferenced($deletedBlobPaths);

        $flFresh = DB::table('field_leaderships')->where('id', $id)->first();

        // Kirim notifikasi email saat dokumen diterbitkan dari Draft atau terjadi transisi status ke tahap review
        if ($this->shouldSendUpdateNotification(
            (string) ($fl->published ?? 'Draft'),
            (string) ($fl->status ?? ''),
            (string) $request->input('publish', 'Draft'),
            (string) ($flFresh?->status ?? $effectiveStatus)
        )) {
            $trigger = $this->resolveSubmitNotificationTrigger(
                (string) $request->input('publish', 'Draft'),
                (string) ($flFresh?->status ?? $effectiveStatus)
            );
            if ($trigger !== null) {
                $this->sendFlNotification($flFresh ?: $fl, $trigger);
            }
        }

        \App\Services\UserActivityLogService::log(
            module: 'field_leadership',
            action: 'update',
            resource: 'FieldLeadership',
            resourceId: $id,
            description: "Memperbarui observasi {$fl->fl_number}",
            oldData: (array) $fl,
            newData: $flFresh ? (array) $flFresh : null,
            request: $request,
        );

        return ResponseFormatter::success(['id' => $id], 'Observation updated successfully');
    }

    /**
     * Tentukan apakah update dokumen perlu mengirim notifikasi email submit/resubmit.
     */
    protected function shouldSendUpdateNotification(
        string $previousPublished,
        string $previousStatus,
        string $publish,
        string $effectiveStatus
    ): bool {
        if ($publish !== 'Publish' || $effectiveStatus === FieldLeadershipStatus::DRAFT) {
            return false;
        }

        return $previousPublished === 'Draft' || $effectiveStatus !== $previousStatus;
    }

    /**
     * Tentukan trigger notifikasi email saat dokumen diterbitkan (bukan Draft).
     */
    protected function resolveSubmitNotificationTrigger(string $publish, string $status): ?string
    {
        if ($publish !== 'Publish' || $status === FieldLeadershipStatus::DRAFT) {
            return null;
        }

        return in_array($status, [
            FieldLeadershipStatus::ON_REVIEW_CRS,
            FieldLeadershipStatus::PENDING_CRS,
        ], true) ? 'submit_crs' : 'submit_pja';
    }

    // ── DELETE observations ──────────────────────────────────────────────────
    /**
     * DELETE /api/field-leadership/observations
     * Body: { ids: [uuid, ...] }
     *
     * Aturan:
     * - Hanya maker dokumen atau admin modul yang boleh menghapus.
     * - Dokumen berstatus final (Closed / Not Followed Up) hanya dapat dihapus oleh Admin.
     * - PICA turunan ikut dibersihkan saat dokumen dihapus.
     */
    public function destroy(Request $request)
    {
        $ids = array_values(array_filter((array) $request->input('ids', [])));
        if (empty($ids)) {
            return ResponseFormatter::error('No IDs provided', 422);
        }

        $docs = DB::table('field_leaderships')->whereIn('id', $ids)->get();
        if ($docs->isEmpty()) {
            return ResponseFormatter::error('Observation not found', 404);
        }

        $isAdmin = $this->flUserIsModuleAdmin();

        foreach ($docs as $doc) {
            if (!$this->flUserIsCreator($doc) && !$isAdmin) {
                return ResponseFormatter::error(
                    "Anda tidak berwenang menghapus dokumen '{$doc->id}'.", 403
                );
            }
            if (in_array($doc->status, FieldLeadershipStatus::FINAL, true) && !$isAdmin) {
                return ResponseFormatter::error(
                    "Dokumen dengan status '{$doc->status}' hanya dapat dihapus oleh Admin.", 422
                );
            }
        }

        // PICA turunan dari risks dokumen ini yang belum closed (atau semua bila dihapus admin)
        $riskIds = DB::table('field_leadership_risks')->whereIn('fl_id', $ids)->pluck('id');
        $posIds = DB::table('field_leadership_positives')->whereIn('fl_id', $ids)->pluck('id');
        $allRiskOrPosIds = $riskIds->merge($posIds)->filter()->unique()->values();
        $activityIds = DB::table('field_leadership_activities')->whereIn('fl_id', $ids)->pluck('id');

        $blobPaths = [];
        if ($allRiskOrPosIds->isNotEmpty()) {
            $blobPaths = array_merge(
                $blobPaths,
                DB::table('field_leadership_risk_files')->whereIn('fl_risk_id', $allRiskOrPosIds)->pluck('file')->all()
            );
        }
        if ($activityIds->isNotEmpty()) {
            $blobPaths = array_merge(
                $blobPaths,
                DB::table('field_leadership_activity_files')->whereIn('fl_activity_id', $activityIds)->pluck('file')->all()
            );
        }

        DB::beginTransaction();
        try {
            if ($riskIds->isNotEmpty()) {
                $picaQuery = DB::table('pica_documents')
                    ->where('source', 'Field Leadership')
                    ->whereIn('source_id', $riskIds);
                if (!$isAdmin) {
                    $picaQuery->where('status', '!=', FieldLeadershipStatus::CLOSED);
                }
                $picaQuery->delete();
            }

            // PICA yang terhubung ke dokumen FL langsung (misal temuan positif FL closed)
            $picaFlQuery = DB::table('pica_documents')
                ->where('source', 'Field Leadership')
                ->whereIn('source_id', $ids);
            if (!$isAdmin) {
                $picaFlQuery->where('status', '!=', FieldLeadershipStatus::CLOSED);
            }
            $picaFlQuery->delete();

            // Hapus risk & positive files eksplisit (positive file tidak ikut FK cascade ke field_leadership_risks)
            if ($allRiskOrPosIds->isNotEmpty()) {
                DB::table('field_leadership_risk_files')->whereIn('fl_risk_id', $allRiskOrPosIds)->delete();
            }

            // Anak-anaknya terhapus otomatis via FK cascadeOnDelete
            DB::table('field_leaderships')->whereIn('id', $ids)->delete();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('FieldLeadership delete failed: ' . $e->getMessage(), ['ids' => $ids]);
            return ResponseFormatter::error('Gagal menghapus: ' . $e->getMessage(), 500);
        }

        // Best-effort cleanup after DB commit so failed deletes never drop a live or mirrored blob.
        $this->deleteBlobsIfUnreferenced($blobPaths);

        \App\Services\UserActivityLogService::log(
            module: 'field_leadership',
            action: 'delete',
            resource: 'FieldLeadership',
            resourceId: implode(',', $ids),
            description: "Menghapus " . count($ids) . " observasi Field Leadership",
            oldData: $docs->count() === 1
                ? (array) $docs->first()
                : $docs->map(fn ($d) => (array) $d)->values()->all(),
            request: $request,
        );

        return ResponseFormatter::success(null, 'Observations deleted successfully');
    }

    // ── Dashboard Analytics ───────────────────────────────────────────────────
    /**
     * GET /api/field-leadership/analytics
     * Agregasi data analitik untuk visualisasi grafik HR vs PTO/TTT
     */
    public function analytics(Request $request)
    {
        $viewType  = $request->query('view', 'hazard_report'); // 'hazard_report' | 'pto_ttt'
        $search    = $request->query('search', '');
        $startDate = $request->query('start_date');
        $endDate   = $request->query('end_date');
        $preset    = $request->query('preset');
        $month     = $request->query('month');
        $year      = $request->query('year');

        if ($preset === 'today' && (!$startDate || !$endDate)) {
            $startDate = now()->toDateString();
            $endDate   = now()->toDateString();
        } elseif ($preset === '1month' && (!$startDate || !$endDate)) {
            $startDate = now()->subMonth()->toDateString();
            $endDate   = now()->toDateString();
        }

        $cSub = DB::table('companies')->select('id', DB::raw('MAX(company_name) as company_name'))->groupBy('id');
        $dSub = DB::table('departments')->select('id', DB::raw('MAX(name) as name'))->groupBy('id');
        $eSub = DB::table('employees')->select('id', DB::raw('MAX(name) as name'))->groupBy('id');

        $query = DB::table('field_leaderships as fl')
            ->leftJoinSub($cSub, 'c', 'fl.company_id', '=', 'c.id')
            ->leftJoinSub($dSub, 'd', 'fl.department_id', '=', 'd.id')
            ->leftJoinSub($eSub, 'e', 'fl.created_by', '=', 'e.id');

        // Scope observasi tidak diterapkan pada widget analitik dashboard agar terbuka untuk semua user seperti Document System
        // $this->flApplyObservationScope($query);

        if ($viewType === 'hazard_report') {
            $query->where('fl.type', 'Hazard Report');
        } else {
            $query->whereIn('fl.type', ['Planned Task Observation', 'Take Time Talk']);
        }

        if ($startDate && $endDate) {
            $query->whereBetween('fl.date', [$startDate, $endDate]);
        } elseif ($startDate) {
            $query->where('fl.date', '>=', $startDate);
        } elseif ($endDate) {
            $query->where('fl.date', '<=', $endDate);
        } else {
            if ($year) {
                $query->whereYear('fl.date', $year);
            }
            if ($month) {
                $query->whereMonth('fl.date', $month);
            }
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('e.name', 'like', "%{$search}%")
                  ->orWhere('fl.created_by', 'like', "%{$search}%")
                  ->orWhereExists(function ($sub) use ($search) {
                      $sub->select(DB::raw(1))
                          ->from('field_leadership_members as m')
                          ->leftJoin('employees as me', 'm.employee_id', '=', 'me.id')
                          ->whereColumn('m.fl_id', 'fl.id')
                          ->where('me.name', 'like', "%{$search}%");
                  });
            });
        }

        $flIds = (clone $query)->pluck('fl.id');

        // 1. Perusahaan (Bar)
        $byCompany = (clone $query)
            ->select(DB::raw("COALESCE(c.company_name, fl.detail_company, 'Lainnya') as name"), DB::raw('COUNT(*) as count'))
            ->groupBy('name')
            ->orderByDesc('count')
            ->limit(8)
            ->get();

        // 2. Departemen (Bar)
        $byDepartment = (clone $query)
            ->select(DB::raw("COALESCE(d.name, 'Lainnya') as name"), DB::raw('COUNT(*) as count'))
            ->groupBy('name')
            ->orderByDesc('count')
            ->limit(8)
            ->get();

        // 3. Status (Open & Closed) (Pie)
        $byStatus = (clone $query)
            ->select('fl.status as name', DB::raw('COUNT(*) as count'))
            ->groupBy('fl.status')
            ->get();

        // 4. Data Risiko
        $risksQuery = DB::table('field_leadership_risks as r')
            ->whereIn('r.fl_id', $flIds)
            ->leftJoin('field_leadership_potency_and_consequnces as p', 'r.potency_id', '=', 'p.id')
            ->leftJoin('field_leadership_kta_and_ttas as k', 'r.type_id', '=', 'k.id')
            ->leftJoin('field_leadership_categories as cat', 'r.category_id', '=', 'cat.id');

        // Bahaya (Potensi) (Pie)
        $byDanger = (clone $risksQuery)
            ->select(DB::raw("COALESCE(p.name, 'Lainnya') as name"), DB::raw('COUNT(*) as count'))
            ->groupBy('name')
            ->orderByDesc('count')
            ->limit(6)
            ->get();

        // KTA (Pie)
        $byKta = (clone $risksQuery)
            ->where(function ($q) {
                $q->where('k.type', 'KTA')->orWhere('k.type', 'Kondisi Tidak Aman');
            })
            ->select(DB::raw("COALESCE(k.name, 'Lainnya') as name"), DB::raw('COUNT(*) as count'))
            ->groupBy('name')
            ->orderByDesc('count')
            ->limit(6)
            ->get();

        // Kategori Bahaya (Bar)
        $byCategory = (clone $risksQuery)
            ->select(DB::raw("COALESCE(cat.name, 'Lainnya') as name"), DB::raw('COUNT(*) as count'))
            ->groupBy('name')
            ->orderByDesc('count')
            ->limit(6)
            ->get();

        // TTA (Pie) - Khusus PTO & TTT
        $byTta = (clone $risksQuery)
            ->where(function ($q) {
                $q->where('k.type', 'TTA')->orWhere('k.type', 'Tindakan Tidak Aman');
            })
            ->select(DB::raw("COALESCE(k.name, 'Lainnya') as name"), DB::raw('COUNT(*) as count'))
            ->groupBy('name')
            ->orderByDesc('count')
            ->limit(6)
            ->get();

        // 6 Pertanyaan Klasifikasi Risiko (Bar) - Khusus PTO
        $byQuestions = DB::table('field_leadership_question_ptos as q')
            ->whereIn('q.fl_id', $flIds)
            ->select('q.question as name', DB::raw("SUM(CASE WHEN q.answer = 'Ya' THEN 1 ELSE 0 END) as count"))
            ->groupBy('q.question')
            ->get();

        return ResponseFormatter::success([
            'by_company'    => $byCompany,
            'by_department' => $byDepartment,
            'by_status'     => $byStatus,
            'by_danger'     => $byDanger,
            'by_kta'        => $byKta,
            'by_category'   => $byCategory,
            'by_tta'        => $byTta,
            'by_questions'  => $byQuestions,
            'total'         => count($flIds),
        ], 'Analytics data retrieved');
    }

    // ── Master data for forms ────────────────────────────────────────────────
    /**
     * Ambil daftar CCOW dan Company aktif (non-soft-deleted) untuk dropdown master.
     */
    protected function masterCompaniesAndCcows(?string $ccowId = null): array
    {
        $ccows = DB::table('companies')
            ->whereNull('deleted_at')
            ->select('id', 'company_name as name', 'type')
            ->whereRaw("UPPER(type) = 'INTERNAL'")
            ->orderBy('company_name')
            ->get();

        $companyQuery = DB::table('companies')
            ->whereNull('deleted_at')
            ->select('id', 'company_name as name', 'type', 'document_code', 'ccow_id', 'ccow_id as parent_company_id', 'user_id');
        if ($ccowId) {
            $companyQuery->where(function ($q) use ($ccowId) {
                $q->where('id', $ccowId)->orWhere('ccow_id', $ccowId);
            });
        }
        $companies = $companyQuery->orderBy('company_name')->get();

        return [
            'ccows'     => $ccows,
            'companies' => $companies,
        ];
    }

    /**
     * GET /api/field-leadership/master-data
     * Supports cascading filters: ?ccow_id=&department_id=&section_id=
     */
    public function masterData(Request $request)
    {
        $ccowId       = $request->query('ccow_id');
        $departmentId = $request->query('department_id');
        $sectionId    = $request->query('section_id');

        ['ccows' => $ccows, 'companies' => $companies] = $this->masterCompaniesAndCcows($ccowId);

        // Departments
        $departments = DB::table('departments')
            ->whereNull('deleted_at')
            ->select('id', 'name', DB::raw("name as display_name"))
            ->orderBy('name')->get();

        // Sections — filter by department if provided
        $sectionQuery = DB::table('sections as s')
            ->leftJoin('departments as d', 's.department_id', '=', 'd.id')
            ->whereNull('s.deleted_at')
            ->select('s.id', 's.name', 's.department_id', 'd.name as department_name');
        if ($departmentId) {
            $sectionQuery->where(function ($q) use ($departmentId) {
                if (is_numeric($departmentId) || preg_match('/^[0-9a-fA-F-]{36}$/', $departmentId)) {
                    $q->where('s.department_id', $departmentId);
                } else {
                    $q->where('d.name', $departmentId);
                }
            });
        }
        $sections = $sectionQuery->orderBy('s.name')->get();

        // Area locations — via pivot section_area_locations
        $areaLocQuery = DB::table('area_locations as al')
            ->whereNull('al.deleted_at')
            ->select('al.id', 'al.name');
        if ($sectionId) {
            $areaLocQuery->join('section_area_locations as sal', 'sal.area_location_id', '=', 'al.id')
                         ->where('sal.section_id', $sectionId);
        }
        $areaLocations = $areaLocQuery->orderBy('al.name')->get();

        // Area managers — via pivot section_area_managers
        $pjaQuery = DB::table('area_managers as am')
            ->leftJoin('users as u', 'am.user_id', '=', 'u.id')
            ->leftJoin('area_manager_locations as aml', 'aml.area_manager_id', '=', 'am.id')
            ->leftJoin('area_locations as al', 'al.id', '=', 'aml.area_location_id')
            ->whereNull('am.deleted_at')
            ->whereNull('u.deleted_at')
            ->select(
                'am.id',
                DB::raw("COALESCE(u.name, '—') as name"),
                'am.user_id',
                DB::raw("GROUP_CONCAT(DISTINCT al.name ORDER BY al.name SEPARATOR ', ') as area_name"),
                DB::raw("GROUP_CONCAT(DISTINCT aml.area_location_id SEPARATOR ',') as location_ids")
            )
            ->groupBy('am.id', 'u.name', 'am.user_id');
        if ($sectionId) {
            $pjaQuery->join('section_area_managers as sam', 'sam.area_manager_id', '=', 'am.id')
                     ->where('sam.section_id', $sectionId);
        }
        $areaManagers = $pjaQuery->orderBy('u.name')->get();

        // Users for PJO/KTT
        $users = DB::table('users')
            ->whereNull('deleted_at')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        // Employees — internal (employees.company_id → companies.type)
        $employeesInternal = DB::table('employees as e')
            ->leftJoin('companies as c', 'e.company_id', '=', 'c.id')
            ->whereNull('c.deleted_at')
            ->whereRaw("UPPER(c.type) = 'INTERNAL'")
            ->select('e.id', 'e.name', 'c.company_name')
            ->orderBy('e.name')
            ->get();

        // Employees — contractor
        $employeesContractor = DB::table('employees as e')
            ->leftJoin('companies as c', 'e.company_id', '=', 'c.id')
            ->whereNull('c.deleted_at')
            ->whereRaw("UPPER(REPLACE(REPLACE(c.type, '-', ''), ' ', '')) = 'CONTRACTOR'")
            ->select('e.id', 'e.name', 'c.company_name')
            ->orderBy('e.name')
            ->get();

        // Employees — subcontractor
        $employeesSubcontractor = DB::table('employees as e')
            ->leftJoin('companies as c', 'e.company_id', '=', 'c.id')
            ->whereNull('c.deleted_at')
            ->whereRaw("UPPER(REPLACE(REPLACE(c.type, '-', ''), ' ', '')) IN ('SUBCONTRACTOR', 'SUBCONTRACT')")
            ->select('e.id', 'e.name', 'c.company_name')
            ->orderBy('e.name')
            ->get();

        // Employees — subsubcontractor
        $employeesSubsubcontractor = DB::table('employees as e')
            ->leftJoin('companies as c', 'e.company_id', '=', 'c.id')
            ->whereNull('c.deleted_at')
            ->whereRaw("UPPER(REPLACE(REPLACE(c.type, '-', ''), ' ', '')) IN ('SUBSUBCONTRACTOR', 'SUBSUBCONTRACT')")
            ->select('e.id', 'e.name', 'c.company_name')
            ->orderBy('e.name')
            ->get();

        // Employees — external (all non-internal fallback)
        $employeesExternal = DB::table('employees as e')
            ->leftJoin('companies as c', 'e.company_id', '=', 'c.id')
            ->where(function ($q) {
                $q->whereNull('c.type')->orWhereRaw("UPPER(c.type) != 'INTERNAL'");
            })
            ->select('e.id', 'e.name', 'c.company_name')
            ->orderBy('e.name')
            ->get();

        // KTA & TTA — natural sort code
        $ktaTta = DB::table('field_leadership_kta_and_ttas')
            ->select('id', 'code', 'name', 'type')
            ->orderBy('type')->orderByRaw('LENGTH(code) ASC')->orderBy('code')
            ->get();

        // Categories
        $categories = DB::table('field_leadership_categories')
            ->whereIn('name', ['Kondisi Tidak Aman', 'Tindakan Tidak Aman'])
            ->select('id', 'name')
            ->get();

        // Potency — order by tingkat risiko L→M→H→C→N/A
        $potencies = DB::table('field_leadership_potency_and_consequnces')
            ->select('id', 'code', 'name')
            ->orderByRaw("FIELD(code, 'L','M','H','C','N/A')")
            ->orderBy('code')
            ->get();

        // Parameters
        $params = DB::table('field_leadership_parameters')->first();

        // PTO questions
        $questions = [
            ['key' => 'q1', 'text' => 'Risiko di area kerja anda telah dilakukan pengendalian dan tidak membahayakan anda?', 'has_answer' => true],
            ['key' => 'q2', 'text' => 'Apakah tersedia pengendalian penting tersedia untuk melindungi Anda?',               'has_answer' => true],
            ['key' => 'q3', 'text' => 'Bagaimana Anda mengetahui pengendalian penting tersebut efektif?',                   'has_answer' => false],
            ['key' => 'q4', 'text' => 'Apakah semua langkah kerja di dalam SOP/INK/JSA telah sesuai dengan pekerjaan yang dilakukan?',         'has_answer' => true],
            ['key' => 'q5', 'text' => 'Pekerja memahami SOP sesuai dengan pekerjaan?',                                     'has_answer' => true],
            ['key' => 'q6', 'text' => 'Apakah ada opportunity untuk proses SOP/INK/JSA yang lebih efisien, produktif dan aman?', 'has_answer' => true],
            ['key' => 'q7', 'text' => 'Apakah APD yang digunakan sesuai dengan pekerjaan?',                                'has_answer' => true],
        ];

        // Current logged-in user's employee profile for auto-selecting Anggota Tim
        $currentUserMember = null;
        if ($userId = auth()->id()) {
            $emp = DB::table('employees as e')
                ->leftJoin('companies as c', 'e.company_id', '=', 'c.id')
                ->where('e.user_id', $userId)
                ->whereNull('c.deleted_at')
                ->select('e.id', 'c.type as company_type')
                ->first();

            if ($emp && $emp->company_type) {
                $norm = strtoupper(str_replace(['-', ' '], '', (string) $emp->company_type));
                $memberType = match ($norm) {
                    'INTERNAL'                         => 'Internal',
                    'CONTRACTOR'                       => 'Contractor',
                    'SUBCONTRACTOR', 'SUBCONTRACT'     => 'Subcontractor',
                    'SUBSUBCONTRACTOR', 'SUBSUBCONTRACT' => 'Subsubcontractor',
                    default                            => null,
                };
                if ($memberType !== null) {
                    $currentUserMember = [
                        'type'        => $memberType,
                        'employee_id' => $emp->id,
                    ];
                }
            }
        }

        return ResponseFormatter::success([
            'ccows'               => $ccows,
            'companies'           => $companies,
            'departments'         => $departments,
            'sections'            => $sections,
            'area_locations'      => $areaLocations,
            'area_managers'       => $areaManagers,
            'users'               => $users,
            'employees_internal'        => $employeesInternal,
            'employees_contractor'      => $employeesContractor,
            'employees_subcontractor'   => $employeesSubcontractor,
            'employees_subsubcontractor'=> $employeesSubsubcontractor,
            'employees_external'        => $employeesExternal,
            'current_user_member'       => $currentUserMember,
            'categories'         => $categories,
            'kta_tta'            => $ktaTta,
            'potencies'          => $potencies,
            'params'             => $params,
            'questions'          => $questions,
            'types'              => self::TYPES,
        ], 'Master data retrieved successfully');
    }

    public function sasUrlActivityFile(string $id)
    {
        $file = DB::table('field_leadership_activity_files')->where('id', $id)->first();
        if (!$file) return response()->json(['url' => null], 404);

        $activity = DB::table('field_leadership_activities')->where('id', $file->fl_activity_id)->first();
        if ($activity) {
            $fl = DB::table('field_leaderships')->where('id', $activity->fl_id)->first();
            if ($fl && !$this->flCanManage($fl)) abort(403, 'Anda tidak berhak mengakses file ini.');
        }

        $sas = GetBlobSasUri('aims-cntr', $file->file);
        $url = is_array($sas) ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? null) : $sas;
        return response()->json(['url' => $url]);
    }

    // ── Preview activity file ──────────────────────────────────────────────────
    public function previewActivityFile(string $id)
    {
        $file = DB::table('field_leadership_activity_files')->where('id', $id)->first();
        if (!$file) abort(404, 'File tidak ditemukan.');

        // IDOR guard: only maker/PJA/CRS can view
        $activity = DB::table('field_leadership_activities')->where('id', $file->fl_activity_id)->first();
        if ($activity) {
            $fl = DB::table('field_leaderships')->where('id', $activity->fl_id)->first();
            if ($fl && !$this->flCanManage($fl)) abort(403, 'Anda tidak berhak mengakses file ini.');
        }

        $filePath = $file->file;
        $fileName = basename($filePath);
        $ext      = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $mimeType = match($ext) {
            'pdf'         => 'application/pdf',
            'png'         => 'image/png',
            'jpg','jpeg'  => 'image/jpeg',
            'gif'         => 'image/gif',
            'webp'        => 'image/webp',
            'docx'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc'         => 'application/msword',
            'xlsx'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls'         => 'application/vnd.ms-excel',
            'pptx'        => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'ppt'         => 'application/vnd.ms-powerpoint',
            default       => 'application/octet-stream',
        };

        $sas = GetBlobSasUri('aims-cntr', $filePath);
        $url = is_array($sas)
            ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? null)
            : $sas;

        if ($url) {
            try {
                $client = new \GuzzleHttp\Client([
                    'verify'  => config('app.env') === 'production',
                    'timeout' => 30,
                ]);
                $contents = $client->get($url)->getBody()->getContents();
                return response($contents, 200, [
                    'Content-Type'        => $mimeType,
                    'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
                    'Cache-Control'       => 'no-cache, no-store, must-revalidate',
                    'Pragma'              => 'no-cache',
                    'Expires'             => '0',
                ]);
            } catch (\Throwable $e) {
                \Log::warning('FieldLeadership: failed to fetch activity blob via Guzzle: ' . $e->getMessage(), ['path' => $filePath]);
            }
        }

        $localPath = \Illuminate\Support\Facades\Storage::disk('public')->path($filePath);
        if (file_exists($localPath)) {
            return response()->file($localPath, [
                'Content-Type'        => $mimeType,
                'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
            ]);
        }

        abort(404, 'File tidak dapat diakses.');
    }

    public function downloadActivityFile(string $id)
    {
        $file = DB::table('field_leadership_activity_files')->where('id', $id)->first();
        if (!$file) abort(404, 'File tidak ditemukan.');

        $activity = DB::table('field_leadership_activities')->where('id', $file->fl_activity_id)->first();
        if ($activity) {
            $fl = DB::table('field_leaderships')->where('id', $activity->fl_id)->first();
            if ($fl && !$this->flCanManage($fl)) abort(403, 'Anda tidak berhak mengakses file ini.');
        }

        $filePath = $file->file;
        $fileName = basename($filePath);

        $sas = GetBlobSasUri('aims-cntr', $filePath);
        $url = is_array($sas)
            ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? null)
            : $sas;

        if ($url) return redirect($url);

        $localPath = \Illuminate\Support\Facades\Storage::disk('public')->path($filePath);
        if (file_exists($localPath)) return response()->download($localPath, $fileName);

        abort(404, 'File tidak ditemukan.');
    }

    // ── Preview risk file ─────────────────────────────────────────────────────
    public function sasUrlRiskFile(string $id)
    {
        $file = DB::table('field_leadership_risk_files')->where('id', $id)->first();
        if (!$file) return response()->json(['url' => null], 404);

        $risk = DB::table('field_leadership_risks')->where('id', $file->fl_risk_id)->first();
        if ($risk) {
            $fl = DB::table('field_leaderships')->where('id', $risk->fl_id)->first();
            if ($fl && !$this->flCanManage($fl)) abort(403, 'Anda tidak berhak mengakses file ini.');
        } else {
            $pos = DB::table('field_leadership_positives')->where('id', $file->fl_risk_id)->first();
            if ($pos) {
                $fl = DB::table('field_leaderships')->where('id', $pos->fl_id)->first();
                if ($fl && !$this->flCanManage($fl)) abort(403, 'Anda tidak berhak mengakses file ini.');
            }
        }

        $sas = GetBlobSasUri('aims-cntr', $file->file);
        $url = is_array($sas) ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? null) : $sas;
        return response()->json(['url' => $url]);
    }

    public function previewRiskFile(string $id)
    {
        $file = DB::table('field_leadership_risk_files')->where('id', $id)->first();
        if (!$file) abort(404, 'File tidak ditemukan.');

        $risk = DB::table('field_leadership_risks')->where('id', $file->fl_risk_id)->first();
        if ($risk) {
            $fl = DB::table('field_leaderships')->where('id', $risk->fl_id)->first();
            if ($fl && !$this->flCanManage($fl)) abort(403, 'Anda tidak berhak mengakses file ini.');
        } else {
            $pos = DB::table('field_leadership_positives')->where('id', $file->fl_risk_id)->first();
            if ($pos) {
                $fl = DB::table('field_leaderships')->where('id', $pos->fl_id)->first();
                if ($fl && !$this->flCanManage($fl)) abort(403, 'Anda tidak berhak mengakses file ini.');
            }
        }

        $filePath = $file->file;
        $fileName = basename($filePath);
        $ext      = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $mimeType = match($ext) {
            'pdf'         => 'application/pdf',
            'png'         => 'image/png',
            'jpg','jpeg'  => 'image/jpeg',
            'gif'         => 'image/gif',
            'webp'        => 'image/webp',
            'docx'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc'         => 'application/msword',
            'xlsx'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls'         => 'application/vnd.ms-excel',
            'pptx'        => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'ppt'         => 'application/vnd.ms-powerpoint',
            default       => 'application/octet-stream',
        };

        // Try blob storage first
        $sas = GetBlobSasUri('aims-cntr', $filePath);
        $url = is_array($sas)
            ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? null)
            : $sas;

        if ($url) {
            try {
                $client = new \GuzzleHttp\Client([
                    'verify'  => config('app.env') === 'production',
                    'timeout' => 30,
                ]);
                $contents = $client->get($url)->getBody()->getContents();
                return response($contents, 200, [
                    'Content-Type'        => $mimeType,
                    'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
                    'Cache-Control'       => 'no-cache, no-store, must-revalidate',
                    'Pragma'              => 'no-cache',
                    'Expires'             => '0',
                ]);
            } catch (\Throwable $e) {
                \Log::warning('FieldLeadership: failed to fetch blob file via Guzzle: ' . $e->getMessage(), ['path' => $filePath]);
            }
        }

        // Fallback: local storage
        $localPath = \Illuminate\Support\Facades\Storage::disk('public')->path($filePath);
        if (file_exists($localPath)) {
            return response()->file($localPath, [
                'Content-Type'        => $mimeType,
                'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
            ]);
        }

        abort(404, 'File tidak dapat diakses.');
    }

    // ── Download risk file ────────────────────────────────────────────────────
    public function downloadRiskFile(string $id)
    {
        $file = DB::table('field_leadership_risk_files')->where('id', $id)->first();
        if (!$file) abort(404, 'File tidak ditemukan.');

        $risk = DB::table('field_leadership_risks')->where('id', $file->fl_risk_id)->first();
        if ($risk) {
            $fl = DB::table('field_leaderships')->where('id', $risk->fl_id)->first();
            if ($fl && !$this->flCanManage($fl)) abort(403, 'Anda tidak berhak mengakses file ini.');
        } else {
            $pos = DB::table('field_leadership_positives')->where('id', $file->fl_risk_id)->first();
            if ($pos) {
                $fl = DB::table('field_leaderships')->where('id', $pos->fl_id)->first();
                if ($fl && !$this->flCanManage($fl)) abort(403, 'Anda tidak berhak mengakses file ini.');
            }
        }

        $filePath = $file->file;
        $fileName = basename($filePath);

        $sas = GetBlobSasUri('aims-cntr', $filePath);
        $url = is_array($sas)
            ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? null)
            : $sas;

        if ($url) return redirect($url);

        $localPath = \Illuminate\Support\Facades\Storage::disk('public')->path($filePath);
        if (file_exists($localPath)) return response()->download($localPath, $fileName);

        abort(404, 'File tidak ditemukan.');
    }

    // ── Sinkronisasi data anak (dipakai store & update) ──────────────────────
    /**
     * Ganti seluruh data anak dokumen (questions/members/positives/risks)
     * dengan payload dari request. Dipanggil di dalam transaksi.
     */
    private function deleteBlobsIfUnreferenced(array $paths): void
    {
        foreach (array_unique(array_filter($paths)) as $path) {
            $stillUsed = DB::table('field_leadership_risk_files')->where('file', $path)->exists()
                || DB::table('field_leadership_activity_files')->where('file', $path)->exists()
                || DB::table('pica_files')->where('file', $path)->exists()
                || DB::table('pica_activity_files')->where('file', $path)->exists();

            if (!$stillUsed) {
                deleteFromBlobStorage('aims-cntr', $path);
            }
        }
    }

    private function replaceChildren(string $flId, Request $request, string $status): array
    {
        $deletedBlobPaths = [];
        // Questions (PTO only)
        DB::table('field_leadership_question_ptos')->where('fl_id', $flId)->delete();
        if ($request->type === 'Planned Task Observation' && $request->filled('questions')) {
            foreach ($request->questions as $q) {
                if (empty($q['question'])) continue;
                DB::table('field_leadership_question_ptos')->insert([
                    'id'          => (string) Str::uuid(),
                    'fl_id'       => $flId,
                    'question'    => $q['question'],
                    'answer'      => $q['answer'] ?? '-',
                    'description' => $q['description'] ?? null,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
        }

        // Members
        DB::table('field_leadership_members')->where('fl_id', $flId)->delete();
        if ($request->filled('members')) {
            foreach ($request->members as $m) {
                if (!empty($m['employee_id']) && !empty($m['type'])) {
                    DB::table('field_leadership_members')->insert([
                        'id'          => (string) Str::uuid(),
                        'fl_id'       => $flId,
                        'type'        => $m['type'],
                        'employee_id' => $m['employee_id'],
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                }
            }
            \Modules\FieldLeadership\App\Services\SapSyncService::syncObservationMembers($flId, $request->members, $request->date);
        }

        // Sinkronkan observer utama ke SAP actual
        \Modules\FieldLeadership\App\Services\SapSyncService::syncObserver($flId, auth()->user()?->employee_id ?? (string) auth()->id(), $request->date);

        // Positive conditions (not for Hazard Report)
        $oldPosIds = DB::table('field_leadership_positives')->where('fl_id', $flId)->pluck('id');
        $retainedPosFiles = [];
        if ($request->filled('positives')) {
            foreach ((array) $request->positives as $p) {
                $retainedPosFiles = array_merge($retainedPosFiles, (array) ($p['existing_file_ids'] ?? []));
            }
        }
        $retainedPosFiles = array_values(array_filter($retainedPosFiles));

        if ($oldPosIds->isNotEmpty()) {
            $delPosFilesQuery = DB::table('field_leadership_risk_files')
                ->whereIn('fl_risk_id', $oldPosIds)
                ->where('type', 'Kondisi Positif');
            if (!empty($retainedPosFiles)) {
                $delPosFilesQuery->whereNotIn('id', $retainedPosFiles);
            }
            $deletedBlobPaths = array_merge($deletedBlobPaths, (clone $delPosFilesQuery)->pluck('file')->all());
            $delPosFilesQuery->delete();

            if (!empty($retainedPosFiles)) {
                DB::table('field_leadership_risk_files')->whereIn('id', $retainedPosFiles)->update(['fl_risk_id' => null]);
            }
        }
        DB::table('field_leadership_positives')->where('fl_id', $flId)->delete();

        if ($request->type !== 'Hazard Report' && $request->filled('positives')) {
            foreach ($request->positives as $idx => $p) {
                if (empty($p['description'])) continue;
                $posId = !empty($p['id']) ? $p['id'] : (string) Str::uuid();
                DB::table('field_leadership_positives')->insert([
                    'id'          => $posId,
                    'fl_id'       => $flId,
                    'description' => $p['description'],
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);

                $retainedFiles = array_filter((array) ($p['existing_file_ids'] ?? []));
                if (!empty($retainedFiles)) {
                    DB::table('field_leadership_risk_files')
                        ->whereIn('id', $retainedFiles)
                        ->update(['fl_risk_id' => $posId]);
                }

                // Upload lampiran kondisi positif baru
                $this->uploadRiskFiles($request, (int) $idx, $posId, 'files', 'Kondisi Positif', 'positives');
            }
        }

        // Risks — replace penuh; PICA turunan dari risk lama yang belum closed ikut dibersihkan
        $hasRiskObserved = $request->type === 'Hazard Report'
            ? true
            : ($request->has('has_risk_condition')
                ? $request->boolean('has_risk_condition')
                : $request->filled('risks'));

        $oldRiskIds = DB::table('field_leadership_risks')->where('fl_id', $flId)->pluck('id');
        if ($oldRiskIds->isNotEmpty()) {
            $retainedIds = [];
            if ($hasRiskObserved && $request->filled('risks')) {
                foreach ((array) $request->risks as $r) {
                    $retainedIds = array_merge(
                        $retainedIds,
                        (array) ($r['existing_file_ids'] ?? []),
                        (array) ($r['existing_file_ca_ids'] ?? [])
                    );
                }
            }
            $retainedIds = array_values(array_filter($retainedIds));

            $fileDeleteQuery = DB::table('field_leadership_risk_files')->whereIn('fl_risk_id', $oldRiskIds);
            if (!empty($retainedIds)) {
                $fileDeleteQuery->whereNotIn('id', $retainedIds);
            }
            $deletedBlobPaths = array_merge($deletedBlobPaths, (clone $fileDeleteQuery)->pluck('file')->all());
            $fileDeleteQuery->delete();

            if (!empty($retainedIds)) {
                DB::table('field_leadership_risk_files')->whereIn('id', $retainedIds)->update(['fl_risk_id' => null]);
            }

            DB::table('field_leadership_risks')->where('fl_id', $flId)->delete();
            DB::table('pica_documents')
                ->where('source', 'Field Leadership')
                ->whereIn('source_id', $oldRiskIds)
                ->where('status', '!=', FieldLeadershipStatus::CLOSED)
                ->delete();
        }

        if ($hasRiskObserved && $request->filled('risks')) {
            foreach ($request->risks as $idx => $r) {
                if (empty($r['description'])) continue;
                $riskId = (string) Str::uuid();
                $isRepaired = (!empty($r['repaired']) && ($r['repaired'] === true || $r['repaired'] === '1' || $r['repaired'] === 1))
                    || !empty(trim($r['repair_action'] ?? ''));
                $riskStatus = 'Open';

                DB::table('field_leadership_risks')->insert([
                    'id'            => $riskId,
                    'fl_id'         => $flId,
                    'risk_condition'=> $r['description'],
                    'category_id'   => $r['category_id'] ?? null,
                    'type_id'       => $r['type_id'] ?? null,
                    'potency_id'    => $r['potency_id'] ?? null,
                    'repair_action' => $r['repair_action'] ?? '',
                    'due_date'      => !empty($r['due_date']) ? $r['due_date'] : null,
                    'type_action'   => $r['type_action'] ?? null,
                    'supervisor'    => $r['supervisor'] ?? null,
                    'status'        => $riskStatus,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);

                // Re-link file lama yang dipertahankan ke risk baru
                $retainedFiles = array_filter((array) ($r['existing_file_ids'] ?? []));
                if (!empty($retainedFiles)) {
                    DB::table('field_leadership_risk_files')
                        ->whereIn('id', $retainedFiles)
                        ->update(['fl_risk_id' => $riskId]);
                }

                $retainedCaFiles = array_filter((array) ($r['existing_file_ca_ids'] ?? []));
                if (!empty($retainedCaFiles)) {
                    DB::table('field_leadership_risk_files')
                        ->whereIn('id', $retainedCaFiles)
                        ->update(['fl_risk_id' => $riskId]);
                }

                // Upload lampiran temuan risiko (files baru)
                $this->uploadRiskFiles($request, $idx, $riskId, 'files', 'Temuan Risiko');

                // Upload lampiran tindakan perbaikan (filesCA baru)
                if ($isRepaired) {
                    $this->uploadRiskFiles($request, $idx, $riskId, 'filesCA', 'Tindakan Perbaikan');
                }
            }

            // Bersihkan file orphan yang tidak terhubung
            $deletedBlobPaths = array_merge(
                $deletedBlobPaths,
                DB::table('field_leadership_risk_files')->whereNull('fl_risk_id')->pluck('file')->all()
            );
            DB::table('field_leadership_risk_files')->whereNull('fl_risk_id')->delete();
        }

        return $deletedBlobPaths;
    }

    /**
     * Email penugasan review ke PJA saat dokumen dipublikasikan.
     * fl.pja_id merujuk ke area_managers — resolve user via trait helper.
     */
    private function notifyPjaOnPublish(?string $pjaId, Request $request, ?object $previous = null, ?string $flNumber = null): void
    {
        // ponytail: testing fitur — kirim email dinonaktifkan sementara
        return;

        $pja = $this->flPjaUser($pjaId);
        if (!$pja || empty($pja->email)) return;

        $creatorName   = auth()->user()->name ?? 'User AIMS';
        $type          = ($previous?->type !== null ? ($request->input('type') ?? $previous->type) : $request->input('type')) ?? '-';
        $date          = ($previous?->date !== null ? ($request->input('date') ?? $previous->date) : $request->input('date')) ?? '-';
        $detailCompany = ($previous?->detail_company !== null ? ($request->input('detail_company') ?? $previous->detail_company) : $request->input('detail_company')) ?? '-';
        $docNumber     = $flNumber ?? ($previous?->fl_number ?? '-');

        $subject = 'AIMS - Field Leadership - Penugasan Review Observasi Baru';
        $mailData = [
            'subject'      => $subject,
            'title'        => 'Penugasan Review Observasi Field Leadership',
            'greeting'     => "Halo {$pja->name},",
            'message_body' => 'Sebuah observasi Field Leadership baru telah dikirimkan dan membutuhkan review Anda sebagai Penanggung Jawab Area (PJA).',
            'fl_number'    => $docNumber,
            'type'         => $type,
            'date'         => $date,
            'company'      => $detailCompany,
            'creator'      => $creatorName,
            'status'       => 'On Review PJA',
            'action_url'   => url('/field-leadership/pja/request-review'),
            'action_text'  => 'Review Observasi',
        ];

        try {
            $html = view('emails.field_leadership', $mailData)->render();
            $this->sendSimpleEmail($pja->email, $subject, $html, true);
        } catch (\Throwable $mailError) {
            \Log::error('FieldLeadership Mail Error: ' . $mailError->getMessage());
        }
    }

    // ── Upload risk files to blob storage ────────────────────────────────────
    /**
     * @param  \Illuminate\Http\Request $request
     * @param  int                      $riskIdx   index in risks[] array
     * @param  string                   $riskId    UUID of the saved risk row
     * @param  string                   $fileKey   'files' | 'filesCA'
     * @param  string                   $type      'Temuan Risiko' | 'Tindakan Perbaikan'
     */
    private function uploadRiskFiles($request, int $riskIdx, string $riskId, string $fileKey, string $type, string $rootKey = 'risks'): void
    {
        // Whitelist tipe & batas ukuran (10 MB)
        $allowedExt = ['pdf', 'png', 'jpg', 'jpeg'];
        $maxBytes   = 10 * 1024 * 1024;

        $inputKey = "{$rootKey}.{$riskIdx}.{$fileKey}";
        $files    = $request->file($inputKey) ?? [];

        foreach ($files as $file) {
            $uploadedBlobPath = null;
            try {
                $originalName = $file->getClientOriginalName();
                $ext          = strtolower($file->getClientOriginalExtension());

                if (!in_array($ext, $allowedExt, true)) {
                    \Log::warning('FieldLeadership: rejected risk file (extension)', [
                        'risk_id' => $riskId, 'file' => $originalName, 'ext' => $ext,
                    ]);
                    continue;
                }

                if ($file->getSize() > $maxBytes) {
                    \Log::warning('FieldLeadership: rejected risk file (size)', [
                        'risk_id' => $riskId, 'file' => $originalName, 'size' => $file->getSize(),
                    ]);
                    continue;
                }

                $size         = $this->formatFileSize($file->getSize());
                $tmpPath      = $file->getRealPath();
                $directPath   = $rootKey === 'positives' ? 'field-leadership/positives' : 'field-leadership/risks';

                $uploadResult = uploadToBlobStorage($originalName, $tmpPath, $directPath);
                $uploadedBlobPath = $uploadResult['fileBlobPathName'] ?? null;

                DB::table('field_leadership_risk_files')->insert([
                    'id'           => (string) \Illuminate\Support\Str::uuid(),
                    'fl_risk_id'   => $riskId,
                    'file'         => $uploadedBlobPath ?? $originalName,
                    'type'         => $type,
                    'size'         => $size,
                    'blob_url'     => $uploadResult['fileBlobUrl'] ?? null,
                    'blob_response'=> $uploadResult['blobResponse'] ? json_encode($uploadResult['blobResponse']) : null,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            } catch (\Throwable $e) {
                if ($uploadedBlobPath) {
                    try {
                        deleteFromBlobStorage('aims-cntr', $uploadedBlobPath);
                    } catch (\Throwable) {
                    }
                }
                \Log::error('FieldLeadership: failed to upload risk file', [
                    'risk_id' => $riskId,
                    'file'    => $file->getClientOriginalName() ?? null,
                    'error'   => $e->getMessage(),
                ]);
            }
        }
    }

    public function syncPicaFilesToRisk(string $riskId, string $picaId): void
    {
        $pica = DB::table('pica_documents')->where('id', $picaId)->first();
        if (!$pica) return;

        // 1. Files dari pica_files
        $picaFiles = DB::table('pica_files')->where('pica_id', $picaId)->get();
        foreach ($picaFiles as $pf) {
            $blobPath = $this->extractPicaBlobPath($pf);
            if (!$blobPath) continue;

            $sizeStr = is_numeric($pf->size) ? $this->formatFileSize((int) $pf->size) : ($pf->size ?: null);

            $exists = DB::table('field_leadership_risk_files')
                ->where('fl_risk_id', $riskId)
                ->where(function ($q) use ($blobPath, $pf) {
                    $q->where('file', $blobPath)->orWhere('file', $pf->file);
                })
                ->first();

            if (!$exists) {
                DB::table('field_leadership_risk_files')->insert([
                    'id'            => (string) Str::uuid(),
                    'fl_risk_id'    => $riskId,
                    'file'          => $blobPath,
                    'type'          => 'Tindakan Perbaikan (PICA)',
                    'size'          => $sizeStr,
                    'blob_url'      => $pf->blob_url,
                    'blob_response' => $pf->blob_response,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);
            } else {
                DB::table('field_leadership_risk_files')
                    ->where('id', $exists->id)
                    ->update([
                        'file'          => $blobPath,
                        'type'          => 'Tindakan Perbaikan (PICA)',
                        'size'          => $sizeStr ?? $exists->size,
                        'updated_at'    => now(),
                    ]);
            }
        }

        // 2. Files dari pica_activity_files
        $actIds = DB::table('pica_activities')->where('pica_id', $picaId)->pluck('id');
        if ($actIds->isNotEmpty()) {
            $actFiles = DB::table('pica_activity_files')->whereIn('pica_activity_id', $actIds)->get();
            foreach ($actFiles as $paf) {
                $blobPath = $this->extractPicaBlobPath($paf);
                if (!$blobPath) continue;

                $sizeStr = is_numeric($paf->size) ? $this->formatFileSize((int) $paf->size) : ($paf->size ?: null);

                $exists = DB::table('field_leadership_risk_files')
                    ->where('fl_risk_id', $riskId)
                    ->where(function ($q) use ($blobPath, $paf) {
                        $q->where('file', $blobPath)->orWhere('file', $paf->file);
                    })
                    ->first();

                if (!$exists) {
                    DB::table('field_leadership_risk_files')->insert([
                        'id'            => (string) Str::uuid(),
                        'fl_risk_id'    => $riskId,
                        'file'          => $blobPath,
                        'type'          => 'Tindakan Perbaikan (PICA)',
                        'size'          => $sizeStr,
                        'blob_url'      => $paf->blob_url,
                        'blob_response' => $paf->blob_response,
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);
                } else {
                    DB::table('field_leadership_risk_files')
                        ->where('id', $exists->id)
                        ->update([
                            'file'          => $blobPath,
                            'type'          => 'Tindakan Perbaikan (PICA)',
                            'size'          => $sizeStr ?? $exists->size,
                            'updated_at'    => now(),
                        ]);
                }
            }
        }
    }

    private function extractPicaBlobPath(object $fileObj): ?string
    {
        if (!empty($fileObj->blob_response)) {
            $resp = json_decode($fileObj->blob_response, true);
            if (!empty($resp['fileBlobPathName'])) {
                return $resp['fileBlobPathName'];
            }
            if (!empty($resp['blobResponse'][0]['fileName'])) {
                return $resp['blobResponse'][0]['fileName'];
            }
        }

        if (!empty($fileObj->file)) {
            if (str_contains($fileObj->file, '/')) {
                return $fileObj->file;
            }
            $prefix = config('app.env') === 'production' ? 'aims/pica/' : 'test/pica/';
            return $prefix . $fileObj->file;
        }

        return null;
    }

    /**
     * Format bytes to human-readable size string.
     */
    private function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024)    return round($bytes / 1024, 2)    . ' KB';
        return $bytes . ' B';
    }

    /**
     * GET /api/field-leadership/dashboard-overview
     * Real database analytics overview for executive dashboard.
     */
    public function dashboardOverview(Request $request)
    {
        try {
            $startDate = $request->query('start_date');
            $endDate   = $request->query('end_date');
            $preset    = $request->query('preset');
            $departmentId = $request->query('department_id');
            $companyId    = $request->query('company_id');

            if ($preset === 'today' && (!$startDate || !$endDate)) {
                $startDate = now()->toDateString();
                $endDate   = now()->toDateString();
            } elseif ($preset === '1month' && (!$startDate || !$endDate)) {
                $startDate = now()->subMonth()->toDateString();
                $endDate   = now()->toDateString();
            }

            $year  = $request->query('year');
            $month = $request->query('month');

            $applyFilter = function ($q, $dateCol = null) use ($startDate, $endDate, $year, $month, $departmentId, $companyId) {
                $dateExpr = $dateCol ? DB::raw("DATE(COALESCE({$dateCol}, fl.created_at))") : DB::raw('DATE(COALESCE(fl.date, fl.created_at))');
                if ($startDate && $endDate) {
                    $q->whereBetween($dateExpr, [$startDate, $endDate]);
                } elseif ($startDate) {
                    $q->where($dateExpr, '>=', $startDate);
                } elseif ($endDate) {
                    $q->where($dateExpr, '<=', $endDate);
                }
                if ($year) {
                    $q->whereYear($dateExpr, $year);
                }
                if ($month) {
                    $q->whereMonth($dateExpr, $month);
                }
                if ($departmentId) {
                    $q->where('fl.department_id', $departmentId);
                }
                if ($companyId) {
                    $q->where('fl.company_id', $companyId);
                }
                return $q;
            };

            // Base queries
            $flQuery = DB::table('field_leaderships as fl');
            $applyFilter($flQuery, 'fl.date');

            $totalActivities = (clone $flQuery)->count();
            $ptoCount = (clone $flQuery)->where('fl.type', 'Planned Task Observation')->count();
            $tttCount = (clone $flQuery)->where('fl.type', 'Take Time Talk')->count();
            $hrCount  = (clone $flQuery)->where('fl.type', 'Hazard Report')->count();

            // Trends vs previous period
            if ($startDate && $endDate) {
                $sDate     = \Carbon\Carbon::parse($startDate);
                $eDate     = \Carbon\Carbon::parse($endDate);
                $diffDays  = $sDate->diffInDays($eDate) + 1;
                $prevEnd   = $sDate->copy()->subDay()->toDateString();
                $prevStart = $sDate->copy()->subDays($diffDays)->toDateString();

                $prevTotal = DB::table('field_leaderships')->whereBetween('date', [$prevStart, $prevEnd])->count();
                $prevPto   = DB::table('field_leaderships')->whereBetween('date', [$prevStart, $prevEnd])->where('type', 'Planned Task Observation')->count();
                $prevTtt   = DB::table('field_leaderships')->whereBetween('date', [$prevStart, $prevEnd])->where('type', 'Take Time Talk')->count();
                $prevHr    = DB::table('field_leaderships')->whereBetween('date', [$prevStart, $prevEnd])->where('type', 'Hazard Report')->count();
            } else {
                $refYear   = (int) ($year ?: date('Y'));
                $prevYear  = $refYear - 1;
                $prevTotal = DB::table('field_leaderships')
                    ->whereYear('date', $prevYear)
                    ->when($month, fn($q) => $q->whereMonth('date', $month))
                    ->count();
                $prevPto = DB::table('field_leaderships')
                    ->whereYear('date', $prevYear)
                    ->when($month, fn($q) => $q->whereMonth('date', $month))
                    ->where('type', 'Planned Task Observation')
                    ->count();
                $prevTtt = DB::table('field_leaderships')
                    ->whereYear('date', $prevYear)
                    ->when($month, fn($q) => $q->whereMonth('date', $month))
                    ->where('type', 'Take Time Talk')
                    ->count();
                $prevHr = DB::table('field_leaderships')
                    ->whereYear('date', $prevYear)
                    ->when($month, fn($q) => $q->whereMonth('date', $month))
                    ->where('type', 'Hazard Report')
                    ->count();
            }

            $totalTrend = $prevTotal > 0 ? round((($totalActivities - $prevTotal) / $prevTotal) * 100, 1) : 0;
            $ptoTrend   = $prevPto > 0 ? round((($ptoCount - $prevPto) / $prevPto) * 100, 1) : 0;
            $tttTrend   = $prevTtt > 0 ? round((($tttCount - $prevTtt) / $prevTtt) * 100, 1) : 0;
            $hrTrend    = $prevHr > 0 ? round((($hrCount - $prevHr) / $prevHr) * 100, 1) : 0;

            // Risks query (mengecualikan 'Not Applicable', 'N/A', dan kosong — selaras dengan Main Dashboard)
            $riskQuery = DB::table('field_leadership_risks as r')
                ->join('field_leaderships as fl', 'r.fl_id', '=', 'fl.id')
                ->leftJoin('field_leadership_kta_and_ttas as k', 'r.type_id', '=', 'k.id')
                ->whereNotIn(DB::raw("COALESCE(k.name, '')"), ['Not Applicable', 'N/A', '']);
            $applyFilter($riskQuery, 'fl.date');

            $ktaCount = (clone $riskQuery)->where(fn($q) => $q->where('k.type', 'KTA')->orWhere('k.type', 'Kondisi Tidak Aman'))->count();
            $ttaCount = (clone $riskQuery)->where(fn($q) => $q->where('k.type', 'TTA')->orWhere('k.type', 'Tindakan Tidak Aman'))->count();
            $totalFindings = $ktaCount + $ttaCount;

            $closedFindings = (clone $riskQuery)->where('r.status', 'Closed')->count();
            $overdueFindings = (clone $riskQuery)->where(function ($q) {
                $q->where('r.status', 'Overdue')
                  ->orWhere(fn($sq) => $sq->where('r.status', 'Open')->where('r.due_date', '<', now()->toDateString()));
            })->count();
            $openFindings = max(0, (clone $riskQuery)->where('r.status', 'Open')->count() - $overdueFindings);

            $ktaPct = $totalFindings > 0 ? round(($ktaCount / $totalFindings) * 100, 1) : 0;
            $ttaPct = $totalFindings > 0 ? round(($ttaCount / $totalFindings) * 100, 1) : 0;

            // Monthly Trend (Jan - Des)
            $trendYear = !empty($startDate) ? (int) \Carbon\Carbon::parse($startDate)->year : (int) ($year ?: date('Y'));
            $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mai', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Des'];
            $monthlyActivities = [];
            $monthlyKta = [];
            $monthlyTta = [];

            for ($m = 1; $m <= 12; $m++) {
                $mActivities = DB::table('field_leaderships')
                    ->whereYear(DB::raw('COALESCE(date, created_at)'), $trendYear)
                    ->whereMonth(DB::raw('COALESCE(date, created_at)'), $m)
                    ->when($departmentId, fn($q) => $q->where('department_id', $departmentId))
                    ->when($companyId, fn($q) => $q->where('company_id', $companyId))
                    ->count();

                $mKta = DB::table('field_leadership_risks as r')
                    ->join('field_leaderships as fl', 'r.fl_id', '=', 'fl.id')
                    ->leftJoin('field_leadership_kta_and_ttas as k', 'r.type_id', '=', 'k.id')
                    ->whereYear(DB::raw('COALESCE(fl.date, fl.created_at)'), $trendYear)
                    ->whereMonth(DB::raw('COALESCE(fl.date, fl.created_at)'), $m)
                    ->when($departmentId, fn($q) => $q->where('fl.department_id', $departmentId))
                    ->when($companyId, fn($q) => $q->where('fl.company_id', $companyId))
                    ->where(fn($q) => $q->where('k.type', 'KTA')->orWhere('k.type', 'Kondisi Tidak Aman'))
                    ->whereNotIn(DB::raw("COALESCE(k.name, '')"), ['Not Applicable', 'N/A', ''])
                    ->count();

                $mTta = DB::table('field_leadership_risks as r')
                    ->join('field_leaderships as fl', 'r.fl_id', '=', 'fl.id')
                    ->leftJoin('field_leadership_kta_and_ttas as k', 'r.type_id', '=', 'k.id')
                    ->whereYear(DB::raw('COALESCE(fl.date, fl.created_at)'), $trendYear)
                    ->whereMonth(DB::raw('COALESCE(fl.date, fl.created_at)'), $m)
                    ->when($departmentId, fn($q) => $q->where('fl.department_id', $departmentId))
                    ->when($companyId, fn($q) => $q->where('fl.company_id', $companyId))
                    ->where(fn($q) => $q->where('k.type', 'TTA')->orWhere('k.type', 'Tindakan Tidak Aman'))
                    ->whereNotIn(DB::raw("COALESCE(k.name, '')"), ['Not Applicable', 'N/A', ''])
                    ->count();

                $monthlyActivities[] = $mActivities;
                $monthlyKta[] = $mKta;
                $monthlyTta[] = $mTta;
            }

            // Top 10 Personnel: Unik per observer/karyawan dari data master employees
            $topPersonnelQuery = DB::table('field_leaderships as fl')
                ->leftJoin('employees as e', function ($join) {
                    $join->on('fl.created_by', '=', 'e.id')
                         ->orOn('fl.created_by', '=', 'e.user_id');
                })
                ->leftJoin('users as u', 'fl.created_by', '=', 'u.id')
                ->leftJoin('departments as d', function ($join) {
                    $join->on('e.department_id', '=', 'd.id')
                         ->orOn('u.department_id', '=', 'd.id');
                })
                ->leftJoin('companies as c', 'e.company_id', '=', 'c.id');
            $applyFilter($topPersonnelQuery, 'fl.date');

            $topPersonnelRaw = $topPersonnelQuery
                ->select(
                    DB::raw("COALESCE(e.name, u.name, 'Unknown') as name"),
                    DB::raw("COALESCE(d.name, 'Lainnya') as department"),
                    DB::raw("COALESCE(c.company_name, 'Lainnya') as company"),
                    DB::raw("COUNT(*) as total"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Planned Task Observation' THEN 1 ELSE 0 END) as pto"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Take Time Talk' THEN 1 ELSE 0 END) as ttt"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Hazard Report' THEN 1 ELSE 0 END) as hr")
                )
                ->whereNotNull('fl.created_by')
                ->groupBy(
                    DB::raw("COALESCE(e.id, u.id, fl.created_by)"),
                    DB::raw("COALESCE(e.name, u.name, 'Unknown')"),
                    DB::raw("COALESCE(d.name, 'Lainnya')"),
                    DB::raw("COALESCE(c.company_name, 'Lainnya')")
                )
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $topPersonnel = $topPersonnelRaw->values()->map(function ($row, $idx) {
                return [
                    'no'         => $idx + 1,
                    'name'       => $row->name,
                    'department' => $row->department,
                    'company'    => $row->company,
                    'total'      => (int) $row->total,
                    'pto'        => (int) $row->pto,
                    'ttt'        => (int) $row->ttt,
                    'hr'         => (int) $row->hr,
                ];
            });

            // Top 10 Locations
            $topLocationsQuery = DB::table('field_leadership_risks as r')
                ->join('field_leaderships as fl', 'r.fl_id', '=', 'fl.id')
                ->leftJoin('area_locations as al', 'fl.area_location_id', '=', 'al.id')
                ->leftJoin('field_leadership_kta_and_ttas as k', 'r.type_id', '=', 'k.id')
                ->whereNotIn(DB::raw("COALESCE(k.name, '')"), ['Not Applicable', 'N/A', '']);
            $applyFilter($topLocationsQuery, 'fl.date');

            $topLocationsRaw = $topLocationsQuery
                ->select(
                    DB::raw("COALESCE(al.name, fl.detail_location, 'Area Lain') as name"),
                    DB::raw("SUM(CASE WHEN k.type IN ('KTA', 'Kondisi Tidak Aman') THEN 1 ELSE 0 END) as kta"),
                    DB::raw("SUM(CASE WHEN k.type IN ('TTA', 'Tindakan Tidak Aman') THEN 1 ELSE 0 END) as tta"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Planned Task Observation' THEN 1 ELSE 0 END) as pto"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Take Time Talk' THEN 1 ELSE 0 END) as ttt"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Hazard Report' THEN 1 ELSE 0 END) as hr"),
                    DB::raw("COUNT(*) as total")
                )
                ->groupBy(DB::raw("COALESCE(al.name, fl.detail_location, 'Area Lain')"))
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $topLocations = $topLocationsRaw->values()->map(function ($row) {
                return [
                    'name'  => $row->name,
                    'kta'   => (int) $row->kta,
                    'tta'   => (int) $row->tta,
                    'pto'   => (int) $row->pto,
                    'ttt'   => (int) $row->ttt,
                    'hr'    => (int) $row->hr,
                    'total' => (int) $row->total,
                ];
            });

            // Top 10 Departments (Observasi: PTO, TTT, HR)
            $topDepartmentsQuery = DB::table('field_leaderships as fl')
                ->leftJoin('departments as d', 'fl.department_id', '=', 'd.id');
            $applyFilter($topDepartmentsQuery, 'fl.date');

            $topDepartmentsRaw = $topDepartmentsQuery
                ->select(
                    DB::raw("COALESCE(d.name, 'Lainnya') as name"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Planned Task Observation' THEN 1 ELSE 0 END) as pto"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Take Time Talk' THEN 1 ELSE 0 END) as ttt"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Hazard Report' THEN 1 ELSE 0 END) as hr"),
                    DB::raw("COUNT(*) as total")
                )
                ->groupBy(DB::raw("COALESCE(d.name, 'Lainnya')"))
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $topDepartments = $topDepartmentsRaw->values()->map(function ($row) {
                return [
                    'name'  => $row->name,
                    'pto'   => (int) $row->pto,
                    'ttt'   => (int) $row->ttt,
                    'hr'    => (int) $row->hr,
                    'total' => (int) $row->total,
                ];
            });

            // Top 10 Companies (Aktivitas Observasi: PTO, TTT, HR)
            $topCompaniesQuery = DB::table('field_leaderships as fl')
                ->leftJoin('companies as c', 'fl.company_id', '=', 'c.id');
            $applyFilter($topCompaniesQuery, 'fl.date');

            $topCompaniesRaw = $topCompaniesQuery
                ->select(
                    DB::raw("COALESCE(c.company_name, fl.detail_company, 'Lainnya') as name"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Planned Task Observation' THEN 1 ELSE 0 END) as pto"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Take Time Talk' THEN 1 ELSE 0 END) as ttt"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Hazard Report' THEN 1 ELSE 0 END) as hr"),
                    DB::raw("COUNT(*) as total")
                )
                ->groupBy(DB::raw("COALESCE(c.company_name, fl.detail_company, 'Lainnya')"))
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $topCompanies = $topCompaniesRaw->values()->map(function ($row) {
                return [
                    'name'  => $row->name,
                    'pto'   => (int) $row->pto,
                    'ttt'   => (int) $row->ttt,
                    'hr'    => (int) $row->hr,
                    'total' => (int) $row->total,
                ];
            });

            // Risk Categories
            $riskCategoriesQuery = DB::table('field_leadership_risks as r')
                ->join('field_leaderships as fl', 'r.fl_id', '=', 'fl.id')
                ->leftJoin('field_leadership_categories as cat', 'r.category_id', '=', 'cat.id');
            $applyFilter($riskCategoriesQuery, 'fl.date');

            $riskCategoriesRaw = $riskCategoriesQuery
                ->select(
                    DB::raw("COALESCE(cat.name, 'Kategori Lain') as name"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Take Time Talk' THEN 1 ELSE 0 END) as ttt"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Hazard Report' THEN 1 ELSE 0 END) as hr"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Planned Task Observation' THEN 1 ELSE 0 END) as pto"),
                    DB::raw("COUNT(*) as total")
                )
                ->groupBy('name')
                ->orderByDesc('total')
                ->limit(5)
                ->get();

            // Tingkat Risiko (Rendah, Menengah, Tinggi, Kritis) - Exclude N/A
            $riskLevelsQuery = DB::table('field_leadership_risks as r')
                ->join('field_leaderships as fl', 'r.fl_id', '=', 'fl.id')
                ->join('field_leadership_potency_and_consequnces as p', 'r.potency_id', '=', 'p.id')
                ->where('p.code', '!=', 'N/A')
                ->whereNotIn('p.name', ['Not Applicable', 'N/A']);
            $applyFilter($riskLevelsQuery, 'fl.date');

            $riskLevelsCounts = $riskLevelsQuery
                ->select(
                    'p.code',
                    'p.name',
                    DB::raw("SUM(CASE WHEN fl.type = 'Planned Task Observation' THEN 1 ELSE 0 END) as pto"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Take Time Talk' THEN 1 ELSE 0 END) as ttt"),
                    DB::raw("SUM(CASE WHEN fl.type = 'Hazard Report' THEN 1 ELSE 0 END) as hr"),
                    DB::raw('COUNT(*) as total')
                )
                ->groupBy('p.code', 'p.name')
                ->get()
                ->keyBy('code');

            $standardRiskLevels = [
                ['code' => 'L', 'name' => 'Risiko Rendah',   'color' => '#10b981'],
                ['code' => 'M', 'name' => 'Risiko Menengah', 'color' => '#f59e0b'],
                ['code' => 'H', 'name' => 'Risiko Tinggi',   'color' => '#f97316'],
                ['code' => 'C', 'name' => 'Risiko Kritis',   'color' => '#ef4444'],
            ];

            $riskLevels = collect($standardRiskLevels)->map(function ($lvl) use ($riskLevelsCounts) {
                $found = $riskLevelsCounts->get($lvl['code']);
                return [
                    'code'  => $lvl['code'],
                    'name'  => $lvl['name'],
                    'total' => $found ? (int) $found->total : 0,
                    'pto'   => $found ? (int) $found->pto : 0,
                    'ttt'   => $found ? (int) $found->ttt : 0,
                    'hr'    => $found ? (int) $found->hr : 0,
                    'color' => $lvl['color'],
                ];
            });

            // Top 10 Jenis KTA & TTA
            $topKtaQuery = DB::table('field_leadership_risks as r')
                ->join('field_leaderships as fl', 'r.fl_id', '=', 'fl.id')
                ->leftJoin('field_leadership_kta_and_ttas as k', 'r.type_id', '=', 'k.id')
                ->where(fn($q) => $q->where('k.type', 'KTA')->orWhere('k.type', 'Kondisi Tidak Aman'))
                ->whereNotIn(DB::raw("COALESCE(k.name, '')"), ['Not Applicable', 'N/A', '']);
            $applyFilter($topKtaQuery, 'fl.date');

            $topKtaRaw = $topKtaQuery
                ->select(
                    DB::raw("COALESCE(k.code, '') as code"),
                    DB::raw("COALESCE(k.name, 'Lainnya') as name"),
                    DB::raw("COUNT(*) as total")
                )
                ->groupBy(DB::raw("COALESCE(k.code, '')"), DB::raw("COALESCE(k.name, 'Lainnya')"))
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $topTtaQuery = DB::table('field_leadership_risks as r')
                ->join('field_leaderships as fl', 'r.fl_id', '=', 'fl.id')
                ->leftJoin('field_leadership_kta_and_ttas as k', 'r.type_id', '=', 'k.id')
                ->where(fn($q) => $q->where('k.type', 'TTA')->orWhere('k.type', 'Tindakan Tidak Aman'))
                ->whereNotIn(DB::raw("COALESCE(k.name, '')"), ['Not Applicable', 'N/A', '']);
            $applyFilter($topTtaQuery, 'fl.date');

            $topTtaRaw = $topTtaQuery
                ->select(
                    DB::raw("COALESCE(k.code, '') as code"),
                    DB::raw("COALESCE(k.name, 'Lainnya') as name"),
                    DB::raw("COUNT(*) as total")
                )
                ->groupBy(DB::raw("COALESCE(k.code, '')"), DB::raw("COALESCE(k.name, 'Lainnya')"))
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $activityDistTotal = $ptoCount + $tttCount + $hrCount;
            $findingsTotal = $closedFindings + $openFindings + $overdueFindings;

            return ResponseFormatter::success([
                'kpi' => [
                    'total_activities' => $totalActivities,
                    'total_trend'      => $totalTrend,
                    'pto'              => $ptoCount,
                    'pto_trend'        => $ptoTrend,
                    'ttt'              => $tttCount,
                    'ttt_trend'        => $tttTrend,
                    'hr'               => $hrCount,
                    'hr_trend'         => $hrTrend,
                    'kta'              => $ktaCount,
                    'kta_pct'          => $ktaPct,
                    'tta'              => $ttaCount,
                    'tta_pct'          => $ttaPct,
                ],
                'activity_distribution' => [
                    'total' => $activityDistTotal ?: $totalActivities,
                    'items' => [
                        ['label' => 'PTO', 'count' => $ptoCount, 'pct' => $activityDistTotal > 0 ? round(($ptoCount / $activityDistTotal) * 100, 1) : 0, 'color' => '#2563eb'],
                        ['label' => 'TTT', 'count' => $tttCount, 'pct' => $activityDistTotal > 0 ? round(($tttCount / $activityDistTotal) * 100, 1) : 0, 'color' => '#f59e0b'],
                        ['label' => 'HR',  'count' => $hrCount,  'pct' => $activityDistTotal > 0 ? round(($hrCount / $activityDistTotal) * 100, 1) : 0, 'color' => '#8b5cf6'],
                    ],
                ],
                'monthly_trend' => [
                    'labels'     => $monthNames,
                    'activities' => $monthlyActivities,
                    'kta'        => $monthlyKta,
                    'tta'        => $monthlyTta,
                ],
                'findings_status' => [
                    'total' => $findingsTotal ?: $totalFindings,
                    'items' => [
                        ['label' => 'Closed',  'count' => $closedFindings,  'pct' => $findingsTotal > 0 ? round(($closedFindings / $findingsTotal) * 100, 1) : 0, 'color' => '#10b981'],
                        ['label' => 'Open',    'count' => $openFindings,    'pct' => $findingsTotal > 0 ? round(($openFindings / $findingsTotal) * 100, 1) : 0, 'color' => '#2563eb'],
                        ['label' => 'Overdue', 'count' => $overdueFindings, 'pct' => $findingsTotal > 0 ? round(($overdueFindings / $findingsTotal) * 100, 1) : 0, 'color' => '#ef4444'],
                    ],
                ],
                'top_personnel'   => $topPersonnel,
                'top_locations'   => $topLocations,
                'top_departments' => $topDepartments,
                'top_companies'   => $topCompanies,
                'risk_categories' => $riskCategoriesRaw->map(fn($r) => ['name' => $r->name, 'ttt' => (int) $r->ttt, 'hr' => (int) $r->hr, 'pto' => (int) $r->pto]),
                'risk_levels'     => $riskLevels,
                'top_kta'         => $topKtaRaw->map(fn($r) => ['code' => $r->code, 'name' => $r->name, 'total' => (int) $r->total]),
                'top_tta'         => $topTtaRaw->map(fn($r) => ['code' => $r->code, 'name' => $r->name, 'total' => (int) $r->total]),
                'departments'     => DB::table('departments')->whereNull('deleted_at')->orderBy('name')->select('id', 'name')->get(),
                'companies'       => DB::table('companies')->whereNull('deleted_at')->orderBy('company_name')->select('id', 'company_name')->get(),
            ], 'Dashboard overview data retrieved');
        } catch (\Throwable $e) {
            \Log::error('FieldLeadership dashboardOverview error: ' . $e->getMessage());
            return ResponseFormatter::error('Gagal memuat analitik dashboard: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get recent notifications (Approved/Closed, Submitted/In-Review, and Returned/Rejected observations).
     * Format payload sesuai standar modul DocumentSystem untuk dropdown bell.
     */
    public function notifications(Request $request)
    {
        $isoDate = fn ($value) => $value ? Carbon::parse($value)->toIso8601ZuluString() : null;

        $baseQuery = DB::table('field_leaderships as fl');
        $this->flApplyObservationScope($baseQuery);

        $flDocs = (clone $baseQuery)
            ->where(function ($q) {
                $q->whereIn('fl.status', [
                    FieldLeadershipStatus::OPEN,
                    FieldLeadershipStatus::ON_REVIEW_PJA,
                    FieldLeadershipStatus::PENDING_CRS,
                    FieldLeadershipStatus::ON_REVIEW_CRS,
                    FieldLeadershipStatus::PENDING_VERIFIKASI,
                    FieldLeadershipStatus::NOT_FOLLOWED_UP,
                    FieldLeadershipStatus::CLOSED,
                    FieldLeadershipStatus::ON_REVIEW_PICA,
                    FieldLeadershipStatus::ON_REVIEW_APPROVAL,
                ])
                ->orWhereNotNull('fl.return_origin');
            })
            ->select('fl.id', 'fl.fl_number', 'fl.job', 'fl.type', 'fl.status', 'fl.return_origin', 'fl.return_target', 'fl.created_at', 'fl.updated_at')
            ->orderBy('fl.updated_at', 'desc')
            ->limit(15)
            ->get()
            ->map(function ($d) use ($isoDate) {
                $statusStr   = (string) $d->status;
                $hasReturn   = !empty($d->return_origin);
                $isApproved  = $statusStr === FieldLeadershipStatus::CLOSED;
                $isRejected  = $hasReturn || $statusStr === FieldLeadershipStatus::NOT_FOLLOWED_UP;

                $type = $isApproved ? 'approved' : ($isRejected ? 'rejected' : 'submission');

                if ($isApproved) {
                    $statusLabel = 'Closed';
                    $message     = 'Dokumen telah disetujui & ditutup (Closed)';
                } elseif ($isRejected) {
                    $statusLabel = $hasReturn ? 'Returned (' . $d->return_origin . ')' : 'Not Followed Up';
                    $message     = $hasReturn
                        ? 'Dokumen dikembalikan oleh ' . $d->return_origin
                        : 'Dokumen tidak ditindaklanjuti';
                } else {
                    $statusLabel = $statusStr;
                    $message     = 'Observasi menunggu review / tindak lanjut';
                }

                $moduleCode = match ($d->type) {
                    'Planned Task Observation' => 'PTO',
                    'Take Time Talk'           => 'TTT',
                    'Hazard Report'            => 'HR',
                    default                    => 'FLS',
                };

                return [
                    'id'              => 'fl-' . $d->id,
                    'source_id'       => $d->id,
                    'module'          => $moduleCode,
                    'type'            => $type,
                    'title'           => $d->job ?: ($d->fl_number ?: 'Observasi ' . $moduleCode),
                    'document_number' => $d->fl_number,
                    'message'         => $message,
                    'status'          => $statusStr,
                    'status_label'    => $statusLabel,
                    'url'             => "/field-leadership/{$d->id}",
                    'date'            => $isoDate($d->updated_at ?: $d->created_at),
                ];
            });

        $totalSubmission = (clone $baseQuery)
            ->whereNull('fl.return_origin')
            ->whereIn('fl.status', [
                FieldLeadershipStatus::OPEN,
                FieldLeadershipStatus::ON_REVIEW_PJA,
                FieldLeadershipStatus::PENDING_CRS,
                FieldLeadershipStatus::ON_REVIEW_CRS,
                FieldLeadershipStatus::PENDING_VERIFIKASI,
                FieldLeadershipStatus::ON_REVIEW_PICA,
                FieldLeadershipStatus::ON_REVIEW_APPROVAL,
            ])
            ->count();

        $totalApproved = (clone $baseQuery)
            ->where('fl.status', FieldLeadershipStatus::CLOSED)
            ->count();

        $totalRejected = (clone $baseQuery)
            ->where(function ($q) {
                $q->whereNotNull('fl.return_origin')
                  ->orWhere('fl.status', FieldLeadershipStatus::NOT_FOLLOWED_UP);
            })
            ->count();

        return response()->json([
            'result' => $flDocs,
            'meta'   => [
                'total'                    => $flDocs->count(),
                'pending_submission_count' => $totalSubmission,
                'submission_count'         => $totalSubmission,
                'rejected_count'           => $totalRejected,
                'approved_count'           => $totalApproved,
            ]
        ]);
    }

    /**
     * Export daftar observasi Field Leadership ke Excel (.xlsx).
     */
    public function export(Request $request)
    {
        $search     = $request->query('search', '');
        $type       = $request->query('type', '');
        $status     = $request->query('status', '');
        $companyId  = $request->query('company_id', '');
        $dateFrom   = $request->query('date_from', '');
        $dateTo     = $request->query('date_to', '');

        $ccowSub = DB::table('companies')->select('id', DB::raw('MAX(company_name) as company_name'))->groupBy('id');
        $cSub    = DB::table('companies')->select('id', DB::raw('MAX(company_name) as company_name'))->groupBy('id');
        $dSub    = DB::table('departments')->select('id', DB::raw('MAX(name) as name'))->groupBy('id');
        $secSub  = DB::table('sections')->select('id', DB::raw('MAX(name) as name'))->groupBy('id');
        $locSub  = DB::table('area_locations')->select('id', DB::raw('MAX(name) as name'))->groupBy('id');
        $eSub    = DB::table('employees')->select('id', DB::raw('MAX(name) as name'))->groupBy('id');
        $pjaSub  = DB::table('area_managers as am')
            ->leftJoin('users as u', 'am.user_id', '=', 'u.id')
            ->select('am.id', DB::raw('MAX(u.name) as name'))
            ->groupBy('am.id');

        $query = DB::table('field_leaderships as fl')
            ->leftJoinSub($ccowSub, 'ccow', 'fl.ccow_id',          '=', 'ccow.id')
            ->leftJoinSub($cSub,    'c',    'fl.company_id',       '=', 'c.id')
            ->leftJoinSub($dSub,    'd',    'fl.department_id',   '=', 'd.id')
            ->leftJoinSub($secSub,  'sec',  'fl.section_id',      '=', 'sec.id')
            ->leftJoinSub($locSub,  'loc',  'fl.area_location_id','=', 'loc.id')
            ->leftJoinSub($eSub,    'e',    'fl.created_by',       '=', 'e.id')
            ->leftJoinSub($pjaSub,  'pja',  'fl.pja_id',           '=', 'pja.id')
            ->leftJoinSub($pjaSub,  'pja_new', 'fl.pja_id_new',    '=', 'pja_new.id')
            ->select([
                'fl.id', 'fl.fl_number', 'fl.date', 'fl.type', 'fl.status', 'fl.job',
                'fl.detail_company', 'fl.detail_location', 'fl.visit_time',
                'fl.personil_on_review', 'fl.personil_on_review_name',
                'fl.is_area_suitable', 'fl.created_at', 'fl.updated_at', 'fl.created_by',
                'c.id as company_id',
                DB::raw('COALESCE(ccow.company_name, \'—\') as ccow_name'),
                DB::raw('COALESCE(c.company_name, fl.detail_company) as company_name'),
                DB::raw('COALESCE(d.name, \'—\') as department_name'),
                DB::raw('COALESCE(sec.name, \'—\') as section_name'),
                DB::raw('COALESCE(loc.name, \'—\') as area_location_name'),
                DB::raw('COALESCE(e.name, \'—\') as created_by_name'),
                DB::raw('COALESCE(pja.name, \'—\') as pja_name'),
                DB::raw('COALESCE(pja_new.name, \'—\') as pja_new_name'),
                DB::raw('(SELECT count(*) FROM field_leadership_members WHERE fl_id = fl.id) as members_count'),
                DB::raw('(SELECT count(*) FROM field_leadership_positives WHERE fl_id = fl.id) as positives_count'),
                DB::raw('(SELECT count(*) FROM field_leadership_risks WHERE fl_id = fl.id) as risks_count'),
                DB::raw('(SELECT risk_condition FROM field_leadership_risks WHERE fl_id = fl.id LIMIT 1) as risk_condition'),
                DB::raw('(SELECT repair_action FROM field_leadership_risks WHERE fl_id = fl.id LIMIT 1) as repair_action'),
            ]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('fl.fl_number', 'like', "%{$search}%")
                  ->orWhere('fl.job', 'like', "%{$search}%")
                  ->orWhere('fl.detail_company', 'like', "%{$search}%")
                  ->orWhere('fl.detail_location', 'like', "%{$search}%")
                  ->orWhere('e.name', 'like', "%{$search}%");
            });
        }

        $colFlNumber      = $request->query('col_fl_number', '');
        $colDate          = $request->query('col_date', '');
        $colCompany       = $request->query('col_company', '');
        $colCcow          = $request->query('col_ccow', '');
        $colDetailCompany = $request->query('col_detail_company', '');
        $colDepartment    = $request->query('col_department', '');
        $colSection       = $request->query('col_section', '');
        $colLocation      = $request->query('col_location', '');
        $colDetailLocation= $request->query('col_detail_location', '');
        $colRepairAction  = $request->query('col_repair_action', '');

        if ($type)      $query->where('fl.type', $type);
        if ($status === 'Overdue') {
            $query->where(function ($q) {
                $q->where('fl.status', 'Overdue')
                  ->orWhereExists(function ($sub) {
                      $sub->select(DB::raw(1))
                          ->from('field_leadership_risks')
                          ->whereColumn('fl_id', 'fl.id')
                          ->where('status', '!=', 'Closed')
                          ->whereNotNull('due_date')
                          ->where('due_date', '<', now()->toDateString());
                  });
            });
        } elseif ($status) {
            $query->where('fl.status', $status);
        }
        if ($companyId) $query->where('fl.company_id', $companyId);
        if ($dateFrom)  $query->where('fl.date', '>=', $dateFrom);
        if ($dateTo)    $query->where('fl.date', '<=', $dateTo);

        if ($colFlNumber)       $query->where('fl.fl_number', 'like', "%{$colFlNumber}%");
        if ($colDate)           $query->whereDate('fl.date', $colDate);
        if ($colCompany) {
            $query->where(function ($q) use ($colCompany) {
                if (is_numeric($colCompany)) {
                    $q->where('fl.company_id', $colCompany);
                } else {
                    $q->where('c.company_name', 'like', "%{$colCompany}%")
                      ->orWhere('fl.detail_company', 'like', "%{$colCompany}%");
                }
            });
        }
        if ($colCcow)           $query->where('ccow.company_name', 'like', "%{$colCcow}%");
        if ($colDetailCompany)  $query->where('fl.detail_company', 'like', "%{$colDetailCompany}%");
        if ($colDepartment) {
            if (is_numeric($colDepartment) || preg_match('/^[0-9a-fA-F-]{36}$/', $colDepartment)) {
                $query->where('fl.department_id', $colDepartment);
            } else {
                $query->where('d.name', 'like', "%{$colDepartment}%");
            }
        }
        if ($colSection) {
            if (is_numeric($colSection) || preg_match('/^[0-9a-fA-F-]{36}$/', $colSection)) {
                $query->where('fl.section_id', $colSection);
            } else {
                $query->where('sec.name', 'like', "%{$colSection}%");
            }
        }
        if ($colLocation)       $query->where('loc.name', 'like', "%{$colLocation}%");
        if ($colDetailLocation) $query->where('fl.detail_location', 'like', "%{$colDetailLocation}%");
        if ($colRepairAction) {
            $query->whereExists(function ($sub) use ($colRepairAction) {
                $sub->select(DB::raw(1))
                    ->from('field_leadership_risks')
                    ->whereColumn('fl_id', 'fl.id')
                    ->where('repair_action', 'like', "%{$colRepairAction}%");
            });
        }

        $this->flApplyObservationScope($query);

        $observations = $query->orderBy('fl.date', 'desc')
            ->orderBy('fl.created_at', 'desc')
            ->get();

        $fileName = 'Field_Leadership_' . date('Y-m-d_His') . '.xlsx';
        return Excel::download(new FieldLeadershipObservationExport($observations), $fileName);
    }

    /**
     * Download template Excel untuk impor Field Leadership.
     */
    public function downloadTemplate(Request $request)
    {
        $fileName = 'Template_Import_Field_Leadership.xlsx';
        return Excel::download(new FieldLeadershipTemplateExport(), $fileName);
    }

    /**
     * Import observasi Field Leadership dari berkas Excel.
     */
    public function import(Request $request, FieldLeadershipImportService $importService)
    {
        $request->validate([
            'file' => 'required|file|max:10240|mimes:xlsx,xls,csv',
        ], [
            'file.required' => 'Berkas Excel wajib dipilih.',
            'file.file'     => 'Berkas yang diunggah tidak valid.',
            'file.max'      => 'Ukuran berkas tidak boleh melebihi 10 MB.',
            'file.mimes'    => 'Format berkas harus berupa Excel (.xlsx atau .xls).',
        ]);

        $result = $importService->import($request->file('file'), $request->user());

        if (!$result['success']) {
            return ResponseFormatter::error($result['message'] ?? 'Gagal mengimpor berkas Excel.', 422, $result);
        }

        return ResponseFormatter::success($result, $result['message']);
    }
}
