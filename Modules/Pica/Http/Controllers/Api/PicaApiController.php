<?php

namespace Modules\Pica\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Pica\Entities\PicaActivity;
use Modules\Pica\Entities\PicaActivityFile;
use Modules\Pica\Entities\PicaDocument;
use Modules\Pica\Entities\PicaFile;
use App\Helpers\ResponseFormatter;
use Modules\Pica\App\Exports\PicaActiveDocumentExport;
use Modules\Pica\App\Exports\PicaTemplateExport;
use Modules\Pica\App\Services\PicaImportService;
use Maatwebsite\Excel\Facades\Excel;

class PicaApiController extends PicaBaseApiController
{
    use \App\Traits\SendsEmail;
    // =========================================================================
    // LIST
    // =========================================================================
    public function index(Request $request)
    {
        $query = PicaDocument::with(['company', 'ccow', 'department', 'section', 'areaLocation', 'pja.user', 'pjo', 'createdBy', 'auditors.user'])
            ->when($request->search, function ($q) use ($request) {
                $search = $request->search;
                $q->where(function ($q) use ($search) {
                    $q->where('identity_id', 'like', '%' . $search . '%')
                      ->orWhere('auditor', 'like', '%' . $search . '%')
                      ->orWhere('non_compliance', 'like', '%' . $search . '%')
                      ->orWhere('non_compliance_root_cause', 'like', '%' . $search . '%')
                      ->orWhere('corrective_action', 'like', '%' . $search . '%')
                      ->orWhere('remarks', 'like', '%' . $search . '%')
                      ->orWhere('location_detail', 'like', '%' . $search . '%')
                      ->orWhere('company_detail', 'like', '%' . $search . '%')
                      ->orWhereHas('auditors', fn($sq) => $sq->where('name', 'like', '%' . $search . '%'))
                      ->orWhereHas('company', fn($sq) => $sq->where('company_name', 'like', '%' . $search . '%'))
                      ->orWhereHas('ccow', fn($sq) => $sq->where('company_name', 'like', '%' . $search . '%'))
                      ->orWhereHas('department', fn($sq) => $sq->where('name', 'like', '%' . $search . '%'))
                      ->orWhereHas('section', fn($sq) => $sq->where('name', 'like', '%' . $search . '%'));
                });
            })
            ->when($request->status, function ($q) use ($request) {
                // Frontend kirim multi-status comma-separated
                // ("Open,On Review PJA,On Review CRS,Overdue,Closed") -> whereIn
                $statuses = array_values(array_filter(array_map('trim', explode(',', (string) $request->status))));
                if (count($statuses) > 1) {
                    $q->whereIn('status', $statuses);
                } elseif (count($statuses) === 1) {
                    $q->where('status', $statuses[0]);
                }
            })
            ->when($request->source, fn($q) => $q->where('source', $request->source))
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->when($request->published, fn($q) => $q->where('published', $request->published))
            ->when($request->requested, fn($q) => $q->where('requested', $request->requested))
            ->when($request->year, fn($q) => $q->whereYear('date', $request->year))
            ->when($request->month, fn($q) => $q->whereMonth('date', $request->month))
            ->when($request->day, fn($q) => $q->whereDay('date', $request->day))
            ->when($request->date_from && $request->date_to,
                fn($q) => $q->whereBetween('date', [$request->date_from, $request->date_to]))
            ->when($request->target_from && $request->target_to,
                fn($q) => $q->whereBetween('target_settlement_date', [$request->target_from, $request->target_to]))
            ->when($request->settlement_from && $request->settlement_to,
                fn($q) => $q->whereBetween('settlement_date', [$request->settlement_from, $request->settlement_to]))
            ->filterByLocationAndDepartments(
                $request->input('location_id'),
                $request->input('department_ids') ?: $request->input('department_id')
            );

        $user = auth()->user();
        $userRoles = $user ? $this->getUserRoles($user) : [];
        $isSuperAdmin = $user ? $this->isUserSuperAdmin($user, $userRoles) : false;
        $isModuleAdmin = $user ? $this->isUserModuleAdmin($user, $userRoles) : false;
        $userAmIds = $user ? DB::table('area_managers')->where('user_id', $user->id)->pluck('id')->toArray() : [];
        $hasApprovalPerm = $user ? $this->userHasApprovalPermission($user, $isSuperAdmin) : false;
        $canViewAll = $this->canUserViewAllPica($user, $userRoles, $isSuperAdmin);
        $userDeptId = $user?->department_id;

        // Visibilitas:
        // 1. system_admin / super_admin: Full Access, dapat melihat SEMUA dokumen tanpa filter.
        // 2. pica_admin & role lain: Sesuai permission can_view. Dokumen Draft hanya dapat dilihat jika memiliki permission can_view pada menu draft, atau pembuatnya.
        $canViewDrafts = $isSuperAdmin || ($isModuleAdmin && $this->userHasPermission($user, 'can_view', $isSuperAdmin, 'pica.draft'));

        if (!$isSuperAdmin) {
            $query->where(function ($q) use ($user, $canViewAll, $userDeptId, $userAmIds, $canViewDrafts) {
                // Dokumen aktif (bukan Draft)
                $q->where(function ($activeQ) use ($canViewAll, $userDeptId, $user, $userAmIds) {
                    $activeQ->where('published', '!=', self::PUBLISHED_DRAFT)
                            ->where('status', '!=', self::STATUS_DRAFT);

                    // Scoping Department: jika bukan role global peninjau/admin dan user memiliki department
                    if (!$canViewAll && !empty($userDeptId)) {
                        $activeQ->where(function ($deptQ) use ($userDeptId, $user, $userAmIds) {
                            $deptQ->where('department_id', $userDeptId);
                            if ($user) {
                                $deptQ->orWhere('created_by', (string) $user->id);
                                if (!empty($userAmIds)) {
                                    $deptQ->orWhereIn('pja_id', $userAmIds);
                                }
                            }
                        });
                    }
                });

                // Dokumen Draft:
                if ($user) {
                    if ($canViewDrafts) {
                        $q->orWhere(function ($draftQ) {
                            $draftQ->where('published', self::PUBLISHED_DRAFT)
                                   ->orWhere('status', self::STATUS_DRAFT);
                        });
                    } else {
                        $q->orWhere(function ($draftQ) use ($user) {
                            $draftQ->where(function ($sub) {
                                $sub->where('published', self::PUBLISHED_DRAFT)
                                    ->orWhere('status', self::STATUS_DRAFT);
                            })->where('created_by', (string) $user->id);
                        });
                    }
                }
            });
        }

        $query->orderBy('created_at', 'desc');

        $limit = min((int) ($request->limit ?? 10), 100);
        $data  = $query->paginate($limit);

        if ($user) {
            $data->getCollection()->transform(function ($doc) use ($user, $userRoles, $isSuperAdmin, $userAmIds, $hasApprovalPerm) {
                return $this->appendPermissionsToDoc($doc, $user, $userRoles, $isSuperAdmin, $userAmIds, $hasApprovalPerm);
            });
        }

        return $this->success($data);
    }

    // =========================================================================
    // SHOW
    // =========================================================================
    public function show(string $id)
    {
        $doc = PicaDocument::with([
            'company', 'ccow', 'department', 'section', 'areaLocation',
            'pja.user', 'pjo', 'createdBy',
            'picaFiles',
            'activities.user',
            'activities.files',
            'auditors.user',
        ])->findOrFail($id);

        $user = auth()->user();
        if ($user) {
            $userRoles = $this->getUserRoles($user);
            $isSuperAdmin = $this->isUserSuperAdmin($user, $userRoles);
            $userAmIds = DB::table('area_managers')->where('user_id', $user->id)->pluck('id')->toArray();
            $hasApprovalPerm = $this->userHasApprovalPermission($user, $isSuperAdmin);
            $canViewAll = $this->canUserViewAllPica($user, $userRoles, $isSuperAdmin);
            $userDeptId = $user->department_id;

            $pjaAm = $doc->pja;
            $isAssignedPja = ($pjaAm && ((string) $pjaAm->user_id === (string) $user->id)) || (!empty($doc->pja_id) && in_array($doc->pja_id, $userAmIds));

            $rawCreatedBy = $doc->getRawOriginal('created_by') ?? (is_object($doc->created_by) ? ($doc->created_by->id ?? null) : $doc->created_by);
            $isCreator = (string) $rawCreatedBy === (string) $user->id;

            // Dokumen Draft hanya dapat dilihat oleh pembuat dokumen kecuali Super Admin (Full Access) atau pica_admin dengan hak view draft
            $isDraft = $doc->published === self::PUBLISHED_DRAFT || $doc->status === self::STATUS_DRAFT;
            $canViewDrafts = $isSuperAdmin || ($this->isUserModuleAdmin($user, $userRoles) && $this->userHasPermission($user, 'can_view', $isSuperAdmin, 'pica.draft'));
            if ($isDraft && !$isCreator && !$canViewDrafts) {
                return $this->error('Dokumen draft hanya dapat diakses oleh pembuat dokumen.', 403);
            }

            // Validasi Department Scoping:
            // Jika bukan role global peninjau/admin dan user memiliki department,
            // maka user hanya boleh mengakses dokumen yang berada di departemennya (atau dokumen miliknya sebagai creator/PJA).
            if (!$canViewAll && !empty($userDeptId)) {
                $isSameDept = !empty($doc->department_id) && ((string) $doc->department_id === (string) $userDeptId);
                if (!$isSameDept && !$isCreator && !$isAssignedPja) {
                    return $this->error('Anda tidak memiliki akses untuk melihat dokumen PICA di luar departemen Anda.', 403);
                }
            }

            $this->appendPermissionsToDoc($doc, $user, $userRoles, $isSuperAdmin, $userAmIds, $hasApprovalPerm);
        }

        return $this->success($doc);
    }

    // =========================================================================
    // STORE
    // =========================================================================
    public function store(Request $request)
    {
        $user = auth()->user();
        $userRoles = $user ? $this->getUserRoles($user) : [];
        $isSuperAdmin = $user ? $this->isUserSuperAdmin($user, $userRoles) : false;
        if ($user && !$this->userHasPermission($user, 'can_create', $isSuperAdmin)) {
            return $this->error('Anda tidak memiliki izin untuk membuat dokumen PICA.', 403);
        }

        $request->validate([
            'source'                 => 'required|string',
            'non_compliance'         => 'required|string',
            'corrective_action'      => 'required|string',
            'target_settlement_date' => 'required|date',
            'auditors'               => 'nullable|array',
            'auditors.*'             => 'nullable|string|distinct',
            'files'                  => 'nullable|array',
            'files.*'                => 'file|max:10240|mimes:pdf,png,jpg,jpeg,doc,docx',
        ]);

        $oldData = $doc->toArray();

        DB::beginTransaction();
        try {
            $targetCompanyId = $request->company_id ?: $request->ccow_id;

            // Proteksi idempotency / deduplikasi request ganda (dalam rentang 5 detik dari user yang sama)
            if (auth()->id()) {
                $recentDuplicate = PicaDocument::where('created_by', auth()->id())
                    ->where('source', $request->source)
                    ->where('company_id', $targetCompanyId)
                    ->where('non_compliance', $request->non_compliance)
                    ->where('target_settlement_date', $request->target_settlement_date)
                    ->where('created_at', '>=', now()->subSeconds(5))
                    ->first();

                if ($recentDuplicate) {
                    DB::rollBack();
                    return $this->success($recentDuplicate->load('auditors'), 200);
                }
            }

            $departmentId = $request->department_id;
            $sectionId    = $request->section_id;

            // Resolusi otomatis relasi bertingkat section/department berdasarkan location_id
            if (!$sectionId && $request->location_id) {
                $secQuery = \Illuminate\Support\Facades\DB::table('section_area_locations as sal')
                    ->join('sections as s', 's.id', '=', 'sal.section_id')
                    ->where('sal.area_location_id', $request->location_id);
                if ($departmentId) {
                    $secQuery->where('s.department_id', $departmentId);
                }
                $sectionId = $secQuery->value('s.id');
            }

            if (!$departmentId && $sectionId) {
                $departmentId = \App\Models\Section::where('id', $sectionId)->value('department_id');
            }

            $isSubmit = $request->input('action') === 'submit' || $request->boolean('submit');

            $doc = PicaDocument::create([
                'identity_id'              => $this->generateIdentityId($request->source),
                'source'                   => $request->source,
                'source_id'                => $request->source_id,
                'type'                     => $request->type,
                'date'                     => $request->date,
                'ccow_id'                  => $request->ccow_id,
                'company_id'               => $request->company_id ?: $request->ccow_id,
                'department_id'            => $departmentId,
                'section_id'               => $sectionId,
                'location_id'              => $request->location_id,
                'location_detail'          => $request->location_detail,
                'company_detail'           => $request->company_detail,
                'pja_id'                   => $request->pja_id,
                'pjo_id'                   => $request->pjo_id,
                'auditor'                  => $request->auditor ?? ($request->auditors ? implode(', ', $request->auditors) : null),
                'non_compliance'           => $request->non_compliance,
                'non_compliance_root_cause' => $request->non_compliance_root_cause,
                'corrective_action'        => $request->corrective_action,
                'target_settlement_date'   => $request->target_settlement_date,
                'remarks'                  => $request->remarks,
                'status'                   => $isSubmit ? self::STATUS_ON_REVIEW_PJA : self::STATUS_DRAFT,
                'requested'                => $isSubmit ? self::REQUESTED_PJA : null,
                'published'                => $isSubmit ? self::PUBLISHED_PUBLISH : self::PUBLISHED_DRAFT,
                'created_by'               => auth()->id(),
            ]);

            PicaActivity::create([
                'pica_id'     => $doc->id,
                'description' => $isSubmit ? 'Submit for Review' : 'Created as Draft',
                'user_id'     => (string) auth()->id(),
            ]);

            // Multi auditor (aims compatibility)
            // Dedupe agar tidak ada auditor ganda per dokumen
            $auditorInputs = array_values(array_unique(array_filter((array) $request->input('auditors', []))));
            if (!empty($auditorInputs)) {
                $auditorNames = [];
                foreach ($auditorInputs as $aud) {
                    if (!$aud) continue;
                    $user = \App\Models\User::where('id', $aud)->orWhere('name', $aud)->orWhere('email', $aud)->first();
                    $name = $user?->name ?? $aud;
                    $auditorNames[] = $name;
                    \Modules\Pica\Entities\PicaAuditor::create([
                        'pica_id' => $doc->id,
                        'user_id' => $user?->id,
                        'name'    => $name,
                    ]);
                }
                // Samakan kolom legacy dengan hasil resolve (nama user, bukan id mentah)
                $doc->update(['auditor' => implode(', ', $auditorNames)]);
            } elseif ($request->auditor) {
                $user = \App\Models\User::where('name', $request->auditor)->orWhere('email', $request->auditor)->first();
                \Modules\Pica\Entities\PicaAuditor::create([
                    'pica_id' => $doc->id,
                    'user_id' => $user?->id,
                    'name'    => $request->auditor,
                ]);
            }

            // Handle file uploads
            if ($request->hasFile('files')) {
                foreach ($request->file('files') as $file) {
                    $this->storePicaFile($doc->id, $file, $doc->type);
                }
            }

            DB::commit();

            $freshDoc = $doc->fresh();

            \App\Services\UserActivityLogService::log(
                module: 'pica',
                action: $isSubmit ? 'submit' : 'create',
                resource: 'PicaDocument',
                resourceId: (string) $doc->id,
                description: "Membuat dokumen PICA {$doc->identity_id}",
                newData: $freshDoc ? $freshDoc->toArray() : $doc->toArray(),
                request: $request,
            );

            if ($isSubmit) {
                $this->sendPicaNotification($freshDoc ?? $doc, 'submit');
            }

            return $this->success($doc->load('auditors'), 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error($e->getMessage(), 500);
        }
    }

    // =========================================================================
    // UPDATE (Draft, Return, & In-Progress)
    // =========================================================================
    public function update(Request $request, string $id)
    {
        $doc = PicaDocument::findOrFail($id);

        if ($doc->status === self::STATUS_CLOSED) {
            return $this->error('Dokumen berstatus Closed tidak dapat diedit.', 422);
        }

        $user = auth()->user();
        $userRoles = $user ? $this->getUserRoles($user) : [];
        $isSuperAdmin = $user ? $this->isUserSuperAdmin($user, $userRoles) : false;
        $isModuleAdmin = $this->isUserModuleAdmin($user, $userRoles);
        $isCrs = $this->isUserCrsReviewer($user, $userRoles, $isSuperAdmin);

        if (!$this->canUserEditDocument($doc, $user, $userRoles, $isSuperAdmin, $isModuleAdmin, $isCrs)) {
            if ($doc->status === self::STATUS_ON_REVIEW_CRS) {
                return $this->error('Dokumen dalam tahap On Review CRS hanya dapat diubah oleh tim CRS atau Admin.', 403);
            }
            if ($doc->status === self::STATUS_ON_REVIEW_PJA) {
                return $this->error('Dokumen dalam tahap On Review PJA sedang ditinjau dan tidak dapat diubah.', 403);
            }
            return $this->error('Anda tidak memiliki wewenang untuk mengedit dokumen ini.', 403);
        }

        $request->validate([
            'source'                 => 'required|string',
            'non_compliance'         => 'required|string',
            'corrective_action'      => 'required|string',
            'target_settlement_date' => 'required|date',
            'auditors'               => 'nullable|array',
            'auditors.*'             => 'nullable|string|distinct',
            'files'                  => 'nullable|array',
            'files.*'                => 'file|max:10240|mimes:pdf,png,jpg,jpeg,doc,docx',
        ]);

        $oldData = $doc->toArray();

        DB::beginTransaction();
        try {
            // Sync multi auditors dulu agar string legacy konsisten dengan hasil resolve
            $auditorNames = null;
            if ($request->has('auditors')) {
                \Modules\Pica\Entities\PicaAuditor::where('pica_id', $doc->id)->delete();
                $auditorNames = [];
                if (is_array($request->auditors)) {
                    foreach (array_values(array_unique(array_filter($request->auditors))) as $aud) {
                        if (!$aud) continue;
                        $user = \App\Models\User::where('id', $aud)->orWhere('name', $aud)->orWhere('email', $aud)->first();
                        $name = $user?->name ?? $aud;
                        $auditorNames[] = $name;
                        \Modules\Pica\Entities\PicaAuditor::create([
                            'pica_id' => $doc->id,
                            'user_id' => $user?->id,
                            'name'    => $name,
                        ]);
                    }
                }
            }
            $auditorStr = $request->auditor ?? ($auditorNames !== null ? (empty($auditorNames) ? null : implode(', ', $auditorNames)) : $doc->auditor);
            $departmentId = $request->department_id;
            $sectionId    = $request->section_id;

            // Resolusi otomatis relasi bertingkat section/department berdasarkan location_id
            if (!$sectionId && $request->location_id) {
                $secQuery = \Illuminate\Support\Facades\DB::table('section_area_locations as sal')
                    ->join('sections as s', 's.id', '=', 'sal.section_id')
                    ->where('sal.area_location_id', $request->location_id);
                if ($departmentId) {
                    $secQuery->where('s.department_id', $departmentId);
                }
                $sectionId = $secQuery->value('s.id');
            }

            if (!$departmentId && $sectionId) {
                $departmentId = \App\Models\Section::where('id', $sectionId)->value('department_id');
            }

            $isSubmit = $request->input('action') === 'submit' || $request->boolean('submit');

            $updatePayload = [
                'source'                    => $request->source,
                'source_id'                 => $request->source_id,
                'type'                      => $request->type,
                'date'                      => $request->date,
                'ccow_id'                   => $request->ccow_id,
                'company_id'                => $request->company_id ?: $request->ccow_id,
                'department_id'             => $departmentId,
                'section_id'                => $sectionId,
                'location_id'               => $request->location_id,
                'location_detail'           => $request->location_detail,
                'company_detail'            => $request->company_detail,
                'pja_id'                    => $request->pja_id,
                'pjo_id'                    => $request->pjo_id,
                'auditor'                   => $auditorStr,
                'non_compliance'            => $request->non_compliance,
                'non_compliance_root_cause' => $request->non_compliance_root_cause,
                'corrective_action'         => $request->corrective_action,
                'target_settlement_date'    => $request->target_settlement_date,
                'remarks'                   => $request->remarks,
            ];

            if ($isSubmit) {
                if ($doc->rejected_by_stage === 'crs') {
                    $updatePayload['status']            = self::STATUS_ON_REVIEW_CRS;
                    $updatePayload['requested']         = self::REQUESTED_CRS;
                    $updatePayload['published']         = self::PUBLISHED_PUBLISH;
                    $updatePayload['rejected_by_stage'] = null;
                    PicaActivity::create([
                        'pica_id'     => $doc->id,
                        'description' => 'Resubmitted for CRS Review (after return)',
                        'user_id'     => (string) auth()->id(),
                    ]);
                } else {
                    $isResubmit = $doc->rejected_by_stage === 'pja' || $doc->requested === self::REQUESTED_RETURN;
                    $updatePayload['status']            = self::STATUS_ON_REVIEW_PJA;
                    $updatePayload['requested']         = self::REQUESTED_PJA;
                    $updatePayload['published']         = self::PUBLISHED_PUBLISH;
                    $updatePayload['rejected_by_stage'] = null;
                    PicaActivity::create([
                        'pica_id'     => $doc->id,
                        'description' => $isResubmit ? 'Resubmitted for PJA Review (after return)' : 'Submit for Review',
                        'user_id'     => (string) auth()->id(),
                    ]);
                }
            }

            $oldData = $doc->toArray();
            $doc->update($updatePayload);

            // Handle deleted existing files
            $deletedBlobPaths = [];
            if ($request->has('deleted_files') && is_array($request->deleted_files)) {
                $delQuery = PicaFile::where('pica_id', $doc->id)->whereIn('id', $request->deleted_files);
                $deletedBlobPaths = (clone $delQuery)->pluck('file')->all();
                $delQuery->delete();
            }

            // Handle new file uploads
            if ($request->hasFile('files')) {
                foreach ($request->file('files') as $file) {
                    $this->storePicaFile($doc->id, $file, $doc->type);
                }
            }

            DB::commit();

            $this->deleteBlobsIfUnreferenced($deletedBlobPaths);

            $freshDoc = $doc->fresh();

            \App\Services\UserActivityLogService::log(
                module: 'pica',
                action: $isSubmit ? 'submit' : 'update',
                resource: 'PicaDocument',
                resourceId: (string) $doc->id,
                description: "Memperbarui dokumen PICA {$doc->identity_id}",
                oldData: $oldData,
                newData: $freshDoc ? $freshDoc->toArray() : $doc->toArray(),
                request: $request,
            );

            if ($isSubmit) {
                $this->sendPicaNotification($freshDoc ?? $doc, 'submit', [
                    'is_resubmit' => ($doc->rejected_by_stage !== null || $doc->requested === self::REQUESTED_RETURN),
                ]);
            }

            return $this->success($doc->fresh(['auditors.user']));
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error($e->getMessage(), 500);
        }
    }

    // =========================================================================
    // DESTROY (Draft only)
    // =========================================================================
    public function destroy(string $id)
    {
        $doc = PicaDocument::findOrFail($id);

        if ($doc->status !== self::STATUS_DRAFT) {
            return $this->error('Hanya dokumen Draft yang dapat dihapus.', 422);
        }

        $user = auth()->user();
        $userRoles = $user ? $this->getUserRoles($user) : [];
        $isSuperAdmin = $user ? $this->isUserSuperAdmin($user, $userRoles) : false;
        $isModuleAdmin = $this->isUserModuleAdmin($user, $userRoles);
        $rawCreatedBy = $doc->getRawOriginal('created_by') ?? (is_object($doc->created_by) ? ($doc->created_by->id ?? null) : $doc->created_by);
        $isCreator = $user && ((string) $rawCreatedBy === (string) $user->id);

        if (!$this->userHasPermission($user, 'can_delete', $isSuperAdmin)) {
            return $this->error('Anda tidak memiliki izin untuk menghapus dokumen ini.', 403);
        }

        if (!$isSuperAdmin && !$isModuleAdmin && !$isCreator) {
            return $this->error('Hanya pembuat dokumen atau Admin yang dapat menghapus draf ini.', 403);
        }

        $oldData = $doc->toArray();
        $blobPaths = [];

        DB::beginTransaction();
        try {
            foreach ($doc->picaFiles as $file) {
                $blobPaths[] = $file->file;
                $file->delete();
            }
            foreach ($doc->activities as $activity) {
                foreach ($activity->files as $actFile) {
                    $blobPaths[] = $actFile->file;
                    $actFile->delete();
                }
                $activity->delete();
            }
            // Hapus auditor eksplisit (jangan hanya andalkan FK cascade)
            \Modules\Pica\Entities\PicaAuditor::where('pica_id', $doc->id)->delete();
            $oldData = $doc->toArray();
            $doc->delete();

            DB::commit();

            $this->deleteBlobsIfUnreferenced($blobPaths);

            \App\Services\UserActivityLogService::log(
                module: 'pica',
                action: 'delete',
                resource: 'PicaDocument',
                resourceId: (string) $doc->id,
                description: "Menghapus dokumen PICA {$doc->identity_id}",
                oldData: $oldData,
                request: request(),
            );

            return $this->success(['message' => 'Dokumen berhasil dihapus.']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error($e->getMessage(), 500);
        }
    }

    // =========================================================================
    // APPROVAL
    // =========================================================================
    public function approval(Request $request, string $id)
    {
        $request->validate(['action' => 'required|string']);

        if ($request->hasFile('files')) {
            $request->validate([
                'files'   => 'array',
                'files.*' => 'file|max:10240|mimes:pdf,png,jpg,jpeg,doc,docx,xls,xlsx,ppt,pptx',
            ]);
        }

        $doc    = PicaDocument::findOrFail($id);
        $action = $request->action;

        $user = auth()->user();
        $userRoles = $user ? $this->getUserRoles($user) : [];
        $isSuperAdmin = $user ? $this->isUserSuperAdmin($user, $userRoles) : false;
        $isModuleAdmin = $this->isUserModuleAdmin($user, $userRoles);
        $isCrs = $this->isUserCrsReviewer($user, $userRoles, $isSuperAdmin);
        $hasApprovalPerm = $this->userHasApprovalPermission($user, $isSuperAdmin);
        $userAmIds = $user ? DB::table('area_managers')->where('user_id', $user->id)->pluck('id')->toArray() : [];
        $rawCreatedBy = $doc->getRawOriginal('created_by') ?? (is_object($doc->created_by) ? ($doc->created_by->id ?? null) : $doc->created_by);
        $isCreator = $user && ((string) $rawCreatedBy === (string) $user->id);
        $pjaAm = $doc->pja;
        $isAssignedPja = $user && (($pjaAm && ((string) $pjaAm->user_id === (string) $user->id)) || (!empty($doc->pja_id) && in_array($doc->pja_id, $userAmIds)));

        $oldData = $doc->toArray();

        DB::beginTransaction();
        try {
            switch ($action) {
                case 'submit':
                    if (!$isCreator && !$isSuperAdmin && !$isModuleAdmin) {
                        DB::rollBack();
                        return $this->error('Hanya pembuat dokumen atau Admin yang dapat mengajukan review.', 403);
                    }
                    $note = trim((string) ($request->input('note') ?? $request->input('comment') ?? ''));
                    if ($doc->rejected_by_stage === 'crs') {
                        $doc->update([
                            'status'            => self::STATUS_ON_REVIEW_CRS,
                            'requested'         => self::REQUESTED_CRS,
                            'published'         => self::PUBLISHED_PUBLISH,
                            'rejected_by_stage' => null,
                        ]);
                        PicaActivity::create([
                            'pica_id'     => $doc->id,
                            'description' => $note ? "Resubmitted for CRS Review (after return): {$note}" : 'Resubmitted for CRS Review (after return)',
                            'user_id'     => (string) auth()->id(),
                        ]);
                    } else {
                        $isResubmit = $doc->rejected_by_stage === 'pja' || $doc->requested === self::REQUESTED_RETURN;
                        $doc->update([
                            'status'            => self::STATUS_ON_REVIEW_PJA,
                            'requested'         => self::REQUESTED_PJA,
                            'published'         => self::PUBLISHED_PUBLISH,
                            'rejected_by_stage' => null,
                        ]);
                        $desc = $isResubmit
                            ? ($note ? "Resubmitted for PJA Review (after return): {$note}" : 'Resubmitted for PJA Review (after return)')
                            : ($note ? "Submit for Review: {$note}" : 'Submit for Review');
                        PicaActivity::create([
                            'pica_id'     => $doc->id,
                            'description' => $desc,
                            'user_id'     => (string) auth()->id(),
                        ]);
                    }
                    break;

                case 'approve_pja':
                    if ($doc->status !== self::STATUS_ON_REVIEW_PJA) {
                        DB::rollBack();
                        return $this->error('Hanya dokumen dalam status On Review PJA yang dapat disetujui oleh PJA.', 422);
                    }
                    if ((!$isAssignedPja && !$isSuperAdmin && !($isModuleAdmin && $hasApprovalPerm)) || !$hasApprovalPerm) {
                        DB::rollBack();
                        return $this->error('Hanya PJA yang ditugaskan pada dokumen ini dan memiliki hak approval yang dapat melakukan persetujuan PJA.', 403);
                    }
                    $note = trim((string) ($request->input('note') ?? $request->input('comment') ?? ''));
                    $desc = $note ? "Approved by PJA: {$note}" : 'Approved by PJA';
                    $updatePayload = [
                        'status'            => self::STATUS_ON_REVIEW_CRS,
                        'requested'         => self::REQUESTED_CRS,
                        'rejected_by_stage' => null,
                    ];
                    if ($request->filled('non_compliance_root_cause')) {
                        $updatePayload['non_compliance_root_cause'] = trim((string) $request->input('non_compliance_root_cause'));
                    }
                    if ($request->filled('corrective_action')) {
                        $updatePayload['corrective_action'] = trim((string) $request->input('corrective_action'));
                    }
                    $oldData = $doc->toArray();
            $doc->update($updatePayload);

                    if ($doc->source === self::SOURCE_FIELD_LEADERSHIP && $doc->source_id && !empty($updatePayload['corrective_action'])) {
                        DB::table('field_leadership_risks')->where('id', $doc->source_id)->update([
                            'repair_action' => $updatePayload['corrective_action'],
                            'updated_at'    => now(),
                        ]);
                    }
                    PicaActivity::create([
                        'pica_id'     => $doc->id,
                        'description' => $desc,
                        'user_id'     => (string) auth()->id(),
                    ]);
                    break;

                case 'reject_pja':
                    if ($doc->status !== self::STATUS_ON_REVIEW_PJA) {
                        DB::rollBack();
                        return $this->error('Hanya dokumen dalam status On Review PJA yang dapat ditolak oleh PJA.', 422);
                    }
                    if ((!$isAssignedPja && !$isSuperAdmin && !($isModuleAdmin && $hasApprovalPerm)) || !$hasApprovalPerm) {
                        DB::rollBack();
                        return $this->error('Hanya PJA yang ditugaskan pada dokumen ini dan memiliki hak approval yang dapat menolak review PJA.', 403);
                    }
                    $note = trim((string) ($request->input('note') ?? $request->input('reason') ?? $request->input('comment') ?? ''));
                    if (empty($note)) {
                        DB::rollBack();
                        return $this->error('Alasan penolakan PJA wajib diisi.', 422);
                    }
                    $desc = "Rejected by PJA (Return Document): {$note}";
                    $doc->update([
                        'status'            => self::STATUS_OPEN,
                        'requested'         => self::REQUESTED_RETURN,
                        'rejected_by_stage' => 'pja',
                    ]);
                    $returnActivity = PicaActivity::create([
                        'pica_id'     => $doc->id,
                        'description' => $desc,
                        'user_id'     => (string) auth()->id(),
                    ]);
                    $this->storeRejectionFiles($request, $returnActivity->id);

                    // Jika sumber FL, kembalikan status FL ke Open (Tindak Lanjut PICA)
                    if ($doc->source === self::SOURCE_FIELD_LEADERSHIP && $doc->source_id) {
                        $risk = DB::table('field_leadership_risks')->where('id', $doc->source_id)->first();
                        if ($risk && $risk->fl_id) {
                            DB::table('field_leaderships')
                                ->where('id', $risk->fl_id)
                                ->update([
                                    'status'     => 'Open',
                                    'updated_at' => now(),
                                ]);
                        }
                    }
                    break;

                case 'approve_crs':
                    if ($doc->status !== self::STATUS_ON_REVIEW_CRS) {
                        DB::rollBack();
                        return $this->error('Hanya dokumen dalam status On Review CRS yang dapat disetujui oleh CRS.', 422);
                    }
                    $hasCrsRole = (bool) array_intersect($userRoles, ['system_admin', 'crs_ohs_reviewer', 'pica_crs_reviewer', 'crs_reviewer', 'mi_reviewer', 'env_reviewer']);
                    if ($isModuleAdmin && $hasApprovalPerm) {
                        $hasCrsRole = true;
                    }
                    if ($isAssignedPja && !$hasCrsRole && !$isSuperAdmin) {
                        DB::rollBack();
                        return $this->error('PJA yang ditugaskan pada dokumen ini tidak dapat memverifikasi tindakannya sendiri. Verifikasi harus dilakukan oleh tim CRS / OHS Evaluator.', 403);
                    }
                    if ((!$isCrs && !($isModuleAdmin && $hasApprovalPerm) && !$isSuperAdmin) || !$hasApprovalPerm) {
                        DB::rollBack();
                        return $this->error('Hanya tim CRS Reviewer atau Admin yang memiliki hak approval yang dapat melakukan persetujuan CRS.', 403);
                    }
                    $note = trim((string) ($request->input('note') ?? $request->input('comment') ?? ''));
                    $desc = $note ? "Approved by CRS: {$note}" : 'Approved by CRS';
                    $status = ($doc->target_settlement_date && $doc->target_settlement_date < now()->toDateString())
                        ? self::STATUS_OVERDUE
                        : self::STATUS_OPEN;
                    $doc->update([
                        'status'            => $status,
                        'requested'         => self::REQUESTED_APPROVED,
                        'rejected_by_stage' => null,
                    ]);
                    PicaActivity::create([
                        'pica_id'     => $doc->id,
                        'description' => $desc,
                        'user_id'     => (string) auth()->id(),
                    ]);
                    break;

                case 'reject_crs':
                    if ($doc->status !== self::STATUS_ON_REVIEW_CRS) {
                        DB::rollBack();
                        return $this->error('Hanya dokumen dalam status On Review CRS yang dapat ditolak oleh CRS.', 422);
                    }
                    $hasCrsRole = (bool) array_intersect($userRoles, ['system_admin', 'crs_ohs_reviewer', 'pica_crs_reviewer', 'crs_reviewer', 'mi_reviewer', 'env_reviewer']);
                    if ($isModuleAdmin && $hasApprovalPerm) {
                        $hasCrsRole = true;
                    }
                    if ($isAssignedPja && !$hasCrsRole && !$isSuperAdmin) {
                        DB::rollBack();
                        return $this->error('PJA yang ditugaskan pada dokumen ini tidak dapat menolak review CRS sendiri. Peninjauan harus dilakukan oleh tim CRS / OHS Evaluator.', 403);
                    }
                    if ((!$isCrs && !($isModuleAdmin && $hasApprovalPerm) && !$isSuperAdmin) || !$hasApprovalPerm) {
                        DB::rollBack();
                        return $this->error('Hanya tim CRS Reviewer atau Admin yang memiliki hak approval yang dapat melakukan penolakan CRS.', 403);
                    }
                    $note = trim((string) ($request->input('note') ?? $request->input('reason') ?? $request->input('comment') ?? ''));
                    if (empty($note)) {
                        DB::rollBack();
                        return $this->error('Alasan penolakan CRS wajib diisi.', 422);
                    }
                    $desc = "Rejected by CRS (Return Document): {$note}";
                    $doc->update([
                        'status'            => self::STATUS_OPEN,
                        'requested'         => self::REQUESTED_RETURN,
                        'rejected_by_stage' => 'crs',
                    ]);
                    $returnActivity = PicaActivity::create([
                        'pica_id'     => $doc->id,
                        'description' => $desc,
                        'user_id'     => (string) auth()->id(),
                    ]);
                    $this->storeRejectionFiles($request, $returnActivity->id);

                    // Jika sumber FL, kembalikan status FL ke Open (Tindak Lanjut PICA)
                    if ($doc->source === self::SOURCE_FIELD_LEADERSHIP && $doc->source_id) {
                        $risk = DB::table('field_leadership_risks')->where('id', $doc->source_id)->first();
                        if ($risk && $risk->fl_id) {
                            DB::table('field_leaderships')
                                ->where('id', $risk->fl_id)
                                ->update([
                                    'status'     => 'Open',
                                    'updated_at' => now(),
                                ]);
                        }
                    }
                    break;

                case 'submit_corrective':
                    if (!in_array($doc->status, [self::STATUS_OPEN, self::STATUS_OVERDUE])) {
                        DB::rollBack();
                        return $this->error('Tindakan perbaikan hanya dapat diajukan pada dokumen berstatus Open atau Overdue.', 422);
                    }
                    $isPengawas = $this->isUserPengawas($userRoles);
                    if (!$isAssignedPja && !$isCreator && !$isModuleAdmin && !$isSuperAdmin && !$isPengawas) {
                        DB::rollBack();
                        return $this->error('Hanya PJA yang ditugaskan, Pengawas, Pembuat Dokumen, atau Admin yang dapat mengajukan bukti tindakan perbaikan.', 403);
                    }

                    $hasUploadedNow = $request->hasFile('files');
                    $hasExistingFiles = $doc->picaFiles()->exists() || DB::table('pica_activity_files')
                        ->join('pica_activities', 'pica_activity_files.pica_activity_id', '=', 'pica_activities.id')
                        ->where('pica_activities.pica_id', $doc->id)
                        ->exists();

                    if (!$hasUploadedNow && !$hasExistingFiles) {
                        DB::rollBack();
                        return $this->error('Wajib mengunggah minimal 1 lampiran bukti tindakan perbaikan.', 422);
                    }

                    if ($hasUploadedNow) {
                        foreach ($request->file('files') as $uploadedFile) {
                            $this->storePicaFile($doc->id, $uploadedFile, 'Tindakan Perbaikan (PICA)');
                        }
                    }

                    $note = trim((string) ($request->input('note') ?? $request->input('comment') ?? ''));
                    $desc = $note 
                        ? "Tindakan perbaikan dan bukti lampiran diajukan untuk verifikasi OHS Evaluator: {$note}" 
                        : 'Tindakan perbaikan dan bukti lampiran diajukan untuk verifikasi OHS Evaluator';

                    $updatePayload = [
                        'status'            => self::STATUS_ON_REVIEW_CRS,
                        'requested'         => self::REQUESTED_CRS,
                        'published'         => self::PUBLISHED_PUBLISH,
                        'rejected_by_stage' => null,
                    ];
                    if ($request->filled('non_compliance_root_cause')) {
                        $updatePayload['non_compliance_root_cause'] = trim((string) $request->input('non_compliance_root_cause'));
                    }
                    if ($request->filled('corrective_action')) {
                        $updatePayload['corrective_action'] = trim((string) $request->input('corrective_action'));
                    } elseif ($note && empty(trim((string) $doc->corrective_action))) {
                        $updatePayload['corrective_action'] = $note;
                    }
                    $oldData = $doc->toArray();
            $doc->update($updatePayload);

                    PicaActivity::create([
                        'pica_id'     => $doc->id,
                        'description' => $desc,
                        'user_id'     => (string) auth()->id(),
                    ]);

                    // Sync berkas bukti perbaikan dan update status ke Field Leadership jika sumbernya dari Field Leadership
                    if ($doc->source === self::SOURCE_FIELD_LEADERSHIP && $doc->source_id) {
                        $this->syncPicaFilesToFieldLeadership($doc);

                        $correctiveText = trim((string) ($doc->corrective_action ?: $note));
                        $updateRisk = ['updated_at' => now()];
                        if (!empty($correctiveText)) {
                            $updateRisk['repair_action'] = $correctiveText;
                        }
                        DB::table('field_leadership_risks')
                            ->where('id', $doc->source_id)
                            ->update($updateRisk);

                        $risk = DB::table('field_leadership_risks')->where('id', $doc->source_id)->first();
                        if ($risk && $risk->fl_id) {
                            $flId = $risk->fl_id;
                            $flRiskIds = DB::table('field_leadership_risks')->where('fl_id', $flId)->pluck('id');
                            $hasUnsubmitted = DB::table('pica_documents')
                                ->where('source', self::SOURCE_FIELD_LEADERSHIP)
                                ->whereIn('source_id', $flRiskIds)
                                ->whereIn('status', [self::STATUS_OPEN, self::STATUS_OVERDUE])
                                ->exists();

                            if (!$hasUnsubmitted) {
                                DB::table('field_leaderships')
                                    ->where('id', $flId)
                                    ->update([
                                        'status'     => 'Pending Verifikasi',
                                        'updated_at' => now(),
                                    ]);

                                try {
                                    DB::table('field_leadership_activities')->insert([
                                        'id'          => (string) Str::uuid(),
                                        'fl_id'       => $flId,
                                        'description' => 'Tindakan perbaikan dan bukti lampiran di PICA telah diajukan — status Field Leadership menjadi Pending Verifikasi (Evaluator OHS Ops)',
                                        'user_id'     => (string) (auth()->id() ?: $doc->created_by),
                                        'created_at'  => now(),
                                    ]);
                                } catch (\Throwable $e) {
                                    \Log::warning('Gagal log activity FL dari PICA submit_corrective: ' . $e->getMessage());
                                }
                            }
                        }
                    }
                    break;

                case 'close':
                    if (!in_array($doc->status, [self::STATUS_OPEN, self::STATUS_OVERDUE, self::STATUS_ON_REVIEW_CRS])) {
                        DB::rollBack();
                        return $this->error('Hanya dokumen berstatus On Review CRS, Open, atau Overdue yang dapat diselesaikan (Closed).', 422);
                    }
                    if ($doc->requested === self::REQUESTED_RETURN) {
                        DB::rollBack();
                        return $this->error('Dokumen dalam status revisi (Return Document) tidak dapat ditutup langsung. Harap perbaiki dan kirim ulang untuk persetujuan.', 422);
                    }
                    if (empty(trim((string) $doc->corrective_action))) {
                        DB::rollBack();
                        return $this->error('Dokumen tidak dapat di-close karena belum ada tindakan perbaikan (corrective action).', 422);
                    }
                    if ($doc->status === self::STATUS_CLOSED) {
                        DB::rollBack();
                        return $this->error('Dokumen sudah berstatus Closed.', 422);
                    }
                    $hasCrsRole = (bool) array_intersect($userRoles, ['system_admin', 'crs_ohs_reviewer', 'pica_crs_reviewer', 'crs_reviewer', 'mi_reviewer', 'env_reviewer']);
                    if ($isModuleAdmin && $hasApprovalPerm) {
                        $hasCrsRole = true;
                    }
                    $isPositiveOnly = ($doc->source === self::SOURCE_FIELD_LEADERSHIP && $doc->non_compliance === 'Temuan Positif');

                    // Cegah PJA memverifikasi/menutup sendiri tindakan perbaikannya di tahap CRS (kecuali jika memiliki role Admin / CRS eksplisit)
                    if ($doc->status === self::STATUS_ON_REVIEW_CRS && $isAssignedPja && !$hasCrsRole && !$isSuperAdmin) {
                        DB::rollBack();
                        return $this->error('PJA yang ditugaskan pada dokumen ini tidak dapat memverifikasi tindakannya sendiri. Verifikasi penutupan harus dilakukan oleh tim CRS / OHS Evaluator.', 403);
                    }

                    if ((!($isModuleAdmin && $hasApprovalPerm) && !$isSuperAdmin && !$isCrs && !($isPositiveOnly && ($isAssignedPja || $isCreator))) || !$hasApprovalPerm) {
                        DB::rollBack();
                        return $this->error('Anda tidak memiliki wewenang untuk menutup (close) dokumen ini.', 403);
                    }

                    // Validasi Attachment: jika temuan risiko (bukan temuan murni positif), wajib ada bukti lampiran perbaikan
                    $isPositiveOnly = ($doc->source === self::SOURCE_FIELD_LEADERSHIP && $doc->non_compliance === 'Temuan Positif');
                    $hasUploadedNow = $request->hasFile('files');
                    $hasExistingFiles = $doc->picaFiles()->exists() || DB::table('pica_activity_files')
                        ->join('pica_activities', 'pica_activity_files.pica_activity_id', '=', 'pica_activities.id')
                        ->where('pica_activities.pica_id', $doc->id)
                        ->exists();

                    if (!$isPositiveOnly && !$hasUploadedNow && !$hasExistingFiles) {
                        DB::rollBack();
                        return $this->error('Dokumen PICA tidak dapat ditutup. Wajib ada minimal 1 lampiran bukti tindakan perbaikan.', 422);
                    }

                    // Jika ada upload file baru saat close, simpan ke pica_files bertipe Tindakan Perbaikan
                    if ($hasUploadedNow) {
                        foreach ($request->file('files') as $uploadedFile) {
                            $this->storePicaFile($doc->id, $uploadedFile, 'Tindakan Perbaikan (PICA)');
                        }
                    }

                    $note = trim((string) ($request->input('note') ?? $request->input('comment') ?? ''));
                    $desc = $note ? "Diverifikasi & Closed: {$note}" : 'Diverifikasi & Closed';

                    $doc->update([
                        'status'          => self::STATUS_CLOSED,
                        'published'       => self::PUBLISHED_PUBLISH,
                        'settlement_date' => now()->toDateString(),
                    ]);
                    PicaActivity::create([
                        'pica_id'     => $doc->id,
                        'description' => $desc,
                        'user_id'     => (string) auth()->id(),
                    ]);
                    // Update source document status if applicable
                    $this->closeSourceDocument($doc);
                    break;

                default:
                    DB::rollBack();
                    return $this->error("Action '{$action}' tidak dikenal.", 422);
            }

            DB::commit();

            $freshDoc = $doc->fresh();

            \App\Services\UserActivityLogService::log(
                module: 'pica',
                action: $action,
                resource: 'PicaDocument',
                resourceId: (string) $doc->id,
                description: "Aksi '{$action}' pada dokumen PICA {$doc->identity_id}",
                oldData: $oldData,
                newData: $freshDoc ? $freshDoc->toArray() : $doc->toArray(),
                request: $request,
            );

            // Pemicu notifikasi email otomatis (non-blocking)
            $this->sendPicaNotification($freshDoc ?? $doc, $action, [
                'note'        => $note ?? ($request->input('note') ?? $request->input('reason') ?? $request->input('comment')),
                'is_resubmit' => isset($isResubmit) ? $isResubmit : false,
            ]);

            return $this->success($doc->fresh());
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/pica/documents/batch-approval
     * Menyetujui beberapa dokumen PICA terpilih sekaligus (mirip Field Leadership).
     */
    public function batchApproval(Request $request)
    {
        $request->validate([
            'ids'    => 'required|array|min:1',
            'ids.*'  => 'required|string',
            'action' => 'required|in:approve_crs,close',
        ]);

        $ids       = $request->input('ids');
        $action    = $request->input('action');
        $succeeded = 0;
        $errors    = [];

        foreach ($ids as $id) {
            try {
                $response = $this->approval(new Request(['action' => $action]), $id);
                $statusCode = method_exists($response, 'getStatusCode') ? $response->getStatusCode() : 500;

                if ($statusCode >= 200 && $statusCode < 300) {
                    $succeeded++;
                    continue;
                }

                $payload = method_exists($response, 'getContent')
                    ? json_decode($response->getContent(), true)
                    : null;
                $errors[] = "ID {$id}: " . ($payload['meta']['message'] ?? 'Gagal memproses dokumen.');
            } catch (\Throwable $e) {
                $errors[] = "ID {$id}: " . $e->getMessage();
            }
        }

        return $this->success([
            'approved_count' => $succeeded,
            'total_selected' => count($ids),
            'errors'         => $errors,
        ], 200);
    }

    // =========================================================================
    // ACTIVITIES
    // =========================================================================
    public function storeActivity(Request $request, string $id)
    {
        $rawDesc = $request->input('description');
        if ($rawDesc === null || trim((string) $rawDesc) === '') {
            return $this->error('Deskripsi aktivitas wajib diisi.', 422);
        }

        $request->validate([
            'description' => 'required|string|min:1',
            'files'       => 'nullable|array',
            'files.*'     => 'file|max:10240|mimes:pdf,png,jpg,jpeg,doc,docx',
        ]);

        $doc = PicaDocument::findOrFail($id);

        if ($doc->status === self::STATUS_CLOSED) {
            return $this->error('Tidak dapat menambahkan aktivitas pada dokumen berstatus Closed.', 422);
        }

        $oldData = $doc->toArray();

        DB::beginTransaction();
        try {
            $activity = PicaActivity::create([
                'pica_id'     => $doc->id,
                'description' => trim((string) $request->description),
                'user_id'     => (string) auth()->id(),
            ]);

            if ($request->hasFile('files')) {
                foreach ($request->file('files') as $file) {
                    $this->storeActivityFile($activity->id, $file);
                }
            }

            DB::commit();
            return $this->success($activity->load('user', 'files'), 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error($e->getMessage(), 500);
        }
    }

    public function destroyActivity(string $activityId)
    {
        $activity = PicaActivity::with('files')->findOrFail($activityId);

        $desc = strtolower((string) $activity->description);
        $isSystem = str_contains($desc, 'submit for review') ||
                    str_contains($desc, 'approved by') ||
                    str_contains($desc, 'rejected by') ||
                    str_contains($desc, 'closed') ||
                    str_contains($desc, 'resubmitted') ||
                    str_contains($desc, 'created');
        if ($isSystem) {
            return $this->error('Aktivitas riwayat sistem tidak dapat dihapus.', 422);
        }

        $blobPaths = [];

        DB::beginTransaction();
        try {
            foreach ($activity->files as $file) {
                $blobPaths[] = $file->file;
                $file->delete();
            }
            $activity->delete();
            DB::commit();

            $this->deleteBlobsIfUnreferenced($blobPaths);

            return $this->success(['message' => 'Activity berhasil dihapus.']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error($e->getMessage(), 500);
        }
    }

    // =========================================================================
    // FILES — SAS on-demand preview & download
    // =========================================================================
    public function previewFile(string $fileId)
    {
        $file = PicaFile::findOrFail($fileId);
        $filePath = $file->file ?: ($file->blob_url ?? '');
        $sas  = $this->resolveSasUrl($filePath, 'pica');
        if (!filter_var($sas, FILTER_VALIDATE_URL) && !empty($file->blob_url)) {
            $sas = $file->blob_url;
        }
        return $this->success([
            'url'        => $sas,
            'stream_url' => url('/api/pica/files/' . $file->id . '/stream'),
            'name'       => basename($file->file ?: ($file->blob_url ?? 'file')),
        ]);
    }

    public function streamFile(string $fileId)
    {
        $file = PicaFile::findOrFail($fileId);
        $filePath = $file->file ?: ($file->blob_url ?? '');
        $sas  = $this->resolveSasUrl($filePath, 'pica');
        if (!filter_var($sas, FILTER_VALIDATE_URL) && !empty($file->blob_url)) {
            $sas = $file->blob_url;
        }
        return $this->streamBlobContent($sas, basename($file->file ?: ($file->blob_url ?? 'file')));
    }

    public function downloadFile(string $fileId)
    {
        $file = PicaFile::findOrFail($fileId);
        $filePath = $file->file ?: ($file->blob_url ?? '');
        $sas  = $this->resolveSasUrl($filePath, 'pica');
        if (!filter_var($sas, FILTER_VALIDATE_URL) && !empty($file->blob_url)) {
            $sas = $file->blob_url;
        }
        return redirect($sas);
    }

    public function destroyFile(string $fileId)
    {
        $file = PicaFile::findOrFail($fileId);
        $oldPath = $file->file;
        $file->delete();

        $this->deleteBlobsIfUnreferenced([$oldPath]);

        return $this->success(null, 200);
    }

    private function deleteBlobsIfUnreferenced(array $paths): void
    {
        foreach (array_unique(array_filter($paths)) as $path) {
            $stillUsed = DB::table('pica_files')->where('file', $path)->exists()
                || DB::table('pica_activity_files')->where('file', $path)->exists()
                || DB::table('field_leadership_risk_files')->where('file', $path)->exists()
                || DB::table('field_leadership_activity_files')->where('file', $path)->exists();

            if (!$stillUsed) {
                deleteFromBlobStorage('aims-cntr', $path);
            }
        }
    }

    public function previewActivityFile(string $fileId)
    {
        $file = PicaActivityFile::findOrFail($fileId);
        $sas  = $this->resolveSasUrl($file->file, 'pica-activity');
        return $this->success([
            'url'        => $sas,
            'stream_url' => url('/api/pica/activity-files/' . $file->id . '/stream'),
            'name'       => basename($file->file),
        ]);
    }

    public function streamActivityFile(string $fileId)
    {
        $file = PicaActivityFile::findOrFail($fileId);
        $sas  = $this->resolveSasUrl($file->file, 'pica-activity');
        return $this->streamBlobContent($sas, basename($file->file));
    }

    public function downloadActivityFile(string $fileId)
    {
        $file = PicaActivityFile::findOrFail($fileId);
        $sas  = $this->resolveSasUrl($file->file, 'pica-activity');
        return redirect($sas);
    }

    // =========================================================================
    // MASTER DATA
    // =========================================================================
    public function masterData()
    {
        $companies = \App\Models\Company::select('id', 'company_name')->orderBy('company_name')->get();

        // UAT-041: CCOW hanya LAC, MAC, JUC, SBC, KAC, RAC, dan Tata Wisata
        $ccowCompanies = \App\Models\Company::select('id', 'company_name')
            ->where(function ($q) {
                $q->where('company_name', 'like', '%Lahai%')
                  ->orWhere('company_name', 'like', '%DemoSite%')
                  ->orWhere('company_name', 'like', '%Juloi%')
                  ->orWhere('company_name', 'like', '%Sumber Barito%')
                  ->orWhere('company_name', 'like', '%Kalteng%')
                  ->orWhere('company_name', 'like', '%Ratah%')
                  ->orWhere('company_name', 'like', '%Tata Wisata%');
            })
            ->orderBy('company_name')
            ->get();

        // UAT-042: Departemen sebagai penanggung jawab
        $departments = \App\Models\Department::select('id', 'name')->orderBy('name')->get();
        $sections    = \App\Models\Section::select('id', 'name', 'department_id')->orderBy('name')->get();
        $locations   = \App\Models\AreaLocation::select('area_locations.id', 'area_locations.name')
            ->with(['sections:id,name,department_id', 'areaManagers:id,user_id'])
            ->orderBy('name')
            ->get()
            ->map(function ($loc) {
                $deptIds = $loc->sections->pluck('department_id')->filter()->unique()->values()->all();
                $sectionIds = $loc->sections->pluck('id')->values()->all();
                $pjaIds = $loc->areaManagers->pluck('id')->values()->all();
                return [
                    'id'             => $loc->id,
                    'name'           => $loc->name,
                    'department_ids' => $deptIds,
                    'department_id'  => $deptIds[0] ?? null,
                    'section_id'     => $sectionIds[0] ?? null,
                    'pja_ids'        => $pjaIds,
                    'pja_id'         => $pjaIds[0] ?? null,
                ];
            });

        // UAT-054: Sertakan company_id dan company_name pada user untuk cascading filter auditor
        $users = \App\Models\User::select('users.id', 'users.name', 'users.email', 'employees.company_id', 'companies.company_name')
            ->leftJoin('employees', 'employees.user_id', '=', 'users.id')
            ->leftJoin('companies', 'companies.id', '=', 'employees.company_id')
            ->orderBy('users.name')
            ->get();

        $amiCompany = \App\Models\Company::where('company_name', 'like', '%DemoMining%')->orWhere('company_name', 'like', '%AMI%')->first();
        $amiCompanyId = $amiCompany?->id;

        $managers = \App\Models\AreaManager::with([
            'user:id,name,email,department_id',
            'sections:id,name,department_id',
            'areaLocations:id,name',
            'areaLocations.sections:id,name,department_id',
        ])
            ->get()
            ->map(function ($m) {
                $locIds = $m->areaLocations->pluck('id')->values()->all();
                $deptIds = collect([
                    $m->user?->department_id,
                    ...$m->sections->pluck('department_id')->all(),
                    ...$m->areaLocations->flatMap->sections->pluck('department_id')->all(),
                ])->filter()->unique()->values()->all();

                return [
                    'id'             => $m->id,
                    'user_id'        => $m->user_id,
                    'user'           => $m->user,
                    'department_ids' => $deptIds,
                    'location_ids'   => $locIds,
                    'location_id'    => $locIds[0] ?? null,
                    'area_name'      => $m->areaLocations->pluck('name')->implode(', '),
                ];
            });
        $sources       = self::ALL_SOURCES;
        $types         = self::INSPECTION_TYPES;
        $typesBySource = self::TYPES_BY_SOURCE;

        return $this->success(compact('companies', 'ccowCompanies', 'amiCompanyId', 'departments', 'sections', 'locations', 'users', 'managers', 'sources', 'types', 'typesBySource'));
    }

    // =========================================================================
    // DASHBOARD STATS (UAT-013, UAT-014, UAT-019)
    // =========================================================================
    public function dashboardStats(Request $request)
    {
        $baseQuery = PicaDocument::query();

        $startDate = $request->input('start_date');
        $endDate   = $request->input('end_date');
        $preset    = $request->input('preset');

        if ($preset === 'today' && (!$startDate || !$endDate)) {
            $startDate = now()->toDateString();
            $endDate   = now()->toDateString();
        } elseif ($preset === '1month' && (!$startDate || !$endDate)) {
            $startDate = now()->subMonth()->toDateString();
            $endDate   = now()->toDateString();
        }

        if ($request->filled('company_id')) {
            $companyId = $request->input('company_id');
            $baseQuery->where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                  ->orWhere('ccow_id', $companyId);
            });
        }

        if ($request->filled('department_id')) {
            $baseQuery->where('department_id', $request->input('department_id'));
        }

        if ($startDate && $endDate) {
            $baseQuery->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate])
                  ->orWhere(function ($sq) use ($startDate, $endDate) {
                      $sq->whereNull('date')
                         ->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                  });
            });
        } elseif ($startDate) {
            $baseQuery->where(function ($q) use ($startDate) {
                $q->where('date', '>=', $startDate)
                  ->orWhere(function ($sq) use ($startDate) {
                      $sq->whereNull('date')->where('created_at', '>=', $startDate);
                  });
            });
        } elseif ($endDate) {
            $baseQuery->where(function ($q) use ($endDate) {
                $q->where('date', '<=', $endDate)
                  ->orWhere(function ($sq) use ($endDate) {
                      $sq->whereNull('date')->where('created_at', '<=', $endDate);
                  });
            });
        } else {
            if ($request->filled('year')) {
                $baseQuery->whereYear('date', $request->year);
            }
            if ($request->filled('month')) {
                $baseQuery->whereMonth('date', $request->month);
            }
            if ($request->filled('day')) {
                $baseQuery->whereDay('date', $request->day);
            }
        }

        $sources = [
            self::SOURCE_FIELD_LEADERSHIP,
            self::SOURCE_INSPEKSI,
            self::SOURCE_INSPEKSI_KPLH,
            self::SOURCE_AUDIT,
        ];

        $today = now()->toDateString();

        // 1) Overdue: melebihi batas waktu (target date < today atau status Overdue) dan belum Closed
        $isOverdue = function ($query) use ($today) {
            $query->where('status', '!=', self::STATUS_CLOSED)
                  ->where('published', '!=', self::PUBLISHED_DRAFT)
                  ->where('status', '!=', self::STATUS_DRAFT)
                  ->where(function ($q) use ($today) {
                      $q->where('status', self::STATUS_OVERDUE)
                        ->orWhere(function ($sq) use ($today) {
                            $sq->whereNotNull('target_settlement_date')
                               ->where('target_settlement_date', '<', $today);
                        });
                  });
        };

        // 2) Open: belum closed, bukan draft, dan belum overdue
        $isOpen = function ($query) use ($today) {
            $query->where('status', '!=', self::STATUS_CLOSED)
                  ->where('published', '!=', self::PUBLISHED_DRAFT)
                  ->where('status', '!=', self::STATUS_DRAFT)
                  ->where('status', '!=', self::STATUS_OVERDUE)
                  ->where(function ($q) use ($today) {
                      $q->whereNull('target_settlement_date')
                        ->orWhere('target_settlement_date', '>=', $today);
                  });
        };

        $charts = [];
        foreach ($sources as $source) {
            $sourceQuery = (clone $baseQuery)->where('source', $source);
            $charts[$source] = [
                'open'    => (clone $sourceQuery)->where($isOpen)->count(),
                'closed'  => (clone $sourceQuery)->where('status', self::STATUS_CLOSED)->count(),
                'overdue' => (clone $sourceQuery)->where($isOverdue)->count(),
            ];
        }

        // Gabungkan chart 'Inspeksi KPLH' dan 'Inspeksi' untuk kesesuaian tampilan
        if (isset($charts[self::SOURCE_INSPEKSI_KPLH])) {
            $charts['Inspeksi KPLH']['open']    += $charts[self::SOURCE_INSPEKSI]['open'] ?? 0;
            $charts['Inspeksi KPLH']['closed']  += $charts[self::SOURCE_INSPEKSI]['closed'] ?? 0;
            $charts['Inspeksi KPLH']['overdue'] += $charts[self::SOURCE_INSPEKSI]['overdue'] ?? 0;
        }

        $summary = [
            'total_open'    => (clone $baseQuery)->where($isOpen)->count(),
            'total_overdue' => (clone $baseQuery)->where($isOverdue)->count(),
            'total_closed'  => (clone $baseQuery)->where('status', self::STATUS_CLOSED)->count(),
            'total_draft'   => (clone $baseQuery)->where(function ($q) {
                $q->where('published', self::PUBLISHED_DRAFT)
                  ->orWhere('status', self::STATUS_DRAFT);
            })->count(),
            'last_update'   => (clone $baseQuery)->latest()->value('updated_at'),
        ];

        // ---------------------------------------------------------------------
        // Extended Dashboard Analytics (Image Specs)
        // ---------------------------------------------------------------------
        $totalItems = $summary['total_open'] + $summary['total_overdue'] + $summary['total_closed'];
        $closureRate = $totalItems > 0 ? round(($summary['total_closed'] / $totalItems) * 100, 1) : 0;

        $statusDistribution = [
            'total'   => $totalItems,
            'open'    => ['count' => $summary['total_open'], 'pct' => $totalItems > 0 ? round(($summary['total_open'] / $totalItems) * 100, 1) : 0],
            'overdue' => ['count' => $summary['total_overdue'], 'pct' => $totalItems > 0 ? round(($summary['total_overdue'] / $totalItems) * 100, 1) : 0],
            'closed'  => ['count' => $summary['total_closed'], 'pct' => $totalItems > 0 ? round(($summary['total_closed'] / $totalItems) * 100, 1) : 0],
        ];

        // Tren Bulanan
        $targetYear = $request->filled('year') ? (int) $request->year : (int) now()->year;
        if (!empty($startDate)) {
            $targetYear = (int) \Carbon\Carbon::parse($startDate)->year;
        }
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $monthlyTrend = [];
        for ($m = 1; $m <= 12; $m++) {
            $mQuery = PicaDocument::whereYear('date', $targetYear)->whereMonth('date', $m);
            $mOpen = (clone $mQuery)->where($isOpen)->count();
            $mOverdue = (clone $mQuery)->where($isOverdue)->count();
            $mClosed = (clone $mQuery)->where('status', self::STATUS_CLOSED)->count();
            $monthlyTrend[] = [
                'month'   => $monthNames[$m - 1],
                'open'    => $mOpen,
                'overdue' => $mOverdue,
                'closed'  => $mClosed,
                'total'   => $mOpen + $mOverdue + $mClosed,
            ];
        }

        // Subject
        $subjects = (clone $baseQuery)
            ->whereNotNull('type')
            ->where('type', '!=', '')
            ->select('type', DB::raw('count(*) as count'))
            ->groupBy('type')
            ->orderByDesc('count')
            ->limit(10)
            ->get()
            ->map(fn($item) => ['label' => $item->type, 'count' => (int) $item->count])
            ->toArray();

        // Top 10 Perusahaan
        $topCompaniesRaw = (clone $baseQuery)
            ->with(['company', 'ccow'])
            ->get()
            ->groupBy(function ($doc) {
                return $doc->company?->company_name
                    ?? $doc->ccow?->company_name
                    ?? $doc->company_detail
                    ?? 'Lainnya';
            });
        $topCompanies = [];
        foreach ($topCompaniesRaw as $name => $docs) {
            $topCompanies[] = [
                'name'    => $name,
                'open'    => $docs->filter(fn($d) => $d->status !== self::STATUS_CLOSED && !$d->is_overdue && $d->status !== self::STATUS_DRAFT)->count(),
                'overdue' => $docs->filter(fn($d) => $d->is_overdue)->count(),
                'closed'  => $docs->filter(fn($d) => $d->status === self::STATUS_CLOSED)->count(),
                'total'   => $docs->count(),
            ];
        }
        usort($topCompanies, fn($a, $b) => $b['total'] <=> $a['total']);
        $topCompanies = array_slice($topCompanies, 0, 10);

        // Top 10 Departemen
        $topDepartmentsRaw = (clone $baseQuery)->with('department')->get()->groupBy(fn($d) => $d->department?->name ?? 'Lainnya');
        $topDepartments = [];
        foreach ($topDepartmentsRaw as $name => $docs) {
            $topDepartments[] = [
                'name'    => $name,
                'open'    => $docs->filter(fn($d) => $d->status !== self::STATUS_CLOSED && !$d->is_overdue && $d->status !== self::STATUS_DRAFT)->count(),
                'overdue' => $docs->filter(fn($d) => $d->is_overdue)->count(),
                'closed'  => $docs->filter(fn($d) => $d->status === self::STATUS_CLOSED)->count(),
                'total'   => $docs->count(),
            ];
        }
        usort($topDepartments, fn($a, $b) => $b['total'] <=> $a['total']);
        $topDepartments = array_slice($topDepartments, 0, 10);

        // Top 10 Lokasi
        $topLocationsRaw = (clone $baseQuery)->with('areaLocation')->get()->groupBy(fn($d) => $d->areaLocation?->name ?? $d->location_detail ?? 'Lainnya');
        $topLocations = [];
        foreach ($topLocationsRaw as $name => $docs) {
            $topLocations[] = [
                'name'    => $name,
                'open'    => $docs->filter(fn($d) => $d->status !== self::STATUS_CLOSED && !$d->is_overdue && $d->status !== self::STATUS_DRAFT)->count(),
                'overdue' => $docs->filter(fn($d) => $d->is_overdue)->count(),
                'closed'  => $docs->filter(fn($d) => $d->status === self::STATUS_CLOSED)->count(),
                'total'   => $docs->count(),
            ];
        }
        usort($topLocations, fn($a, $b) => $b['total'] <=> $a['total']);
        $topLocations = array_slice($topLocations, 0, 10);

        // Aging: Hari Pemenuhan Temuan (Open & Overdue)
        $activeQuery = PicaDocument::query()
            ->where('status', '!=', self::STATUS_CLOSED)
            ->where('published', '!=', self::PUBLISHED_DRAFT)
            ->where('status', '!=', self::STATUS_DRAFT);

        if ($request->filled('company_id')) {
            $companyId = $request->input('company_id');
            $activeQuery->where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                  ->orWhere('ccow_id', $companyId);
            });
        }

        if ($endDate) {
            $activeQuery->where(function ($q) use ($endDate) {
                $q->where('date', '<=', $endDate)
                  ->orWhere(function ($sq) use ($endDate) {
                      $sq->whereNull('date')
                         ->where('created_at', '<=', \Carbon\Carbon::parse($endDate)->endOfDay());
                  });
            });
        }

        $activeDocs = $activeQuery->get();

        $aging = [
            '0_7'   => ['open' => 0, 'overdue' => 0, 'total' => 0],
            '8_14'  => ['open' => 0, 'overdue' => 0, 'total' => 0],
            '15_30' => ['open' => 0, 'overdue' => 0, 'total' => 0],
            '31_60' => ['open' => 0, 'overdue' => 0, 'total' => 0],
            'gt_60' => ['open' => 0, 'overdue' => 0, 'total' => 0],
        ];

        foreach ($activeDocs as $doc) {
            $created = $doc->date ?? $doc->created_at;
            if (!$created) continue;
            $days = abs((int) \Carbon\Carbon::parse($created)->diffInDays(now()));

            $bucket = 'gt_60';
            if ($days <= 7) {
                $bucket = '0_7';
            } elseif ($days <= 14) {
                $bucket = '8_14';
            } elseif ($days <= 30) {
                $bucket = '15_30';
            } elseif ($days <= 60) {
                $bucket = '31_60';
            }

            $isDocOverdue = ($doc->status === self::STATUS_OVERDUE)
                || ($doc->target_settlement_date && $doc->target_settlement_date < $today);

            if ($isDocOverdue) {
                $aging[$bucket]['overdue']++;
            } else {
                $aging[$bucket]['open']++;
            }
            $aging[$bucket]['total']++;
        }

        // Top 5 Overdue
        $topOverdue = (clone $baseQuery)
            ->where($isOverdue)
            ->with(['department', 'areaLocation'])
            ->orderBy('target_settlement_date', 'asc')
            ->limit(5)
            ->get()
            ->map(function ($doc) {
                $target = $doc->target_settlement_date ? \Carbon\Carbon::parse($doc->target_settlement_date) : null;
                $days = $target ? max(0, (int) now()->diffInDays($target, false) * -1) : 0;
                return [
                    'id'          => $doc->id,
                    'identity_id' => $doc->identity_id ?? '-',
                    'subject'     => $doc->type ?? $doc->source ?? 'Temuan',
                    'location'    => $doc->areaLocation?->name ?? $doc->location_detail ?? '-',
                    'department'  => $doc->department?->name ?? '-',
                    'due_date'    => $target ? $target->translatedFormat('d M Y') : '-',
                    'days'        => $days,
                    'status'      => 'Overdue',
                ];
            })
            ->values()
            ->toArray();

        // Severity (dihitung riil dari data relasi Field Leadership risiko)
        $sevCounts = [
            'Critical' => 0,
            'High'     => 0,
            'Medium'   => 0,
            'Low'      => 0,
        ];
        $sourceIds = (clone $baseQuery)->whereNotNull('source_id')->pluck('source_id')->toArray();
        if (!empty($sourceIds)) {
            $flRisks = DB::table('field_leadership_risks as r')
                ->leftJoin('field_leadership_potency_and_consequnces as pot', 'r.potency_id', '=', 'pot.id')
                ->whereIn('r.id', $sourceIds)
                ->select('pot.code', DB::raw('count(*) as cnt'))
                ->groupBy('pot.code')
                ->pluck('cnt', 'code')
                ->toArray();

            $sevCounts['Critical'] = (int) ($flRisks['C'] ?? 0);
            $sevCounts['High']     = (int) ($flRisks['H'] ?? 0);
            $sevCounts['Medium']   = (int) ($flRisks['M'] ?? 0);
            $sevCounts['Low']      = (int) ($flRisks['L'] ?? 0);
        }
        $sevTotal = array_sum($sevCounts);
        $severity = [
            ['label' => 'Critical', 'count' => $sevCounts['Critical'], 'pct' => $sevTotal > 0 ? round(($sevCounts['Critical'] / $sevTotal) * 100, 1) : 0, 'color' => '#EF4444'],
            ['label' => 'High',     'count' => $sevCounts['High'],     'pct' => $sevTotal > 0 ? round(($sevCounts['High'] / $sevTotal) * 100, 1) : 0, 'color' => '#FB923C'],
            ['label' => 'Medium',   'count' => $sevCounts['Medium'],   'pct' => $sevTotal > 0 ? round(($sevCounts['Medium'] / $sevTotal) * 100, 1) : 0, 'color' => '#FACC15'],
            ['label' => 'Low',      'count' => $sevCounts['Low'],      'pct' => $sevTotal > 0 ? round(($sevCounts['Low'] / $sevTotal) * 100, 1) : 0, 'color' => '#4ADE80'],
        ];

        $companies = \App\Models\Company::select('id', 'company_name')->orderBy('company_name')->get();
        $departments = \App\Models\Department::select('id', 'name')->orderBy('name')->get();

        return $this->success(array_merge(
            compact('summary', 'charts'),
            [
                'closure_rate'        => $closureRate,
                'status_distribution' => $statusDistribution,
                'monthly_trend'       => $monthlyTrend,
                'subjects'            => $subjects,
                'top_companies'       => $topCompanies,
                'top_departments'     => $topDepartments,
                'top_locations'       => $topLocations,
                'aging'               => $aging,
                'top_overdue'         => $topOverdue,
                'severity'            => $severity,
                'departments'         => $departments,
                'companies'           => $companies,
            ]
        ));
    }

    // =========================================================================
    // Role & Permission Helpers
    // =========================================================================
    protected function getUserRoles($user): array
    {
        if (!$user) return [];
        return \DB::table('aims_user_roles as ur')
            ->join('aims_roles as r', 'ur.role_id', '=', 'r.id')
            ->join('aims_modules as m', 'r.module_id', '=', 'm.id')
            ->where('m.slug', 'pica')
            ->where('ur.user_id', $user->id)
            ->pluck('r.slug')
            ->toArray();
    }

    protected function isUserSuperAdmin($user, array $userRoles = []): bool
    {
        if (!$user) return false;
        if (($user->email ?? '') === 'demo.user16@example.com' || ($user->username ?? '') === 'superadmin') {
            return true;
        }
        return in_array('system_admin', $userRoles)
            || in_array('super_admin', $userRoles);
    }

    protected function isUserModuleAdmin($user, array $userRoles, bool $isSuperAdmin = false): bool
    {
        if (!$user) return false;
        return in_array('pica_admin', $userRoles);
    }

    /**
     * Cek apakah user memiliki hak permission tertentu (can_view, can_create, can_edit, can_delete, can_approval)
     * di modul PICA.
     * Untuk super_admin / system_admin: selalu return true (Full Access).
     * Untuk pica_admin dan role lainnya: cek ke aims_permissions.
     */
    protected function userHasPermission($user, string $permissionType, bool $isSuperAdmin = false, ?string $menuSlug = null): bool
    {
        if (!$user) return false;
        if ($isSuperAdmin) return true;

        $validPerms = ['can_view', 'can_create', 'can_edit', 'can_delete', 'can_approval'];
        if (!in_array($permissionType, $validPerms)) return false;

        // Jika user object memiliki property permissions langsung (berguna untuk testing / mock)
        if (isset($user->permissions) && is_array($user->permissions)) {
            return !empty($user->permissions[$permissionType]);
        }

        try {
            $query = DB::table('aims_user_roles as ur')
                ->join('aims_roles as r', 'ur.role_id', '=', 'r.id')
                ->join('aims_permissions as p', 'r.id', '=', 'p.role_id')
                ->join('aims_modules as m', 'r.module_id', '=', 'm.id')
                ->where('m.slug', 'pica')
                ->where('ur.user_id', $user->id)
                ->where("p.{$permissionType}", 1);

            if ($menuSlug) {
                $query->join('aims_menus as menu', 'p.menu_id', '=', 'menu.id')
                      ->where('menu.slug', $menuSlug);
            }

            return $query->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function isUserCrsReviewer($user, array $userRoles, bool $isSuperAdmin): bool
    {
        if (!$user) return false;
        if ($isSuperAdmin) return true;

        $hasApproval = $this->userHasPermission($user, 'can_approval', $isSuperAdmin);

        return ($hasApproval && in_array('pica_admin', $userRoles))
            || in_array('crs_ohs_reviewer', $userRoles)
            || in_array('pica_crs_reviewer', $userRoles)
            || in_array('crs_reviewer', $userRoles)
            || in_array('mi_reviewer', $userRoles)
            || in_array('env_reviewer', $userRoles);
    }

    protected function isUserPengawas(array $userRoles): bool
    {
        return in_array('pica_pengawas', $userRoles);
    }

    /**
     * Tentukan apakah user memiliki role peninjau/admin yang dapat melihat seluruh dokumen PICA:
     * - Super Admin / System Admin (Full Access)
     * - PICA Admin
     * - CRS / OHS Reviewer (crs_ohs_reviewer, pica_crs_reviewer, crs_reviewer)
     * - MI Reviewer (mi_reviewer)
     * - ENV Reviewer (env_reviewer)
     */
    protected function canUserViewAllPica($user, array $userRoles, bool $isSuperAdmin): bool
    {
        if (!$user) return false;
        if ($isSuperAdmin) return true;

        $globalRoles = [
            'crs_ohs_reviewer',
            'pica_crs_reviewer',
            'crs_reviewer',
            'system_admin',
            'pica_admin',
            'mi_reviewer',
            'env_reviewer',
        ];

        return (bool) array_intersect($userRoles, $globalRoles);
    }

    protected function userHasApprovalPermission($user, bool $isSuperAdmin): bool
    {
        return $this->userHasPermission($user, 'can_approval', $isSuperAdmin);
    }

    protected function canUserEditDocument(PicaDocument $doc, $user, array $userRoles, bool $isSuperAdmin, bool $isModuleAdmin, bool $isCrs): bool
    {
        if (!$user) return false;
        if ($doc->status === self::STATUS_CLOSED) {
            return false;
        }
        // system_admin / super_admin: Full Access!
        if ($isSuperAdmin) {
            return true;
        }

        // Cek hak can_edit dari role (pica_admin, dsb)
        if (!$this->userHasPermission($user, 'can_edit', $isSuperAdmin)) {
            return false;
        }

        // pica_admin yang memiliki hak can_edit dapat mengedit dokumen
        if ($isModuleAdmin) {
            return true;
        }

        if ($doc->status === self::STATUS_ON_REVIEW_PJA) {
            return false;
        }
        if ($doc->status === self::STATUS_ON_REVIEW_CRS) {
            return $isCrs;
        }
        $rawCreatedBy = $doc->getRawOriginal('created_by') ?? (is_object($doc->created_by) ? ($doc->created_by->id ?? null) : $doc->created_by);
        $isCreator = (string) $rawCreatedBy === (string) $user->id;

        // Dokumen Active PICA hanya dapat diedit oleh pembuat dokumen (creator)
        return $isCreator;
    }

    protected function appendPermissionsToDoc(PicaDocument $doc, $user, array $userRoles, bool $isSuperAdmin, array $userAmIds, bool $hasApprovalPerm): PicaDocument
    {
        if (!$user) return $doc;

        $pjaAm = $doc->pja;
        $isAssignedPja = ($pjaAm && ((string) $pjaAm->user_id === (string) $user->id)) || (!empty($doc->pja_id) && in_array($doc->pja_id, $userAmIds));

        $isModuleAdmin = $this->isUserModuleAdmin($user, $userRoles);
        $isCrs = $this->isUserCrsReviewer($user, $userRoles, $isSuperAdmin);
        $rawCreatedBy = $doc->getRawOriginal('created_by') ?? (is_object($doc->created_by) ? ($doc->created_by->id ?? null) : $doc->created_by);
        $isCreator = (string) $rawCreatedBy === (string) $user->id;
        $creatorName = $doc->createdBy?->name ?? $doc->auditor ?? null;
        $canEdit = $this->canUserEditDocument($doc, $user, $userRoles, $isSuperAdmin, $isModuleAdmin, $isCrs);

        $hasCrsRoleExplicit = (bool) array_intersect($userRoles, [
            'system_admin',
            'crs_ohs_reviewer',
            'pica_crs_reviewer',
            'crs_reviewer',
            'mi_reviewer',
            'env_reviewer',
        ]);
        if ($isModuleAdmin && $hasApprovalPerm) {
            $hasCrsRoleExplicit = true;
        }

        $canReviewPja = ($isAssignedPja || $isSuperAdmin || ($isModuleAdmin && $hasApprovalPerm)) && $hasApprovalPerm;

        // PJA yang ditugaskan pada dokumen ini dilarang mereview tindakannya sendiri di tahap CRS kecuali memiliki role Admin / CRS eksplisit
        $canReviewCrs = ($hasCrsRoleExplicit || ($isModuleAdmin && $hasApprovalPerm) || ($isSuperAdmin && !$isAssignedPja)) && $hasApprovalPerm;
        $isPengawas = $this->isUserPengawas($userRoles);
        $canSubmitCorrective = ($isAssignedPja || $isCreator || ($isModuleAdmin && $hasApprovalPerm) || $isSuperAdmin || $isPengawas) 
            && in_array($doc->status, [self::STATUS_OPEN, self::STATUS_OVERDUE]);

        // Close dokumen: jika status On Review CRS, boleh oleh CRS Evaluator / Admin
        $isPositiveOnly = ($doc->source === self::SOURCE_FIELD_LEADERSHIP && $doc->non_compliance === 'Temuan Positif');
        $canClose = false;
        if ($doc->status === self::STATUS_ON_REVIEW_CRS) {
            $canClose = $canReviewCrs;
        } elseif (in_array($doc->status, [self::STATUS_OPEN, self::STATUS_OVERDUE]) && $doc->requested !== self::REQUESTED_RETURN) {
            $canClose = ($isPositiveOnly && ($isAssignedPja || $isCreator)) || $isSuperAdmin || ($isModuleAdmin && $hasApprovalPerm);
        }

        $canApproval = $doc->status === self::STATUS_ON_REVIEW_PJA
            ? $canReviewPja
            : ($doc->status === self::STATUS_ON_REVIEW_CRS ? $canReviewCrs : $hasApprovalPerm);

        $canDelete = $this->userHasPermission($user, 'can_delete', $isSuperAdmin) && ($isSuperAdmin || $isModuleAdmin || $isCreator);

        $doc->setAttribute('is_creator', $isCreator);
        $doc->setAttribute('creator_name', $creatorName);
        $doc->setAttribute('is_assigned_pja', $isAssignedPja);
        $doc->setAttribute('is_pengawas', $isPengawas);
        $doc->setAttribute('can_edit', $canEdit);
        $doc->setAttribute('can_delete', $canDelete);
        $doc->setAttribute('can_review_pja', $canReviewPja);
        $doc->setAttribute('can_review_crs', $canReviewCrs);
        $doc->setAttribute('can_submit_corrective', $canSubmitCorrective);
        $doc->setAttribute('can_close', $canClose);
        $doc->setAttribute('can_approval', (bool) $canApproval);

        return $doc;
    }

    // =========================================================================
    // Private helpers
    // =========================================================================
    private function storePicaFile(string $docId, $file, ?string $type): PicaFile
    {
        $fileName     = time() . '_' . $file->getClientOriginalName();
        $uploadResult = uploadToBlobStorage($fileName, $file->getRealPath(), 'pica');

        $filePath = $uploadResult['fileBlobPathName'] ?? $uploadResult['blobName'] ?? ('aims/pica/' . $fileName);
        $blobUrl  = $uploadResult['fileBlobUrl'] ?? $uploadResult['blobUriSas'] ?? null;

        return PicaFile::create([
            'pica_id'       => $docId,
            'file'          => $filePath,
            'type'          => $type,
            'size'          => (string) $file->getSize(),
            'blob_url'      => $blobUrl,
            'blob_response' => json_encode($uploadResult),
        ]);
    }

    private function storeActivityFile(string $activityId, $file): PicaActivityFile
    {
        $fileName     = time() . '_' . $file->getClientOriginalName();
        $uploadResult = uploadToBlobStorage($fileName, $file->getRealPath(), 'pica-activity');

        $filePath = $uploadResult['fileBlobPathName'] ?? $uploadResult['blobName'] ?? ('aims/pica-activity/' . $fileName);
        $blobUrl  = $uploadResult['fileBlobUrl'] ?? $uploadResult['blobUriSas'] ?? null;

        return PicaActivityFile::create([
            'pica_activity_id' => $activityId,
            'file'             => $filePath,
            'type_file'        => $file->getClientOriginalExtension(),
            'size'             => (string) $file->getSize(),
            'blob_url'         => $blobUrl,
            'blob_response'    => json_encode($uploadResult),
        ]);
    }

    /**
     * Simpan lampiran yang diunggah saat Return Document (reject PJA/CRS)
     * sebagai file aktivitas, sama seperti Field Leadership.
     */
    private function storeRejectionFiles(Request $request, string $activityId): void
    {
        if (!$request->hasFile('files')) {
            return;
        }

        foreach ($request->file('files') as $file) {
            try {
                $this->storeActivityFile($activityId, $file);
            } catch (\Throwable $e) {
                \Log::error('PICA return file upload failed: ' . $e->getMessage());
            }
        }
    }

    private function resolveSasUrl(string $blobName, string $directPath = 'pica'): string
    {
        if (filter_var($blobName, FILTER_VALIDATE_URL)) {
            return $blobName;
        }

        $candidates = [$blobName];

        if (!str_contains($blobName, '/')) {
            $candidates[] = 'aims/' . $directPath . '/' . $blobName;
            $candidates[] = 'test/' . $directPath . '/' . $blobName;
        }

        foreach ($candidates as $candidate) {
            $sas = GetBlobSasUri('aims-cntr', $candidate);
            if (is_array($sas) && !empty($sas['blobUriSas']) && empty($sas['isError'])) {
                return $sas['blobUriSas'];
            }
            if (is_string($sas) && !empty($sas) && filter_var($sas, FILTER_VALIDATE_URL)) {
                return $sas;
            }
        }

        return is_array($sas ?? null) ? ($sas['blobUriSas'] ?? $blobName) : ($sas ?? $blobName);
    }

    private function streamBlobContent(string $url, string $fileName)
    {
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'pdf'                    => 'application/pdf',
            'png'                    => 'image/png',
            'jpg', 'jpeg'            => 'image/jpeg',
            'gif'                    => 'image/gif',
            'webp'                   => 'image/webp',
            'docx'                   => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc'                    => 'application/msword',
            'xlsx'                   => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls'                    => 'application/vnd.ms-excel',
            'pptx'                   => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'ppt'                    => 'application/vnd.ms-powerpoint',
            default                  => 'application/octet-stream',
        };

        if (filter_var($url, FILTER_VALIDATE_URL)) {
            try {
                $client = new \GuzzleHttp\Client([
                    'verify'  => config('app.env') === 'production',
                    'timeout' => 30,
                ]);
                $contents = $client->get($url)->getBody()->getContents();
                return response($contents, 200, [
                    'Content-Type'        => $mime,
                    'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
                    'Cache-Control'       => 'no-cache, no-store, must-revalidate',
                    'Pragma'              => 'no-cache',
                    'Expires'             => '0',
                ]);
            } catch (\Throwable $e) {
                \Log::warning('Pica: failed to fetch blob via Guzzle: ' . $e->getMessage(), ['url' => $url]);
            }
        }

        $localPath = \Illuminate\Support\Facades\Storage::disk('public')->path($fileName);
        if (file_exists($localPath)) {
            return response()->file($localPath, [
                'Content-Type'        => $mime,
                'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
            ]);
        }

        abort(404, 'File tidak dapat diakses.');
    }

    private function closeSourceDocument(PicaDocument $doc): void
    {
        if ($doc->source === self::SOURCE_FIELD_LEADERSHIP && $doc->source_id) {
            // Mirror lampiran tindakan perbaikan dari PICA ke Field Leadership
            $this->syncPicaFilesToFieldLeadership($doc);

            // Update status & deskripsi tindakan perbaikan di risk FL
            $updateRisk = ['status' => 'Closed', 'updated_at' => now()];
            if (!empty(trim((string) $doc->corrective_action))) {
                $updateRisk['repair_action'] = $doc->corrective_action;
            }

            DB::table('field_leadership_risks')
                ->where('id', $doc->source_id)
                ->update($updateRisk);

            $risk = DB::table('field_leadership_risks')->where('id', $doc->source_id)->first();
            if ($risk && $risk->fl_id) {
                $flId = $risk->fl_id;
                $unclosed = DB::table('field_leadership_risks')
                    ->where('fl_id', $flId)
                    ->where(function ($q) {
                        $q->whereNull('status')->orWhere('status', '!=', 'Closed');
                    })
                    ->exists();

                if (!$unclosed) {
                    DB::table('field_leaderships')
                        ->where('id', $flId)
                        ->update([
                            'status'          => 'Closed',
                            'closed_at'       => now(),
                            'crs_approved_at' => now(),
                            'updated_at'      => now(),
                        ]);

                    try {
                        DB::table('field_leadership_activities')->insert([
                            'id'          => (string) Str::uuid(),
                            'fl_id'       => $flId,
                            'description' => 'Tindakan perbaikan di PICA telah diverifikasi & di-close oleh Evaluator OHS Ops — status Field Leadership CLOSED (Case Closed)',
                            'user_id'     => (string) (auth()->id() ?: $doc->created_by),
                            'created_at'  => now(),
                        ]);
                    } catch (\Throwable $e) {
                        \Log::warning('Gagal log activity FL dari PICA close: ' . $e->getMessage());
                    }
                }
            }
        }
    }

    private function syncPicaFilesToFieldLeadership(PicaDocument $doc): void
    {
        if (!$doc->source_id) return;
        $riskId = $doc->source_id;

        $risk = DB::table('field_leadership_risks')->where('id', $riskId)->first();
        if (!$risk) return;

        // 1. Mirror dari pica_files
        $picaFiles = DB::table('pica_files')->where('pica_id', $doc->id)->get();
        foreach ($picaFiles as $pf) {
            $blobPath = $this->extractBlobPath($pf);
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

        // 2. Mirror dari pica_activity_files
        $actIds = DB::table('pica_activities')->where('pica_id', $doc->id)->pluck('id');
        if ($actIds->isNotEmpty()) {
            $actFiles = DB::table('pica_activity_files')->whereIn('pica_activity_id', $actIds)->get();
            foreach ($actFiles as $paf) {
                $blobPath = $this->extractBlobPath($paf);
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

    private function extractBlobPath(object $fileObj): ?string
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

    private function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }

    /**
     * Get recent notifications (Approved/Closed, Submitted/In-Review, and Returned/Rejected PICA documents).
     * Format payload sesuai standar modul DocumentSystem untuk dropdown bell.
     */
    public function notifications(Request $request)
    {
        $isoDate = fn ($value) => $value ? \Carbon\Carbon::parse($value)->toIso8601ZuluString() : null;

        $user = auth()->user();
        $userRoles = $user ? $this->getUserRoles($user) : [];
        $isSuperAdmin = $user ? $this->isUserSuperAdmin($user, $userRoles) : false;
        $canViewAll = $this->canUserViewAllPica($user, $userRoles, $isSuperAdmin);

        $baseQuery = DB::table('pica_documents as p');

        if (!$user) {
            $baseQuery->whereRaw('0 = 1');
        } elseif (!$canViewAll) {
            $userDeptId = $user->department_id;
            $userAmIds = DB::table('area_managers')
                ->where('user_id', $user->id)
                ->whereNull('deleted_at')
                ->pluck('id')
                ->toArray();

            $baseQuery->where(function ($q) use ($user, $userDeptId, $userAmIds) {
                $q->where('p.created_by', (string) $user->id);
                if (!empty($userDeptId)) {
                    $q->orWhere('p.department_id', $userDeptId);
                }
                if (!empty($userAmIds)) {
                    $q->orWhereIn('p.pja_id', $userAmIds);
                }
            });
        }

        $docs = (clone $baseQuery)
            ->where(function ($q) {
                $q->whereIn('p.status', [
                    self::STATUS_ON_REVIEW_PJA,
                    self::STATUS_ON_REVIEW_CRS,
                    self::STATUS_OPEN,
                    self::STATUS_OVERDUE,
                    self::STATUS_CLOSED,
                ])
                ->orWhere('p.requested', self::REQUESTED_RETURN);
            })
            ->select('p.id', 'p.identity_id', 'p.source', 'p.type', 'p.status', 'p.requested', 'p.non_compliance', 'p.created_at', 'p.updated_at')
            ->orderBy('p.updated_at', 'desc')
            ->limit(15)
            ->get()
            ->map(function ($d) use ($isoDate) {
                $statusStr  = (string) $d->status;
                $isReturn   = $d->requested === self::REQUESTED_RETURN;
                $isApproved = $statusStr === self::STATUS_CLOSED;
                $isRejected = $isReturn;

                $type = $isApproved ? 'approved' : ($isRejected ? 'rejected' : 'submission');

                if ($isApproved) {
                    $statusLabel = 'Closed';
                    $message     = 'Dokumen PICA telah selesai & ditutup (Closed)';
                } elseif ($isRejected) {
                    $statusLabel = 'Return Document';
                    $message     = 'Dokumen PICA dikembalikan untuk perbaikan (Return)';
                } else {
                    $statusLabel = $statusStr;
                    $message     = 'Dokumen PICA menunggu review / tindak lanjut';
                }

                return [
                    'id'              => 'pica-' . $d->id,
                    'source_id'       => $d->id,
                    'module'          => $d->source ?: 'PICA',
                    'type'            => $type,
                    'title'           => $d->non_compliance ?: ($d->identity_id ?: 'Dokumen PICA'),
                    'document_number' => $d->identity_id,
                    'message'         => $message,
                    'status'          => $statusStr,
                    'status_label'    => $statusLabel,
                    'url'             => "/pica/detail/{$d->id}",
                    'date'            => $isoDate($d->updated_at ?: $d->created_at),
                ];
            });

        $totalSubmission = (clone $baseQuery)
            ->where(function ($q) {
                $q->whereNull('p.requested')->orWhere('p.requested', '!=', self::REQUESTED_RETURN);
            })
            ->whereIn('p.status', [
                self::STATUS_ON_REVIEW_PJA,
                self::STATUS_ON_REVIEW_CRS,
                self::STATUS_OPEN,
                self::STATUS_OVERDUE,
            ])
            ->count();

        $totalApproved = (clone $baseQuery)
            ->where('p.status', self::STATUS_CLOSED)
            ->count();

        $totalRejected = (clone $baseQuery)
            ->where('p.requested', self::REQUESTED_RETURN)
            ->count();

        return response()->json([
            'result' => $docs,
            'meta'   => [
                'total'                    => $docs->count(),
                'pending_submission_count' => $totalSubmission,
                'submission_count'         => $totalSubmission,
                'rejected_count'           => $totalRejected,
                'approved_count'           => $totalApproved,
            ]
        ]);
    }

    // =========================================================================
    // EXPORT & IMPORT EXCEL
    // =========================================================================

    /**
     * Export data PICA aktif ke Excel sesuai filter yang diterapkan.
     */
    public function exportActive(Request $request)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $user = auth()->user();
        $userRoles = $user ? $this->getUserRoles($user) : [];
        $isSuperAdmin = $user ? $this->isUserSuperAdmin($user, $userRoles) : false;
        $canViewAll = $this->canUserViewAllPica($user, $userRoles, $isSuperAdmin);
        $userDeptId = $user?->department_id;

        $filters = [
            'search'        => $request->input('search'),
            'status'        => $request->input('status'),
            'source'        => $request->input('source'),
            'type'          => $request->input('type'),
            'year'          => $request->input('year'),
            'month'         => $request->input('month'),
            'date_from'      => $request->input('date_from'),
            'date_to'        => $request->input('date_to'),
            'department_id'  => (!$canViewAll && !empty($userDeptId)) ? $userDeptId : $request->input('department_id'),
            'department_ids' => $request->input('department_ids'),
            'location_id'    => $request->input('location_id'),
        ];

        $filename = 'PICA_Active_Documents_' . date('Ymd_His') . '.xlsx';

        return Excel::download(new PicaActiveDocumentExport($filters), $filename);
    }

    /**
     * Download Template Excel untuk input PICA baru.
     */
    public function downloadTemplate()
    {
        $filename = 'Template_Input_PICA.xlsx';
        return Excel::download(new PicaTemplateExport(), $filename);
    }

    /**
     * Import dokumen PICA dari berkas Excel.
     */
    public function import(Request $request, PicaImportService $importService)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $file = $request->file('file');
        $result = $importService->import($file, auth()->id());

        if ($result['success']) {
            return ResponseFormatter::success($result, $result['message'] ?? 'Import data PICA berhasil.');
        }

        return ResponseFormatter::error($result['message'] ?? 'Gagal mengimpor data PICA.', 422, $result);
    }

    // =========================================================================
    // EMAIL NOTIFICATIONS (Aligned with DocumentSystem best practices)
    // =========================================================================

    /**
     * Cari user PJA untuk notifikasi email.
     */
    public function getPicaPjaUser(?string $pjaId): ?object
    {
        if (!$pjaId) return null;
        return DB::table('area_managers as am')
            ->join('users as u', 'am.user_id', '=', 'u.id')
            ->where('am.id', $pjaId)
            ->select('u.id', 'u.name', 'u.email')
            ->first();
    }

    /**
     * Cari user pembuat dokumen untuk notifikasi email.
     */
    public function getPicaMakerUser(?string $createdBy): ?object
    {
        if (!$createdBy) return null;
        $user = DB::table('users')->where('id', $createdBy)->first();
        if ($user) return $user;
        $userId = DB::table('employees')->where('id', $createdBy)->value('user_id');
        return $userId ? DB::table('users')->where('id', $userId)->first() : null;
    }

    /**
     * Dapatkan daftar email pengguna dengan wewenang CRS reviewer di modul PICA.
     */
    public function getPicaCrsEmails(array $excludeUserIds = []): array
    {
        try {
            $query = DB::table('users as u')
                ->join('aims_user_roles as ur', 'u.id', '=', 'ur.user_id')
                ->join('aims_roles as r', 'ur.role_id', '=', 'r.id')
                ->join('aims_modules as m', 'r.module_id', '=', 'm.id')
                ->where(function ($q) {
                    $q->where('m.slug', 'pica')
                      ->whereIn('r.slug', ['system_admin', 'pica_admin', 'pica_crs_reviewer', 'crs_ohs_reviewer', 'crs_reviewer', 'mi_reviewer', 'env_reviewer']);
                })
                ->where('u.is_active', 1)
                ->whereNull('u.deleted_at')
                ->whereNotNull('u.email');

            if (!empty($excludeUserIds)) {
                $query->whereNotIn('u.id', $excludeUserIds);
            }

            $emails = $query->pluck('u.email')->toArray();

            // Jika kosong, fallback ke role global crs_reviewer / system_admin
            if (empty($emails)) {
                $emails = DB::table('users as u')
                    ->join('aims_user_roles as ur', 'u.id', '=', 'ur.user_id')
                    ->join('aims_roles as r', 'ur.role_id', '=', 'r.id')
                    ->whereIn('r.slug', ['system_admin', 'crs_reviewer', 'crs_ohs_reviewer', 'pica_crs_reviewer'])
                    ->where('u.is_active', 1)
                    ->whereNull('u.deleted_at')
                    ->whereNotNull('u.email')
                    ->when(!empty($excludeUserIds), fn($q) => $q->whereNotIn('u.id', $excludeUserIds))
                    ->pluck('u.email')
                    ->toArray();
            }

            return $this->normalizeEmailRecipients($emails);
        } catch (\Throwable $e) {
            \Log::warning('PICA getPicaCrsEmails failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Kirim notifikasi email PICA otomatis menggunakan sendSimpleEmail (Azure Email Service).
     */
    public function sendPicaNotification(PicaDocument $doc, string $triggerType, array $options = []): void
    {
        try {
            try {
                $doc->loadMissing(['company', 'ccow', 'department', 'section', 'areaLocation', 'pja.user', 'createdBy']);
            } catch (\Throwable) {}

            $identityId     = $doc->identity_id ?? '-';
            $docId          = $doc->id;
            $companyName    = $doc->company?->company_name ?? ($doc->ccow?->company_name ?? ($doc->company_detail ?? '-'));
            $locationName   = $doc->areaLocation?->name ?? ($doc->location_detail ?? '-');
            $pja            = $this->getPicaPjaUser($doc->pja_id);
            $pjaName        = $pja?->name ?? ($doc->pja?->user?->name ?? '-');
            $maker          = $this->getPicaMakerUser($doc->created_by);
            $creatorName    = $maker?->name ?? ($doc->createdBy?->name ?? '-');
            $note           = $options['notes'] ?? ($options['note'] ?? ($options['comment'] ?? null));

            $receivers = [];
            $ccList    = [];
            $subject   = '';
            $headerTitle = '';
            $descText  = '';
            $resolveActionUrl = static function (string $routeName, string $fallbackPath): string {
                try {
                    return route($routeName);
                } catch (\Throwable) {
                    return url($fallbackPath);
                }
            };

            $actionUrl = $resolveActionUrl('pica.active-document', '/pica/active-document');
            $actionText = 'Buka Dokumen PICA';

            switch ($triggerType) {
                case 'submit':
                    $isResubmitCrs = ($doc->status === self::STATUS_ON_REVIEW_CRS);
                    if ($isResubmitCrs) {
                        $receivers = $this->getPicaCrsEmails([$maker?->id]);
                        if ($maker?->email) $ccList[] = $maker->email;
                        $subject     = "AIMS - PICA - Pengajuan Ulang Dokumen Revisi ke CRS [{$identityId}]";
                        $headerTitle = 'Pengajuan Ulang Dokumen PICA ke CRS';
                        $descText    = 'Dokumen PICA revisi telah diajukan kembali dan siap diverifikasi oleh tim CRS Reviewer.';
                        $actionUrl   = $resolveActionUrl('pica.review-crs', '/pica/review-crs');
                        $actionText  = 'Review Dokumen PICA';
                    } else {
                        if ($pja?->email) $receivers[] = $pja->email;
                        $isResubmit = ($options['is_resubmit'] ?? false) || ($doc->requested === self::REQUESTED_RETURN);
                        $subject     = $isResubmit
                            ? "AIMS - PICA - Pengajuan Ulang Dokumen Revisi [{$identityId}]"
                            : "AIMS - PICA - Penugasan Verifikasi Dokumen Baru [{$identityId}]";
                        $headerTitle = $isResubmit ? 'Pengajuan Ulang Dokumen PICA' : 'Penugasan Verifikasi Dokumen PICA';
                        $descText    = $isResubmit
                            ? 'Dokumen PICA telah diperbaiki dan diajukan ulang untuk diverifikasi oleh Penanggung Jawab Area (PJA).'
                            : 'Dokumen PICA baru telah diajukan dan membutuhkan tindakan verifikasi Anda sebagai Penanggung Jawab Area (PJA).';
                        $actionText  = 'Verifikasi PICA';
                    }
                    break;

                case 'approve_pja':
                    $receivers = $this->getPicaCrsEmails([$maker?->id, $pja?->id]);
                    if ($pja?->email) $ccList[] = $pja->email;
                    if ($maker?->email) $ccList[] = $maker->email;
                    $subject     = "AIMS - PICA - Permohonan Verifikasi Dokumen CRS [{$identityId}]";
                    $headerTitle = 'Permohonan Verifikasi CRS Dokumen PICA';
                    $descText    = 'Dokumen PICA telah disetujui oleh PJA dan sekarang menunggu verifikasi akhir dari tim CRS Reviewer.';
                    $actionUrl   = $resolveActionUrl('pica.review-crs', '/pica/review-crs');
                    $actionText  = 'Review Verifikasi CRS';
                    break;

                case 'reject_pja':
                    if ($maker?->email) $receivers[] = $maker->email;
                    $subject     = "AIMS - PICA - Dokumen Dikembalikan oleh PJA [{$identityId}]";
                    $headerTitle = 'Dokumen PICA Dikembalikan oleh PJA';
                    $descText    = 'Dokumen PICA Anda telah ditolak/dikembalikan oleh Penanggung Jawab Area (PJA) untuk dilakukan perbaikan.';
                    $actionUrl   = $resolveActionUrl('pica.return-document', '/pica/return-document');
                    $actionText  = 'Revisi Dokumen PICA';
                    break;

                case 'approve_crs':
                    if ($maker?->email) $receivers[] = $maker->email;
                    if ($pja?->email) $receivers[] = $pja->email;
                    $subject     = "AIMS - PICA - Dokumen Disetujui oleh CRS [{$identityId}]";
                    $headerTitle = 'Dokumen PICA Telah Disetujui oleh CRS';
                    $descText    = 'Dokumen PICA telah diverifikasi dan disetujui oleh tim CRS. Tindakan perbaikan dapat dilanjutkan sesuai target tanggal penyelesaian.';
                    $actionText  = 'Lihat Dokumen PICA';
                    break;

                case 'reject_crs':
                    if ($maker?->email) $receivers[] = $maker->email;
                    $subject     = "AIMS - PICA - Dokumen Dikembalikan oleh CRS [{$identityId}]";
                    $headerTitle = 'Dokumen PICA Dikembalikan oleh CRS';
                    $descText    = 'Dokumen PICA telah dikembalikan oleh tim CRS Reviewer untuk dilakukan evaluasi dan perbaikan ulang.';
                    $actionUrl   = $resolveActionUrl('pica.return-document', '/pica/return-document');
                    $actionText  = 'Revisi Dokumen PICA';
                    break;

                case 'submit_corrective':
                    $receivers = $this->getPicaCrsEmails([$maker?->id, $pja?->id]);
                    if ($pja?->email) $ccList[] = $pja->email;
                    if ($maker?->email) $ccList[] = $maker->email;
                    $subject     = "AIMS - PICA - Pengajuan Verifikasi Tindakan Perbaikan [{$identityId}]";
                    $headerTitle = 'Pengajuan Verifikasi Tindakan Perbaikan PICA';
                    $descText    = 'Tindakan perbaikan beserta berkas bukti lampiran telah diajukan dan membutuhkan verifikasi penutupan dari OHS Evaluator / tim CRS.';
                    $actionUrl   = $resolveActionUrl('pica.review-crs', '/pica/review-crs');
                    $actionText  = 'Verifikasi Tindakan Perbaikan';
                    break;

                case 'close':
                    if ($maker?->email) $receivers[] = $maker->email;
                    $subject     = "AIMS - PICA - Dokumen Telah Diverifikasi & Selesai (Closed) [{$identityId}]";
                    $headerTitle = 'Dokumen PICA Telah Ditutup (Closed)';
                    $descText    = 'Tindakan perbaikan dokumen PICA telah diverifikasi dan dinyatakan selesai (Closed).';
                    $actionText  = 'Buka Dokumen Selesai';
                    break;

                default:
                    return;
            }

            $receivers = $this->normalizeEmailRecipients($receivers);
            $ccList    = $this->normalizeEmailRecipients($ccList);
            $ccList    = array_values(array_diff($ccList, $receivers));

            if (empty($receivers)) {
                \Log::info("PICA Email skipped: No valid recipients for trigger {$triggerType}", ['pica_id' => $docId]);
                return;
            }

            $mailData = [
                'document'         => $doc,
                'subject'          => $subject,
                'header_title'     => $headerTitle,
                'description_text' => $descText,
                'identity_id'      => $identityId,
                'source'           => $doc->source ?? '-',
                'company'          => $companyName,
                'location'         => $locationName,
                'non_compliance'   => $doc->non_compliance ?? '-',
                'root_cause'       => $doc->non_compliance_root_cause ?? '-',
                'corrective_action'=> $doc->corrective_action ?? '-',
                'target_date'      => $doc->target_settlement_date ? $doc->target_settlement_date->format('d M Y') : '-',
                'settlement_date'  => $doc->settlement_date ? $doc->settlement_date->format('d M Y') : null,
                'pja_name'         => $pjaName,
                'creator'          => $creatorName,
                'status'           => $doc->status ?? '-',
                'notes'            => $note,
                'action_url'       => $actionUrl,
                'action_text'      => $actionText,
                'show_buttons'     => true,
            ];

            $viewName = view()->exists('pica::email_templates.pica_notification')
                ? 'pica::email_templates.pica_notification'
                : 'emails.pica';

            $html = view($viewName, $mailData)->render();
            $toRecipients = count($receivers) === 1 ? $receivers[0] : implode(';', $receivers);
            $ccRecipients = !empty($ccList) ? (count($ccList) === 1 ? $ccList[0] : implode(';', $ccList)) : null;

            \Log::info("Dispatching PICA email notification via Azure Email Service [{$triggerType}]", [
                'pica_id'   => $docId,
                'to'        => $toRecipients,
                'cc'        => $ccRecipients,
                'subject'   => $subject,
            ]);

            $this->sendSimpleEmail(
                recipients: $toRecipients,
                subject: $subject,
                body: $html,
                isHtml: true,
                cc: $ccRecipients
            );
        } catch (\Throwable $e) {
            \Log::error("Failed to send PICA email notification [{$triggerType}]: " . $e->getMessage(), [
                'pica_id' => $doc->id ?? null,
                'trace'   => $e->getTraceAsString(),
            ]);
        }
    }
}
