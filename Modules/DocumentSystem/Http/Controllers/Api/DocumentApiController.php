<?php

namespace Modules\DocumentSystem\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\BusinessProcess;
use App\Models\Company;
use App\Models\Department;
use App\Services\UserActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Modules\DocumentSystem\Entities\Document;
use Modules\DocumentSystem\Entities\Attachment;
use Modules\DocumentSystem\Entities\Mapping;
use Modules\DocumentSystem\Entities\Module;
use App\Traits\SendsEmail;
use Modules\DocumentSystem\Services\DocumentSystemService;
use Modules\DocumentSystem\Services\WatermarkService;

class DocumentApiController extends Controller
{
    use SendsEmail;
    /**
     * Get documents list.
     */
    public function index(Request $request)
    {
        $status = $request->input('status');
        $search = $request->query('search');
        $isApproval = $request->boolean('is_approval', false);
        $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
        $userId = $user ? $user->id : null;

        if ($status === '8') {
            $query = Document::with(['company', 'businessProcess.head', 'department.head', 'areaManager.user', 'owner', 'creator', 'category', 'module', 'mapping.category.module', 'attachments'])
                ->where('is_obsolate', true)
                ->orderBy('updated_at', 'desc');
        } else {
            $query = Document::with(['company', 'businessProcess.head', 'department.head', 'areaManager.user', 'owner', 'creator', 'category', 'module', 'mapping.category.module', 'attachments'])
                ->latest();

            if ($status) {
                if (str_contains($status, ',')) {
                    $query->whereIn('status', explode(',', $status));
                } else {
                    $query->where('status', $status);
                }
            }

            $query->where('is_obsolate', false);

            // Filter kepemilikan user:
            // 1. Draft (status 2): hanya boleh dilihat oleh pembuat/pemilik dokumen
            // 2. On Review / On Going (status 1,3,4,6 di luar menu approval): hanya menampilkan dokumen milik pembuat atau reviewer yang diundang
            // Pengecualian: role approval_dc_ims dan admin dapat melihat seluruh draft dan status review
            if ($userId && !$isApproval && $status) {
                $statusArray = str_contains($status, ',') ? explode(',', $status) : [$status];
                $isOngoingOrDraft = collect($statusArray)->every(fn($s) => in_array($s, ['1', '2', '3', '4', '6']));

                if ($isOngoingOrDraft) {
                    $userRoles = $this->getDocumentRoles($userId);

                    // Role approval_dc_ims (dan admin) berwenang meninjau dokumen sehingga
                    // dapat melihat seluruh draft dan seluruh status review, bukan hanya miliknya.
                    $hasReviewRole = in_array('approval_dc_ims', $userRoles)
                        || in_array('super_admin', $userRoles)
                        || in_array('system_admin', $userRoles)
                        || ($user && in_array($user->role, ['super_admin', 'system_admin']));

                    if (!$hasReviewRole) {
                        $isDcRole = in_array('document_control', $userRoles);
                        $userDeptId = $user?->department_id;

                        if ($status === '2') {
                            $query->where(function ($q) use ($userId, $isDcRole, $userDeptId) {
                                $q->where('created_by', $userId)
                                  ->orWhere('user_id', $userId);
                                if ($isDcRole && $userDeptId) {
                                    $q->orWhere('department_id', $userDeptId);
                                }
                            });
                        } else {
                            $query->where(function ($q) use ($user, $userId, $isDcRole, $userDeptId) {
                                $q->where('created_by', $userId)
                                  ->orWhere('user_id', $userId)
                                  ->orWhereHas('invitedPeople', function ($iq) use ($user, $userId) {
                                      $iq->where('user_id', $userId);
                                      if ($user && $user->email) {
                                          $iq->orWhere('email', $user->email);
                                      }
                                  });
                                if ($isDcRole && $userDeptId) {
                                    $q->orWhere('department_id', $userDeptId);
                                }
                            });
                        }
                    }
                }
            }

            // Pada menu Approval (is_approval = true): approver melihat dokumen pending approval,
            // reviewer non-role hanya melihat dokumen yang mengundangnya
            if ($userId && $isApproval) {
                $userRoles = \DB::table('aims_user_roles')
                    ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
                    ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
                    ->where('aims_user_roles.user_id', $userId)
                    ->where('aims_modules.slug', 'document-system')
                    ->pluck('aims_roles.slug')
                    ->toArray();

                $hasApprovalRole = in_array('approval_dc_ims', $userRoles)
                    || in_array('approval_crs', $userRoles)
                    || in_array('approval_pja', $userRoles)
                    || in_array('document_control', $userRoles)
                    || in_array('super_admin', $userRoles)
                    || in_array('system_admin', $userRoles)
                    || ($user && in_array($user->role, ['super_admin', 'system_admin']));

                if (!$hasApprovalRole) {
                    $query->where(function ($q) use ($user, $userId) {
                        $q->whereHas('invitedPeople', function ($iq) use ($user, $userId) {
                            $iq->where('user_id', $userId);
                            if ($user && $user->email) {
                                $iq->orWhere('email', $user->email);
                            }
                        })->orWhere('area_manager_id', $userId);
                    });
                }
            }
        }

        $this->applyDocumentListFilters($query, $request);

        if ($request->has('page') || $request->has('limit') || $request->query('paginate') === 'true') {
            $limit = $request->query('limit', 10);
            $documents = $query->paginate($limit);
            $items = $documents->getCollection();
        } else {
            $documents = $query->get();
            $items = $documents;
        }

        // Raw blob response JSON inflates list payloads (~145 KB/page) and is unused by table UIs.
        $items->each(function ($doc) {
            $doc->makeHidden('uncontrolled_blob_respon');
            $doc->attachments->each->makeHidden('blob_respon');
        });

        return ResponseFormatter::success($documents, 'Documents retrieved successfully');
    }

    private function isNoDocumentNumberModule(?string $moduleId, ?string $mappingId = null): bool
    {
        if ($moduleId) {
            $mod = Module::select('id', 'has_document_number')->find($moduleId);
            if ($mod) {
                return !(bool) $mod->has_document_number;
            }
        }
        if ($mappingId) {
            $mapping = Mapping::with('category.module:id,has_document_number')->find($mappingId);
            if ($mapping?->category?->module) {
                return !(bool) $mapping->category->module->has_document_number;
            }
        }
        return false;
    }

    private function canDirectPublish($user, ?string $userId): bool
    {
        if (!$user || !$userId) {
            return false;
        }
        $userRoles = $this->getDocumentRoles($userId);
        $unscopedAdmin = method_exists($user, 'isScopedByModuleRoles')
            ? ($user->isSystemAdmin() && !$user->isScopedByModuleRoles('document-system'))
            : (empty($userRoles) && in_array($user->role ?? null, ['super_admin', 'system_admin']));

        return in_array('approval_dc_ims', $userRoles)
            || in_array('system_admin', $userRoles)
            || in_array('super_admin', $userRoles)
            || $unscopedAdmin;
    }

    private function enforceNonDocumentationRules(Request $request, $user, ?string $userId, bool $isNoDocNumber, string $requestedStatus)
    {
        if (!$isNoDocNumber) {
            return null;
        }

        if (!$this->canDirectPublish($user, $userId)) {
            return ResponseFormatter::error('Hanya role DC-IMS yang dapat mengunggah dokumen pada modul selain Documentation.', 403);
        }

        if ($request->input('save_type') === 'review' || in_array($requestedStatus, ['1', '3'], true)) {
            return ResponseFormatter::error('Modul ini tidak memerlukan proses review; gunakan Save as Draft atau Approve to Publish.', 422);
        }

        return null;
    }

    private function applyDocumentListFilters($query, Request $request): void
    {
        $search = $request->query('search');
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('document_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('filter_company')) {
            $comp = $request->query('filter_company');
            $query->whereHas('company', function ($q) use ($comp) {
                if (Str::isUuid($comp)) {
                    $selected = Company::find($comp);
                    if ($selected && str_contains($selected->company_name, 'Lahai Coal')) {
                        $q->where('company_name', 'like', '%Lahai Coal%');
                    } else {
                        $q->where('id', $comp);
                    }
                } else {
                    $q->where('company_name', 'like', "%{$comp}%")
                      ->orWhere('document_code', 'like', "%{$comp}%");
                }
            });
        }

        if ($request->filled('filter_business_process')) {
            $bp = $request->query('filter_business_process');
            $query->whereHas('businessProcess', function ($q) use ($bp) {
                if (Str::isUuid($bp)) {
                    $q->where('id', $bp);
                } else {
                    $q->where('name', 'like', "%{$bp}%")
                      ->orWhere('code', 'like', "%{$bp}%")
                      ->orWhere('document_code', 'like', "%{$bp}%");
                }
            });
        }

        if ($request->filled('filter_department')) {
            $dept = $request->query('filter_department');
            $query->whereHas('department', function ($q) use ($dept) {
                if (Str::isUuid($dept)) {
                    $q->where('id', $dept);
                } else {
                    $q->where('name', 'like', "%{$dept}%");
                }
            });
        }

        $pjFilter = trim((string) ($request->query('filter_head_id') ?: $request->query('filter_pic')));
        if ($pjFilter !== '') {
            $this->applyPenanggungJawabFilter($query, $pjFilter);
        }

        if ($request->filled('filter_module')) {
            $mod = (string) $request->query('filter_module');
            $match = fn($q) => $this->applyTaxonomyValueMatch($q, $mod);
            $query->where(function ($sub) use ($match) {
                $sub->whereHas('module', $match)
                    ->orWhere(function ($fallback) use ($match) {
                        $fallback->whereDoesntHave('module')
                                 ->whereHas('mapping.category.module', $match);
                    });
            });
        }

        if ($request->filled('filter_category')) {
            $cat = (string) $request->query('filter_category');
            $match = fn($q) => $this->applyTaxonomyValueMatch($q, $cat);
            $query->where(function ($sub) use ($match) {
                $sub->whereHas('category', $match)
                    ->orWhere(function ($fallback) use ($match) {
                        $fallback->whereDoesntHave('category')
                                 ->whereHas('mapping.category', $match);
                    });
            });
        }

        if ($request->filled('filter_mapping')) {
            $map = (string) $request->query('filter_mapping');
            $query->whereHas('mapping', fn($q) => $this->applyTaxonomyValueMatch($q, $map));
        }

        if ($request->filled('filter_document_level')) {
            $query->where('document_level', 'like', '%' . $request->query('filter_document_level') . '%');
        }

        if ($request->filled('filter_document_number')) {
            $query->where('document_number', 'like', '%' . $request->query('filter_document_number') . '%');
        }

        if ($request->filled('filter_title')) {
            $query->where('title', 'like', '%' . $request->query('filter_title') . '%');
        }

        if ($request->filled('filter_status')) {
            $fStatus = (string) $request->query('filter_status');
            if (str_contains($fStatus, ',')) {
                $query->whereIn('status', explode(',', $fStatus));
            } else {
                $query->where('status', $fStatus);
            }
        }
    }

    private function applyTaxonomyValueMatch($query, string $value): void
    {
        $value = trim($value);
        if (Str::isUuid($value)) {
            $query->where('id', $value);
            return;
        }

        $query->where(function ($sub) use ($value) {
            $sub->where('name', 'like', "%{$value}%")
                ->orWhere('index', 'like', "%{$value}%");

            $cleanIndex = rtrim($value, ". \t");
            if ($cleanIndex !== '' && $cleanIndex !== $value && preg_match('/^[\d.]+$/', $cleanIndex)) {
                $sub->orWhere('index', 'like', "%{$cleanIndex}%");
            }

            // Match combined UI labels like "6.2.4. GFO" or "6.2.4 GFO" in both MySQL and SQLite.
            if (preg_match('/^([\d.]+)\.?\s+(.+)$/', $value, $m)) {
                $idxPart = rtrim($m[1], '.');
                $namePart = trim($m[2]);
                $sub->orWhere(function ($pair) use ($idxPart, $namePart) {
                    $pair->where('index', 'like', "%{$idxPart}%")
                         ->where('name', 'like', "%{$namePart}%");
                });
            }
        });
    }

    private function applyPenanggungJawabFilter($query, string $keyword): void
    {
        // Match the displayed PJ priority so searching an overridden fallback never returns unrelated rows.
        $query->where(function ($sub) use ($keyword) {
            $sub->whereHas('areaManager.user', function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%");
            })->orWhere(function ($q) use ($keyword) {
                $q->whereDoesntHave('areaManager.user')
                  ->whereHas('businessProcess.head', function ($hq) use ($keyword) {
                      $hq->where('name', 'like', "%{$keyword}%");
                  });
            })->orWhere(function ($q) use ($keyword) {
                $q->whereDoesntHave('areaManager.user')
                  ->whereDoesntHave('businessProcess.head')
                  ->whereHas('department.head', function ($hq) use ($keyword) {
                      $hq->where('name', 'like', "%{$keyword}%");
                  });
            })->orWhere(function ($q) use ($keyword) {
                $q->whereDoesntHave('areaManager.user')
                  ->whereDoesntHave('businessProcess.head')
                  ->whereDoesntHave('department.head')
                  ->whereHas('owner', function ($oq) use ($keyword) {
                      $oq->where('name', 'like', "%{$keyword}%");
                  });
            });
        });
    }

    private function resolvePenanggungJawabName(Document $doc): string
    {
        return $doc->areaManager?->user?->name
            ?: $doc->businessProcess?->head?->name
            ?: $doc->department?->head?->name
            ?: $doc->owner?->name
            ?: '-';
    }

    private function resolveAreaManagerId(?string $rawId): ?string
    {
        if (empty($rawId)) {
            return null;
        }
        if (\App\Models\AreaManager::where('id', $rawId)->exists()) {
            return $rawId;
        }
        if (\App\Models\User::where('id', $rawId)->exists()) {
            return \App\Models\AreaManager::firstOrCreate(['user_id' => $rawId])->id;
        }
        return $rawId;
    }

    private function notifyDirectPublish(Document $doc): void
    {
        try {
            $doc->load(['invitedPeople.user']);
            $emails = $doc->invitedPeople
                ->map(fn($p) => strtolower(trim((string) ($p->email ?: $p->user?->email))))
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (empty($emails)) {
                return;
            }

            $html = view('documentsystem::email_templates.document_system_review', [
                'document'     => $doc,
                'title'        => $doc->title,
                'pic'          => optional(\App\Models\User::find($doc->user_id))->name ?? '-',
                'action_url'   => route('doc.active.detail', $doc->id),
                'show_buttons' => false,
            ])->render();

            $this->sendEmailAuto(
                recipients: implode(';', $emails),
                subject: 'AIMS - Dokumen Diterbitkan (Published) - ' . $doc->title,
                body: $html
            );
        } catch (\Throwable $e) {
            \Log::warning('Direct publish notification failed: ' . $e->getMessage());
        }
    }

    /**
     * Store a newly created safety document.
     */
    public function store(Request $request)
    {
        $isNoDocNumber = $this->isNoDocumentNumberModule(
            $request->input('module_id'),
            $request->input('mapping_id')
        );

        $validator = Validator::make($request->all(), [
            'title'          => 'required|string|max:255',
            'document_level' => ($isNoDocNumber ? 'nullable' : 'required') . '|string|max:50',
            'company_id'     => 'required',
            'files'          => 'nullable|array',
            'files.*'        => 'file|max:51200|mimes:pdf,docx,xlsx,png,jpg,jpeg',
        ], [
            'title.required'          => 'Judul dokumen wajib diisi.',
            'document_level.required' => 'Document level wajib dipilih.',
            'company_id.required'     => 'Perusahaan wajib dipilih.',
            'files.*.file'            => 'Berkas lampiran yang diunggah tidak valid.',
            'files.*.max'             => 'Ukuran setiap berkas lampiran tidak boleh melebihi 50 MB.',
            'files.*.mimes'           => 'Format berkas lampiran harus berupa PDF, DOCX, XLSX, PNG, atau JPG.',
        ]);

        if ($validator->fails()) {
            return ResponseFormatter::error($validator->errors(), 422);
        }

        $user = $request->user() ?? auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
        $userId = $user ? $user->id : null;
        $requestedStatus = (string) $request->input('status', '2');

        if ($nonDocError = $this->enforceNonDocumentationRules($request, $user, $userId, $isNoDocNumber, $requestedStatus)) {
            return $nonDocError;
        }

        if ($requestedStatus === '5' && !$this->canDirectPublish($user, $userId)) {
            return ResponseFormatter::error('Anda tidak memiliki wewenang untuk mem-publish dokumen secara langsung.', 403);
        }

        // Jika diajukan untuk review (status 1 atau 3) atau langsung publish (status 5), berkas lampiran wajib diunggah
        if (in_array($requestedStatus, ['1', '3', '5']) && !$request->hasFile('files')) {
            return ResponseFormatter::error([
                'files' => ['Berkas dokumen / lampiran utama wajib diunggah sebelum mengajukan atau mempublikasikan dokumen.']
            ], 422);
        }

        $companyId         = $request->input('company_id');
        $businessProcessId = $isNoDocNumber ? null : ($request->input('business_process_id') ?: $request->input('department_id'));
        $departmentId      = $request->input('department_id');
        $level             = $isNoDocNumber ? null : $request->input('document_level');

        $comp = Company::find($companyId);
        $companyCode = $this->getCompanyCode($companyId);

        $bp = $businessProcessId ? BusinessProcess::find($businessProcessId) : null;
        $deptCode = $businessProcessId ? $this->getDepartmentCode($businessProcessId) : '';

        if ($isNoDocNumber) {
            $prefix = null;
            $docNumber = $request->filled('document_number') ? trim((string) $request->input('document_number')) : null;
            $resolvedSopNum = null;
        } else {
            [$prefix, $docNumber, $resolvedSopNum] = $this->resolveDocumentNumbering($level, $companyCode, $deptCode, $request);
        }

        \Log::info('Auth check in DocumentApiController@store:', [
            'request_user' => $request->user() ? $request->user()->id : null,
            'auth_user' => auth()->user() ? auth()->user()->id : null,
            'auth_admin' => auth('admin')->user() ? auth('admin')->user()->id : null,
            'auth_web' => auth('web')->user() ? auth('web')->user()->id : null,
            'userId_resolved' => $userId,
        ]);

        $existingMaxRev = !empty($docNumber)
            ? Document::where('document_number', $docNumber)->max(DB::raw('CAST(revision AS UNSIGNED)'))
            : null;

        $inputRevision = $request->input('revision');
        if ($inputRevision !== null && $inputRevision !== '') {
            $revision = (string) $inputRevision;
        } elseif ($existingMaxRev !== null) {
            $revision = (string) ($existingMaxRev + 1);
        } else {
            $revision = '0';
        }

        $duplicateDoc = !empty($docNumber) ? $this->findDuplicateDocumentNumber($docNumber, $revision) : null;

        if ($duplicateDoc) {
            $field = ($level === 'WIN') ? 'sop_add_win' : (($level === 'FORM' || $level === 'F') ? 'sop_add_form' : 'sop_number');
            return ResponseFormatter::error([
                $field => ["Nomor dokumen '{$docNumber}' Rev {$duplicateDoc->revision} sudah ada di sistem. Silakan gunakan revisi berikutnya."],
                'document_number' => ["Nomor dokumen '{$docNumber}' dengan revisi yang sama sudah terdaftar."],
            ], 422);
        }

        // Nomor yang sudah dipakai hanya boleh dilanjutkan dengan revisi yang lebih baru.
        // Mencegah pembuatan "Rev 0" kedua lewat form dokumen baru.
        if ($existingMaxRev !== null && $this->normalizeRevision($revision) <= (float) $existingMaxRev) {
            $field = ($level === 'WIN') ? 'sop_add_win' : (($level === 'FORM' || $level === 'F') ? 'sop_add_form' : 'sop_number');
            $nextRevision = (int) floor((float) $existingMaxRev) + 1;
            return ResponseFormatter::error([
                $field => ["Nomor dokumen '{$docNumber}' sudah dipakai sampai Rev {$existingMaxRev}. Gunakan revisi {$nextRevision} atau lebih baru, atau pakai nomor dokumen lain."],
                'document_number' => ["Nomor dokumen '{$docNumber}' sudah terdaftar pada revisi lain."],
            ], 422);
        }

        $latestPreviousDoc = !empty($docNumber) ? Document::where('document_number', $docNumber)->latest()->first() : null;
        $relatedDocId = $request->input('related_document_id') ?: ($latestPreviousDoc ? $latestPreviousDoc->id : null);

        DB::beginTransaction();
        try {
            $doc = Document::create([
                'title' => $request->title,
                'document_level' => $level,
                'description' => $request->description,
                'prefix_code'         => $prefix,
                'document_number'     => $docNumber,
                'sop_number'          => $resolvedSopNum,
                'sop_add_win'         => $request->input('sop_add_win'),
                'sop_add_form'        => $request->input('sop_add_form'),
                'parent_document'     => $request->input('parent_document'),
                'company_id'          => $companyId,
                'business_process_id' => $businessProcessId,
                'department_id'       => $departmentId,
                'area_manager_id'     => $this->resolveAreaManagerId($request->input('area_manager_id')),
                'user_id'             => $userId,
                'created_by'          => $userId,
                'module_id' => $request->input('module_id'),
                'category_id' => $request->input('category_id'),
                'mapping_id' => $request->input('mapping_id'),
                'upload_type' => $request->input('upload_type'),
                'status' => $requestedStatus, // 2 = Draft, 1 = Waiting Review, 5 = Direct Publish
                'approved_by_dc_ims' => $requestedStatus === '5' ? $userId : null,
                'approved_at_dc_ims' => $requestedStatus === '5' ? now() : null,
                'revision' => $revision,
                'related_document_id' => $relatedDocId,
                'is_obsolate' => false,
                'doc_created' => $request->input('doc_created', now()),
            ]);

            $createActivityId = (string) Str::uuid();
            $statusLabel = match ((string) $doc->status) {
                '2' => 'sebagai Draft',
                '5' => 'dan langsung dipublikasikan (tanpa alur approval)',
                default => 'dan diajukan untuk Review',
            };
            DB::table('document_system_activities')->insert([
                'id'          => $createActivityId,
                'document_id' => $doc->id,
                'user_id'     => $userId,
                'activity'    => "Membuat dokumen baru '{$doc->title}' ({$doc->document_number} Rev {$doc->revision}) {$statusLabel}",
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            // Save invited emails
            if ($request->has('invited_emails')) {
                $rawEmails = $request->input('invited_emails', []);
                $invitedEmails = array_values(array_unique(array_filter(array_map(function ($e) {
                    return is_string($e) ? strtolower(trim($e)) : $e;
                }, $rawEmails))));

                foreach ($invitedEmails as $email) {
                    if (! empty($email)) {
                        $resolvedEmail = $email;
                        $invitedUserId = null;

                        // Try resolving from AreaManager
                        $mgr = \App\Models\AreaManager::with('user')->find($email);
                        if ($mgr && $mgr->user) {
                            $resolvedEmail = $mgr->user->email;
                            $invitedUserId = $mgr->user_id;
                        } else {
                            // Try resolving from User
                            $usr = \App\Models\User::find($email) ?? \App\Models\User::where('email', $email)->first();
                            if ($usr) {
                                $resolvedEmail = $usr->email;
                                $invitedUserId = $usr->id;
                            }
                        }

                        $alreadySaved = DB::table('document_system_invited_people')
                            ->where('document_id', $doc->id)
                            ->where('email', $resolvedEmail)
                            ->exists();

                        if (!$alreadySaved) {
                            DB::table('document_system_invited_people')->insert([
                                'id' => Str::uuid()->toString(),
                                'document_id' => $doc->id,
                                'user_id' => $invitedUserId,
                                'email' => $resolvedEmail,
                                'status' => 0, // Pending
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }

            // Save uploaded files attachment
            if ($request->hasFile('files')) {
                $service = app(DocumentSystemService::class);
                $uploadPath = $service->buildUploadPath($request->input('mapping_id'));
                foreach ($request->file('files') as $file) {
                    $uploadResult = $service->uploadAttachment($file, $uploadPath);
                    if ($uploadResult) {
                        Attachment::create([
                            'document_id' => $doc->id,
                            'file_name' => $file->getClientOriginalName(),
                            'file_type' => strtolower($file->getClientOriginalExtension()),
                            'file_size' => $file->getSize(),
                            'path' => $uploadResult['fileBlobPathName'],
                            'blob_url' => $uploadResult['fileBlobUrl'],
                            'blob_respon' => json_encode($uploadResult['blobResponse']),
                            'status' => 1,
                        ]);

                        $fileActId = (string) Str::uuid();
                        DB::table('document_system_activities')->insert([
                            'id'          => $fileActId,
                            'document_id' => $doc->id,
                            'user_id'     => $userId,
                            'activity'    => "Menambahkan berkas lampiran: '{$file->getClientOriginalName()}'",
                            'created_at'  => now(),
                            'updated_at'  => now(),
                        ]);

                        DB::table('document_system_activities_attachments')->insert([
                            'id'            => (string) Str::uuid(),
                            'activity_id'   => $fileActId,
                            'name'          => $file->getClientOriginalName(),
                            'file_type'     => strtolower($file->getClientOriginalExtension()),
                            'file_size'     => $file->getSize(),
                            'path'          => $uploadResult['fileBlobPathName'],
                            'blob_url'      => $uploadResult['fileBlobUrl'],
                            'blob_response' => json_encode($uploadResult['blobResponse'] ?? []),
                            'created_at'    => now(),
                            'updated_at'    => now(),
                        ]);
                    }
                }
            }

            // Notify reviewers when submitted for review (status = 1 or 3)
            if (in_array((string)$doc->status, ['1', '3'])) {
                $doc->load([
                    'mapping.category.module',
                    'invitedPeople.user',
                    'owner',
                    'creator',
                    'businessProcess.head.user',
                    'businessProcess.user',
                ]);

                // Penerima "To" hanya user aktif dengan role approval_dc_ims pada modul document-system.
                $dcImsEmails = $this->getApprovalDcImsEmails([
                    $doc->user_id,
                    $doc->created_by,
                    $user?->id,
                ]);
                $receivers = implode(';', $dcImsEmails);

                // CC: daftar Mengetahui + penanggung jawab Bisnis Proses (jika ada)
                $cc = $this->getSubmitReviewCcEmails($doc, $dcImsEmails);

                \Log::info('Document submit-for-review recipients', [
                    'document_id' => $doc->id,
                    'to'          => $dcImsEmails,
                    'cc'          => $cc,
                ]);

                if ($receivers) {
                    $html = view('documentsystem::email_templates.document_system_review', [
                        'document'     => $doc,
                        'title'        => $doc->title,
                        'pic'          => optional(\App\Models\User::find($doc->user_id))->name ?? '-',
                        'action_url'   => route('doc.active.detail', $doc->id),
                        'show_buttons' => true,
                    ])->render();

                    $this->sendEmailAuto(
                        recipients: $receivers,
                        subject: 'AIMS - Dokumen Submitted for Review - ' . $doc->title,
                        body: $html,
                        cc: $cc ?: null
                    );
                }
            }

            if ((string) $doc->status === '5') {
                try {
                    app(DocumentSystemService::class)->renameToBlobFinal($doc);
                } catch (\Throwable $e) {
                    \Log::error('Failed to rename blobs to FINAL_ on direct publish: ' . $e->getMessage());
                }
                $this->notifyDirectPublish($doc);
            }

            DB::commit();

            UserActivityLogService::log(
                module: 'document_system',
                action: 'create',
                resource: 'Document',
                resourceId: $doc->id,
                description: "Membuat dokumen baru '{$doc->document_number} - {$doc->title}'",
                newData: $doc->toArray(),
                request: $request,
            );

            return ResponseFormatter::success($doc, 'Document created successfully');
        } catch (\Throwable $e) {
            DB::rollBack();

            return ResponseFormatter::error('Failed to create document: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update an existing safety document.
     */
    public function update(Request $request, $id)
    {
        $doc = Document::findOrFail($id);

        $user = $request->user() ?? auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
        $userId = $user ? $user->id : null;
        $userRoles = $userId ? $this->getDocumentRoles($userId) : [];
        $unscopedAdmin = method_exists($user, 'isScopedByModuleRoles')
            ? ($user->isSystemAdmin() && !$user->isScopedByModuleRoles('document-system'))
            : (empty($userRoles) && in_array($user?->role ?? null, ['super_admin', 'system_admin']));
        $isSuperAdmin = in_array('super_admin', $userRoles) || in_array('system_admin', $userRoles) || $unscopedAdmin;
        $isCreator = $userId && ($userId === $doc->user_id || $userId === $doc->created_by);
        $userDeptId = $user?->department_id ?: $user?->employee?->department_id;
        $isSameDeptDc = in_array('document_control', $userRoles) && (
            empty($doc->department_id) ||
            (!empty($userDeptId) && $userDeptId === $doc->department_id)
        );
        $isDcIms = in_array('approval_dc_ims', $userRoles);

        if (in_array((string) $doc->status, ['1', '3']) && !$isDcIms && !$isSuperAdmin) {
            return ResponseFormatter::error('Dokumen sedang dalam tahap review dan tidak dapat diedit sebelum disetujui atau dikembalikan oleh Approval DC IMS.', 403);
        }

        if (!$isCreator && !$isSuperAdmin && !$isSameDeptDc && !$isDcIms) {
            return ResponseFormatter::error('Anda tidak memiliki wewenang untuk mengedit dokumen ini.', 403);
        }

        $isNoDocNumber = $this->isNoDocumentNumberModule(
            $request->input('module_id', $doc->module_id),
            $request->input('mapping_id', $doc->mapping_id)
        );

        $validator = Validator::make($request->all(), [
            'title'          => 'required|string|max:255',
            'document_level' => ($isNoDocNumber ? 'nullable' : 'required') . '|string|max:50',
            'company_id'     => 'required',
            'files'          => 'nullable|array',
            'files.*'        => 'file|max:51200|mimes:pdf,docx,xlsx,png,jpg,jpeg',
        ], [
            'title.required'          => 'Judul dokumen wajib diisi.',
            'document_level.required' => 'Document level wajib dipilih.',
            'company_id.required'     => 'Perusahaan wajib dipilih.',
            'files.*.file'            => 'Berkas lampiran yang diunggah tidak valid.',
            'files.*.max'             => 'Ukuran setiap berkas lampiran tidak boleh melebihi 50 MB.',
            'files.*.mimes'           => 'Format berkas lampiran harus berupa PDF, DOCX, XLSX, PNG, atau JPG.',
        ]);

        if ($validator->fails()) {
            return ResponseFormatter::error($validator->errors(), 422);
        }

        $requestedStatus = (string) $request->input('status', $doc->status);

        if ($nonDocError = $this->enforceNonDocumentationRules($request, $user, $userId, $isNoDocNumber, $requestedStatus)) {
            return $nonDocError;
        }

        if ($requestedStatus === '5' && (string) $doc->status !== '5' && !$this->canDirectPublish($user, $userId)) {
            return ResponseFormatter::error('Anda tidak memiliki wewenang untuk mem-publish dokumen secara langsung.', 403);
        }

        // Jika diajukan untuk review atau langsung publish, harus ada lampiran yang diunggah atau yang sudah ada sebelumnya
        if (in_array($requestedStatus, ['1', '3', '5']) && !$request->hasFile('files') && $doc->attachments()->count() === 0) {
            return ResponseFormatter::error([
                'files' => ['Berkas dokumen / lampiran utama wajib diunggah sebelum mengajukan atau mempublikasikan dokumen.']
            ], 422);
        }

        $companyId         = $request->input('company_id');
        $businessProcessId = $isNoDocNumber ? null : ($request->input('business_process_id') ?: ($request->has('business_process_id') ? null : $doc->business_process_id));
        $departmentId      = $request->input('department_id') ?: ($request->has('department_id') ? null : $doc->department_id);
        $level             = $isNoDocNumber ? null : $request->input('document_level');

        $comp = Company::find($companyId);
        $companyCode = $this->getCompanyCode($companyId);

        $bp = $businessProcessId ? BusinessProcess::find($businessProcessId) : null;
        $deptCode = $businessProcessId ? $this->getDepartmentCode($businessProcessId) : '';

        if ($isNoDocNumber) {
            $prefix = null;
            $docNumber = $request->filled('document_number') ? trim((string) $request->input('document_number')) : null;
            $resolvedSopNum = null;
        } else {
            [$prefix, $docNumber, $resolvedSopNum] = $this->resolveDocumentNumbering($level, $companyCode, $deptCode, $request);

            // Data legacy kadang belum punya sop_number sehingga nomor hasil resolve
            // tidak lengkap (mis. "MAC-MTN-"). Jangan sampai menimpa nomor yang tersimpan.
            if ((!$docNumber || str_ends_with($docNumber, '-')) && $doc->document_number) {
                $docNumber = $doc->document_number;
            }
        }

        $revisionForCheck = $request->filled('revision')
            ? (string) $request->input('revision')
            : (string) $doc->revision;

        $numberChanged = (string) $docNumber !== (string) $doc->document_number;
        $revisionChanged = $this->normalizeRevision($revisionForCheck) !== $this->normalizeRevision($doc->revision);

        $duplicateDoc = null;
        if (!empty($docNumber) && ($numberChanged || $revisionChanged)) {
            $duplicateDoc = $this->findDuplicateDocumentNumber($docNumber, $revisionForCheck, $doc->id);
        }

        if ($duplicateDoc) {
            $field = ($level === 'WIN') ? 'sop_add_win' : (($level === 'FORM' || $level === 'F') ? 'sop_add_form' : 'sop_number');
            return ResponseFormatter::error([
                $field => ["Nomor dokumen '{$docNumber}' Rev {$duplicateDoc->revision} sudah digunakan oleh dokumen lain. Silakan gunakan nomor/revisi lain."],
                'document_number' => ["Nomor dokumen '{$docNumber}' dengan revisi yang sama sudah terdaftar."],
            ], 422);
        }

        $user = $request->user() ?? auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
        $userId = $user ? $user->id : null;

        DB::beginTransaction();
        try {
            $oldData = $doc->toArray();
            $updatePayload = [
                'title' => $request->title,
                'document_level' => $level,
                'description' => $request->description,
                'prefix_code' => $prefix,
                'document_number' => $docNumber,
                'sop_number' => $resolvedSopNum,
                'sop_add_win' => $request->input('sop_add_win'),
                'sop_add_form' => $request->input('sop_add_form'),
                'parent_document'     => $request->input('parent_document'),
                'company_id'          => $companyId,
                'business_process_id' => $businessProcessId,
                'department_id'       => $departmentId,
                'area_manager_id'     => $this->resolveAreaManagerId($request->input('area_manager_id')),
                'user_id' => $doc->user_id ?? $userId,
                'created_by' => $doc->created_by ?? $userId,
                'module_id' => $request->input('module_id'),
                'category_id' => $request->input('category_id'),
                'mapping_id' => $request->input('mapping_id'),
                'upload_type' => $request->input('upload_type'),
                'status' => $requestedStatus,
                'doc_created' => $request->input('doc_created', $doc->doc_created),
            ];

            if ($requestedStatus === '5' && (string) $doc->status !== '5') {
                $updatePayload['approved_by_dc_ims'] = $userId;
                $updatePayload['approved_at_dc_ims'] = now();
            }

            if ($request->filled('revision')) {
                $updatePayload['revision'] = (string) $request->input('revision');
            }

            $doc->update($updatePayload);

            // Save invited reviewers
            if ($request->has('invited_emails') || $request->has('has_invited_emails')) {
                DB::table('document_system_invited_people')->where('document_id', $doc->id)->delete();
                $rawEmails = $request->input('invited_emails', []);
                $invitedEmails = array_values(array_unique(array_filter(array_map(function ($e) {
                    return is_string($e) ? strtolower(trim($e)) : $e;
                }, $rawEmails))));

                foreach ($invitedEmails as $email) {
                    if (! empty($email)) {
                        $resolvedEmail = $email;
                        $invitedUserId = null;

                        // Try resolving from AreaManager
                        $mgr = \App\Models\AreaManager::with('user')->find($email);
                        if ($mgr && $mgr->user) {
                            $resolvedEmail = $mgr->user->email;
                            $invitedUserId = $mgr->user_id;
                        } else {
                            // Try resolving from User
                            $usr = \App\Models\User::find($email) ?? \App\Models\User::where('email', $email)->first();
                            if ($usr) {
                                $resolvedEmail = $usr->email;
                                $invitedUserId = $usr->id;
                            }
                        }

                        $alreadySaved = DB::table('document_system_invited_people')
                            ->where('document_id', $doc->id)
                            ->where('email', $resolvedEmail)
                            ->exists();

                        if (!$alreadySaved) {
                            DB::table('document_system_invited_people')->insert([
                                'id' => Str::uuid()->toString(),
                                'document_id' => $doc->id,
                                'user_id' => $invitedUserId,
                                'email' => $resolvedEmail,
                                'status' => 0, // Pending
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }

            // Save uploaded files attachment
            if ($request->hasFile('files')) {
                $service = app(DocumentSystemService::class);
                $mappingId = $request->input('mapping_id') ?? $doc->mapping_id;
                $uploadPath = $service->buildUploadPath($mappingId);
                foreach ($request->file('files') as $file) {
                    $uploadResult = $service->uploadAttachment($file, $uploadPath);
                    if ($uploadResult) {
                        Attachment::create([
                            'document_id' => $doc->id,
                            'file_name' => $file->getClientOriginalName(),
                            'file_type' => strtolower($file->getClientOriginalExtension()),
                            'file_size' => $file->getSize(),
                            'path' => $uploadResult['fileBlobPathName'],
                            'blob_url' => $uploadResult['fileBlobUrl'],
                            'blob_respon' => json_encode($uploadResult['blobResponse']),
                            'status' => 1,
                        ]);

                        $fileActId = (string) Str::uuid();
                        DB::table('document_system_activities')->insert([
                            'id'          => $fileActId,
                            'document_id' => $doc->id,
                            'user_id'     => $userId,
                            'activity'    => "Menambahkan berkas lampiran: '{$file->getClientOriginalName()}'",
                            'created_at'  => now(),
                            'updated_at'  => now(),
                        ]);

                        DB::table('document_system_activities_attachments')->insert([
                            'id'            => (string) Str::uuid(),
                            'activity_id'   => $fileActId,
                            'name'          => $file->getClientOriginalName(),
                            'file_type'     => strtolower($file->getClientOriginalExtension()),
                            'file_size'     => $file->getSize(),
                            'path'          => $uploadResult['fileBlobPathName'],
                            'blob_url'      => $uploadResult['fileBlobUrl'],
                            'blob_response' => json_encode($uploadResult['blobResponse'] ?? []),
                            'created_at'    => now(),
                            'updated_at'    => now(),
                        ]);
                    }
                }
            }

            // Notify reviewers when submitted for review (status = 1 or 3)
            if (in_array((string)$doc->status, ['1', '3'])) {
                $doc->load([
                    'mapping.category.module',
                    'invitedPeople.user',
                    'owner',
                    'creator',
                    'businessProcess.head.user',
                    'businessProcess.user',
                ]);

                // Penerima "To" hanya user aktif dengan role approval_dc_ims pada modul document-system.
                $dcImsEmails = $this->getApprovalDcImsEmails([
                    $doc->user_id,
                    $doc->created_by,
                    $user?->id,
                ]);
                $receivers = implode(';', $dcImsEmails);

                // CC: daftar Mengetahui + penanggung jawab Bisnis Proses (jika ada)
                $cc = $this->getSubmitReviewCcEmails($doc, $dcImsEmails);

                \Log::info('Document submit-for-review recipients (update)', [
                    'document_id' => $doc->id,
                    'to'          => $dcImsEmails,
                    'cc'          => $cc,
                ]);

                if ($receivers) {
                    $html = view('documentsystem::email_templates.document_system_review', [
                        'document'     => $doc,
                        'title'        => $doc->title,
                        'pic'          => optional(\App\Models\User::find($doc->user_id))->name ?? '-',
                        'action_url'   => route('doc.active.detail', $doc->id),
                        'show_buttons' => true,
                    ])->render();
                    
                    $this->sendEmailAuto(
                        recipients: $receivers,
                        subject: 'AIMS - Dokumen Submitted for Review - ' . $doc->title,
                        body: $html,
                        cc: $cc ?: null
                    );
                }
            }

            if ((string) $doc->status === '5') {
                try {
                    app(DocumentSystemService::class)->renameToBlobFinal($doc);
                } catch (\Throwable $e) {
                    \Log::error('Failed to rename blobs to FINAL_ on direct publish: ' . $e->getMessage());
                }
                $this->notifyDirectPublish($doc);
            }

            DB::commit();

            UserActivityLogService::log(
                module: 'document_system',
                action: 'update',
                resource: 'Document',
                resourceId: $doc->id,
                description: "Memperbarui dokumen '{$doc->document_number} - {$doc->title}'",
                oldData: $oldData,
                newData: $doc->fresh()->toArray(),
                request: $request,
            );

            return ResponseFormatter::success($doc, 'Document updated successfully');
        } catch (\Throwable $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Update document failed: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return ResponseFormatter::error('Failed to update document: ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ' on line ' . $e->getLine(), 500);
        }
    }

    /**
     * Buat revisi baru dari dokumen yang sudah obsolete.
     * POST /api/document-system/documents/{id}/revise-from-obsolete
     */
    public function reviseFromObsolete(string $id)
    {
        $document = Document::findOrFail($id);

        if (!$document->is_obsolate) {
            return ResponseFormatter::error('Dokumen ini bukan obsolete, gunakan alur revisi normal.', 422);
        }

        $user = auth()->user() ?? auth('admin')->user();
        $userId = (string) ($user?->id ?? '');
        $userRoles = $userId ? $this->getDocumentRoles($userId) : [];
        $unscopedAdmin = method_exists($user, 'isScopedByModuleRoles')
            ? ($user->isSystemAdmin() && !$user->isScopedByModuleRoles('document-system'))
            : (empty($userRoles) && in_array($user?->role ?? null, ['super_admin', 'system_admin']));
        $isSuperAdmin = in_array('super_admin', $userRoles) || in_array('system_admin', $userRoles) || $unscopedAdmin;
        $isCreator = $user && ($user->id === $document->user_id || $user->id === $document->created_by);
        $userDeptId = $user?->department_id ?: $user?->employee?->department_id;
        $isSameDeptDc = in_array('document_control', $userRoles) && (
            empty($document->department_id) ||
            (!empty($userDeptId) && $userDeptId === $document->department_id)
        );
        $isDcIms = in_array('approval_dc_ims', $userRoles);
        $canRevise = $isCreator || $isSuperAdmin || $isSameDeptDc || $isDcIms;

        if (!$canRevise) {
            return ResponseFormatter::error('Hanya pembuat dokumen (creator), Document Control satu departemen, atau admin yang dapat membuat revisi dokumen.', 403);
        }

        try {
            DB::beginTransaction();

            $service = new DocumentSystemService();
            $newDoc = $service->replicateFromObsolete($document);

            DB::table('document_system_activities')->insert([
                'id'          => Str::uuid(),
                'document_id' => $newDoc->id,
                'user_id'     => auth()->id() ?? auth('admin')->id(),
                'activity'    => "Revisi baru (Rev {$newDoc->revision}) dibuat dari dokumen obsolete Rev {$document->revision}.",
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            UserActivityLogService::log(
                module: 'document_system',
                action: 'create',
                resource: 'Document',
                resourceId: $newDoc->id,
                description: "Membuat revisi baru Rev {$newDoc->revision} dari dokumen obsolete '{$document->document_number}'",
                newData: $newDoc->toArray(),
            );

            if ((string) $doc->status === '5') {
                try {
                    app(DocumentSystemService::class)->renameToBlobFinal($doc);
                } catch (\Throwable $e) {
                    \Log::error('Failed to rename blobs to FINAL_ on direct publish: ' . $e->getMessage());
                }
                $this->notifyDirectPublish($doc);
            }

            DB::commit();

            return ResponseFormatter::success($newDoc, "Revisi baru Rev {$newDoc->revision} berhasil dibuat sebagai Draft.");
        } catch (\RuntimeException $e) {
            DB::rollBack();
            return ResponseFormatter::error($e->getMessage(), 422);
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseFormatter::error('Gagal membuat revisi: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Memperbarui nomor revisi dokumen secara manual (DC/Admin).
     * POST /api/document-system/documents/{id}/set-revision
     */
    public function setRevision(Request $request, string $id)
    {
        $request->validate([
            'revision' => 'required',
        ]);

        $user = auth()->user() ?? auth('admin')->user();
        $userRoles = $user ? $this->getDocumentRoles($user->id) : [];
        $isSuper = $user && in_array($user->role, ['super_admin', 'system_admin']);
        $isDc = in_array('document_control', $userRoles) || in_array('approval_dc_ims', $userRoles);

        if (!$isSuper && !$isDc) {
            return ResponseFormatter::error('Hanya Document Control atau Admin yang berwenang mengubah nomor revisi.', 403);
        }

        $doc = Document::findOrFail($id);
        $oldRev = $doc->revision;
        $newRev = (string) $request->input('revision');

        $doc->update([
            'revision' => $newRev,
        ]);

        UserActivityLogService::log(
            module: 'document_system',
            action: 'update',
            resource: 'Document',
            resourceId: (string) $doc->id,
            description: "Mengubah revisi dokumen '{$doc->title}' ({$doc->document_number}) dari Rev {$oldRev} menjadi Rev {$newRev}",
            request: $request,
        );

        return ResponseFormatter::success($doc, "Nomor revisi dokumen berhasil diperbarui menjadi Rev {$newRev}.");
    }

    /**
     * Fetch active SOPs.
     * Dapat disesuaikan berdasarkan company, department/business process, serta mapping_id / category_id / module_id.
     */
    public function getActiveSops(Request $request)
    {
        $query = Document::query()
            ->where('document_level', 'SOP')
            ->whereIn('status', ['5', '7']) // 5 = Approved/Active, 7 = Active Revised
            ->where('is_obsolate', false);

        $companyId         = $request->query('company_id');
        $businessProcessId = $request->query('business_process_id');
        $departmentId      = $request->query('department_id');
        $mappingId         = $request->query('mapping_id');
        $categoryId        = $request->query('category_id');
        $moduleId          = $request->query('module_id');

        if ($companyId) {
            $query->where('company_id', $companyId);

            // Proteksi Tambahan: Nomor SOP harus konsisten dengan kode CCOW (Company) yang dipilih
            // Menghindari data legacy/impor yang nomor dokumennya milik CCOW lain (misal dokumen LAC tercatat company MAC)
            $company = \App\Models\Company::find($companyId);
            $companyCode = $company?->document_code ?: ($company?->code ?: '');
            if (!empty($companyCode)) {
                $query->where(function ($sub) use ($companyCode) {
                    $sub->where('document_number', 'like', "{$companyCode}-%")
                        ->orWhere('document_number', 'like', "SOP-{$companyCode}-%")
                        ->orWhere('prefix_code', 'like', "%{$companyCode}%");
                });
            }
        }

        $bpParam = $businessProcessId ?: $departmentId;
        if ($bpParam) {
            $query->where(function ($sub) use ($bpParam) {
                $sub->where('business_process_id', $bpParam)
                    ->orWhere('department_id', $bpParam);
            });
        }

        // Filter spesifik berdasarkan mapping/category/module jika dipilih:
        // Catatan: Kategori 'WIN' dan 'FORM' memiliki master mapping sendiri (misal: '6.4.19 ENV')
        // yang berbeda UUID-nya dengan mapping pada kategori 'SOP' (misal: 'ENV').
        // Karena itu, jika mapping_id berasal dari WIN/FORM, kita cocokkan berdasarkan nama mapping-nya.
        if ($mappingId) {
            $selectedMapping = \Modules\DocumentSystem\Entities\Mapping::find($mappingId);
            if ($selectedMapping) {
                $mappingName = trim($selectedMapping->name);
                // Cari seluruh ID mapping yang memiliki nama yang sama (misal 'ENV') di seluruh kategori
                $sameNameMappingIds = \Modules\DocumentSystem\Entities\Mapping::where('name', $mappingName)
                    ->pluck('id')
                    ->toArray();

                $query->whereIn('mapping_id', !empty($sameNameMappingIds) ? $sameNameMappingIds : [$mappingId]);
            } else {
                $query->where('mapping_id', $mappingId);
            }
        } elseif ($categoryId) {
            $selectedCat = \Modules\DocumentSystem\Entities\Category::find($categoryId);
            if ($selectedCat) {
                $query->where('category_id', $categoryId);
            }
        } elseif ($moduleId) {
            $query->where('module_id', $moduleId);
        }

        $list = $query->with(['company:id,company_name,document_code'])
            ->select('id', 'company_id', 'prefix_code', 'sop_number', 'document_number', 'title', 'mapping_id', 'category_id', 'module_id')
            ->orderBy('document_number', 'asc')
            ->orderBy('title', 'asc')
            ->get()
            ->map(function ($doc) {
                $rawDocNum = $doc->document_number ?: ("{$doc->prefix_code}{$doc->sop_number}");
                $cleanParentNumber = preg_replace('/^(SOP|WIN|FORM|F)-/i', '', $rawDocNum);
                if (preg_match('/^([A-Z0-9]+(?:-[A-Z0-9]+)*-\d+)/i', $cleanParentNumber, $m)) {
                    $cleanParentNumber = $m[1];
                }
                return [
                    'id'              => (string) $doc->id,
                    'company_id'      => $doc->company_id,
                    'company_code'    => $doc->company?->document_code ?: ($doc->company?->company_name ?: ''),
                    'company_name'    => $doc->company?->company_name ?: '',
                    'full_code'       => "{$doc->prefix_code}{$doc->sop_number}",
                    'document_number' => $rawDocNum ?: 'SOP-Doc',
                    'clean_code'      => $cleanParentNumber ?: ($rawDocNum ?: 'SOP-Doc'),
                    'sop_number'      => $doc->sop_number ?: '',
                    'title'           => $doc->title,
                    'mapping_id'      => $doc->mapping_id,
                    'category_id'     => $doc->category_id,
                    'module_id'       => $doc->module_id,
                ];
            });

        return ResponseFormatter::success($list, 'Active SOPs retrieved successfully');
    }

    /**
     * Resolve company code for document numbering.
     */
    private function getCompanyCode(?string $companyId): string
    {
        if (!$companyId) {
            return 'MAC';
        }

        $comp = Company::find($companyId);
        if (!$comp) {
            return 'MAC';
        }

        if (!empty($comp->document_code)) {
            return trim($comp->document_code);
        }

        if (!empty($comp->code)) {
            return trim($comp->code);
        }

        $name = strtoupper($comp->company_name ?? '');
        if (str_contains($name, 'DEMOSITE')) return 'MAC';
        if (str_contains($name, 'LAHAI')) return 'LAC';
        if (str_contains($name, 'JULOI')) return 'JAC';
        if (str_contains($name, 'KALTENG')) return 'KAC';
        if (str_contains($name, 'SUMBER')) return 'SAC';
        if (str_contains($name, 'PARI')) return 'PAC';
        if (str_contains($name, 'RATAH')) return 'RAC';

        $clean = preg_replace('/^PT\s+/i', '', $name);
        return substr(trim($clean), 0, 3) ?: 'MAC';
    }

    /**
     * Resolve business process / department code for document numbering.
     */
    private function getDepartmentCode(?string $deptOrBpId): string
    {
        if (!$deptOrBpId) {
            return 'MIS';
        }

        $bp = BusinessProcess::find($deptOrBpId);
        if ($bp) {
            return trim($bp->document_code ?: $bp->code ?: substr(strtoupper($bp->name), 0, 3) ?: 'MIS');
        }

        $dept = Department::find($deptOrBpId);
        if ($dept) {
            return trim($dept->document_code ?: $dept->code ?: substr(strtoupper($dept->name), 0, 3) ?: 'MIS');
        }

        return 'MIS';
    }

    /**
     * Check if document number already exists.
     */
    public function checkNumber(Request $request)
    {
        $number = trim((string) $request->query('number', ''));
        $excludeId = $request->query('exclude_id');
        $revision = $request->query('revision');

        if (empty($number)) {
            return ResponseFormatter::success(['exists' => false], 'Number is empty');
        }

        // Nomor dokumen boleh dipakai ulang oleh revisi berikutnya.
        // Jika revision dikirim, bentrok hanya terjadi pada nomor + revisi yang sama,
        // atau saat revisi yang diminta lebih lama dari revisi terakhir yang ada.
        if ($revision !== null && $revision !== '') {
            $targetRevision = $this->normalizeRevision((string) $revision);
            $candidates = Document::where('document_number', $number)
                ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
                ->get(['id', 'document_number', 'revision']);

            $maxRevision = $candidates
                ->map(fn($doc) => $this->normalizeRevision($doc->revision))
                ->filter(fn($rev) => $rev !== null)
                ->max();

            $sameRevisionExists = $candidates->contains(
                fn($doc) => $this->normalizeRevision($doc->revision) === $targetRevision
            );

            $exists = $sameRevisionExists
                || ($maxRevision !== null && $targetRevision !== null && $targetRevision <= $maxRevision);

            $nextRevision = $maxRevision !== null ? (int) floor($maxRevision) + 1 : null;

            return ResponseFormatter::success([
                'exists' => $exists,
                'document_number' => $number,
                'revision' => $revision,
                'max_revision' => $maxRevision,
                'next_revision' => $nextRevision,
                'message' => $exists
                    ? ($nextRevision !== null
                        ? "Nomor dokumen '{$number}' sudah dipakai sampai Rev {$maxRevision}. Gunakan revisi {$nextRevision} atau lebih baru."
                        : "Nomor dokumen '{$number}' sudah ada di sistem.")
                    : "Nomor dokumen tersedia."
            ], 'Check number completed');
        }

        $exists = Document::where('document_number', $number)
            ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
            ->exists();

        return ResponseFormatter::success([
            'exists' => $exists,
            'document_number' => $number,
            'revision' => $revision,
            'message' => $exists ? "Nomor dokumen '{$number}' sudah ada di sistem." : "Nomor dokumen tersedia."
        ], 'Check number completed');
    }

    /**
     * Generate next running document code.
     */
    public function generateNumber(Request $request)
    {
        $companyId = $request->query('company_id');
        $departmentId = $request->query('business_process_id') ?: $request->query('department_id');
        $level = strtoupper($request->query('level', 'SOP'));
        $parentDocumentId = $request->query('parent_document');

        $companyCode = $this->getCompanyCode($companyId);
        $deptCode = $this->getDepartmentCode($departmentId);

        // Base prefix format: e.g. "MAC-MIS-"
        $prefix = "{$companyCode}-{$deptCode}-";

        // Map level names to prefixes (e.g. FORM -> F)
        $levelPrefix = ($level === 'FORM' || $level === 'F') ? 'F' : $level;

        if ($level === 'WIN' || $level === 'FORM' || $level === 'F') {
            if ($parentDocumentId) {
                $parentDoc = Document::find($parentDocumentId);
                if ($parentDoc) {
                    $parentNumber = preg_replace('/^(SOP|WIN|FORM|F)-/i', '', $parentDoc->document_number);
                    if (preg_match('/^([A-Z0-9]+(?:-[A-Z0-9]+)*-\d+)/i', $parentNumber, $m)) {
                        $parentNumber = $m[1];
                    }
                    // Format: e.g., WIN-MAC-IMS-01- or F-MAC-IMS-01-
                    $prefixCodeToSearch = "{$levelPrefix}-{$parentNumber}-";

                    $existingNumbers = DB::table('document_system_documents')
                        ->where('document_number', 'like', "{$prefixCodeToSearch}%")
                        ->pluck('document_number');

                    $maxSeq = 0;
                    foreach ($existingNumbers as $num) {
                        if (str_starts_with($num, $prefixCodeToSearch)) {
                            $tail = substr($num, strlen($prefixCodeToSearch));
                            if (preg_match('/^(\d+)/', $tail, $matches)) {
                                $maxSeq = max($maxSeq, (int) $matches[1]);
                            }
                        } elseif (preg_match('/(?:^|-)0*(\d+)$/', $num, $matches)) {
                            $maxSeq = max($maxSeq, (int) $matches[1]);
                        }
                    }

                    $nextCode = str_pad($maxSeq + 1, 3, '0', STR_PAD_LEFT);

                    return ResponseFormatter::success([
                        'prefix' => $prefixCodeToSearch,
                        'next_code' => $nextCode,
                        'full_number' => "{$prefixCodeToSearch}{$nextCode}",
                    ], 'Next sequence number generated successfully');
                }
            }

            $prefixCodeToSearch = "{$levelPrefix}-{$prefix}";
            $existingNumbers = DB::table('document_system_documents')
                ->where('document_number', 'like', "{$prefixCodeToSearch}%")
                ->pluck('document_number');

            $maxSeq = 0;
            foreach ($existingNumbers as $num) {
                if (str_starts_with($num, $prefixCodeToSearch)) {
                    $tail = substr($num, strlen($prefixCodeToSearch));
                    if (preg_match('/^(\d+)/', $tail, $matches)) {
                        $maxSeq = max($maxSeq, (int) $matches[1]);
                    }
                } elseif (preg_match('/(?:^|-)0*(\d+)$/', $num, $matches)) {
                    $maxSeq = max($maxSeq, (int) $matches[1]);
                }
            }
            $nextCode = str_pad($maxSeq + 1, 3, '0', STR_PAD_LEFT);

            return ResponseFormatter::success([
                'prefix' => $prefixCodeToSearch,
                'next_code' => $nextCode,
                'full_number' => "{$prefixCodeToSearch}{$nextCode}",
            ], 'Next sequence number generated successfully');
        } elseif ($level === 'TS' || $level === 'MN') {
            $prefixCodeToSearch = "{$level}-{$prefix}";

            $existingNumbers = DB::table('document_system_documents')
                ->where(function ($q) use ($prefixCodeToSearch) {
                    $prefixTrimmed = rtrim($prefixCodeToSearch, '-');
                    $q->where('prefix_code', 'like', "{$prefixTrimmed}%")
                      ->orWhere('document_number', 'like', "{$prefixTrimmed}-%");
                })
                ->pluck('document_number');

            $maxSeq = 0;
            foreach ($existingNumbers as $num) {
                if (str_starts_with($num, $prefixCodeToSearch)) {
                    $tail = substr($num, strlen($prefixCodeToSearch));
                    if (preg_match('/^(\d+)/', $tail, $matches)) {
                        $maxSeq = max($maxSeq, (int) $matches[1]);
                    }
                } elseif (preg_match('/(?:^|-)0*(\d+)$/', $num, $matches)) {
                    $maxSeq = max($maxSeq, (int) $matches[1]);
                }
            }
            $nextCode = str_pad($maxSeq + 1, 2, '0', STR_PAD_LEFT);

            return ResponseFormatter::success([
                'prefix' => $prefixCodeToSearch,
                'next_code' => $nextCode,
                'full_number' => "{$prefixCodeToSearch}{$nextCode}",
            ], 'Next sequence number generated successfully');
        } else {
            // SOP (Standard Operating Procedure)
            $prefixCodeToSearch = $prefix;
            $prefixTrimmed = rtrim($prefixCodeToSearch, '-');

            $existingNumbers = DB::table('document_system_documents')
                ->where(function ($q) use ($prefixTrimmed) {
                    $q->where('prefix_code', 'like', "{$prefixTrimmed}%")
                      ->orWhere('document_number', 'like', "{$prefixTrimmed}-%")
                      ->orWhere('document_number', 'like', "SOP-{$prefixTrimmed}-%");
                })
                ->pluck('document_number');

            $maxSeq = 0;
            foreach ($existingNumbers as $num) {
                $cleanNum = preg_replace('/^SOP-/i', '', (string) $num);
                if (str_starts_with($cleanNum, $prefixCodeToSearch)) {
                    $tail = substr($cleanNum, strlen($prefixCodeToSearch));
                    if (preg_match('/^(\d+)/', $tail, $matches)) {
                        $maxSeq = max($maxSeq, (int) $matches[1]);
                    }
                } elseif (preg_match('/(?:^|-)0*(\d+)$/', $cleanNum, $matches)) {
                    $maxSeq = max($maxSeq, (int) $matches[1]);
                }
            }
            // SOP sequence is 2 digits according to the design reference (e.g. MAC-MTN-01)
            $nextCode = str_pad($maxSeq + 1, 2, '0', STR_PAD_LEFT);

            return ResponseFormatter::success([
                'prefix' => $prefixCodeToSearch,
                'next_code' => $nextCode,
                'full_number' => "{$prefixCodeToSearch}{$nextCode}",
            ], 'Next sequence number generated successfully');
        }
    }

    /**
     * Resolve prefix and full document number based on level, codes, and parent document.
     * Prevents duplicate company/department codes in WIN/FORM document numbers.
     */
    private function resolveDocumentNumbering(string $level, string $companyCode, string $deptCode, Request $request): array
    {
        $level = strtoupper($level);

        if ($level === 'WIN' || $level === 'FORM' || $level === 'F') {
            $levelPrefix = ($level === 'FORM' || $level === 'F') ? 'F' : 'WIN';

            // Resolve parent SOP code/number
            $parentDoc = null;
            if ($request->filled('parent_document')) {
                $parentDoc = Document::find($request->input('parent_document'));
            }

            if ($parentDoc) {
                $cleanParentNumber = preg_replace('/^(SOP|WIN|FORM|F)-/i', '', $parentDoc->document_number);
                if (preg_match('/^([A-Z0-9]+(?:-[A-Z0-9]+)*-\d+)/i', $cleanParentNumber, $m)) {
                    $cleanParentNumber = $m[1];
                }
                $prefix = "{$levelPrefix}-{$cleanParentNumber}-";
                $sopNum = $parentDoc->sop_number ?: (preg_match('/-(\d+)$/', $cleanParentNumber, $m) ? $m[1] : $cleanParentNumber);
            } else {
                $rawSop = (string) $request->input('sop_number', '');
                $cleanSop = preg_replace('/^(SOP|WIN|FORM|F)-/i', '', $rawSop);
                if (preg_match('/^([A-Z0-9]+(?:-[A-Z0-9]+)*-\d+)/i', $cleanSop, $m)) {
                    $cleanSop = $m[1];
                }
                if ($cleanSop && (str_contains($cleanSop, "{$companyCode}-{$deptCode}-") || preg_match('/^[A-Z0-9]+-[A-Z0-9]+-/', $cleanSop))) {
                    $prefix = "{$levelPrefix}-{$cleanSop}-";
                    $sopNum = preg_match('/-(\d+)$/', $cleanSop, $m) ? $m[1] : $cleanSop;
                } elseif ($cleanSop) {
                    $prefix = "{$levelPrefix}-{$companyCode}-{$deptCode}-{$cleanSop}-";
                    $sopNum = $cleanSop;
                } else {
                    $prefix = "{$levelPrefix}-{$companyCode}-{$deptCode}-";
                    $sopNum = '';
                }
            }

            $runningNumber = $level === 'WIN'
                ? $request->input('sop_add_win', '001')
                : $request->input('sop_add_form', '001');

            $docNumber = "{$prefix}{$runningNumber}";

            return [$prefix, $docNumber, $sopNum];
        }

        if ($level === 'TS') {
            $prefix = "TS-{$companyCode}-{$deptCode}-";
            $runningNumber = $request->input('sop_number', '01');
            return [$prefix, "{$prefix}{$runningNumber}", $runningNumber];
        }

        if ($level === 'MN') {
            $prefix = "MN-{$companyCode}-{$deptCode}-";
            $runningNumber = $request->input('sop_number', '01');
            return [$prefix, "{$prefix}{$runningNumber}", $runningNumber];
        }

        // SOP
        $prefix = "{$companyCode}-{$deptCode}-";
        $runningNumber = $request->input('sop_number', '01');
        return [$prefix, "{$prefix}{$runningNumber}", $runningNumber];
    }

    /**
     * Cari dokumen lain dengan nomor + revisi yang sama (duplikat sebenarnya).
     * Nomor dokumen yang sama pada revisi berbeda adalah riwayat revisi yang sah,
     * jadi tidak boleh dianggap duplikat.
     */
    private function findDuplicateDocumentNumber(string $documentNumber, $revision = null, $excludeId = null): ?Document
    {
        $candidates = Document::where('document_number', $documentNumber)
            ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
            ->get(['id', 'document_number', 'revision']);

        $targetRevision = $this->normalizeRevision($revision);

        if ($targetRevision === null) {
            return $candidates->first();
        }

        return $candidates->first(
            fn($doc) => $this->normalizeRevision($doc->revision) === $targetRevision
        );
    }

    /**
     * Normalisasi nilai revisi ("1.0", "01", "1") menjadi angka yang bisa dibandingkan.
     */
    private function normalizeRevision($revision): ?float
    {
        if ($revision === null || $revision === '') {
            return null;
        }

        $clean = str_replace(',', '.', trim((string) $revision));

        return is_numeric($clean) ? (float) $clean : null;
    }

    /**
     * Approve a document via API
     */
    public function approve(Request $request, string $id)
    {
        $request->validate([
            'level' => 'required|in:1,2',
            'notes' => 'nullable|string',
        ]);

        $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
        $userId = $user ? $user->id : null;

        $userRoles = $user ? \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_modules.slug', 'document-system')
            ->pluck('aims_roles.slug')
            ->toArray() : [];

        $hasApprovalPermission = $user ? \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_modules.slug', 'document-system')
            ->where('aims_permissions.can_approval', 1)
            ->exists() : false;

        $hasApprovalRole = in_array('approval_dc_ims', $userRoles) || in_array('approval_crs', $userRoles) || in_array('approval_pja', $userRoles) || $hasApprovalPermission;
        $isSuperAdmin = ($user && $user->role === 'super_admin') || in_array('super_admin', $userRoles) || in_array('system_admin', $userRoles);

        if (!$isSuperAdmin && !$hasApprovalRole) {
            return ResponseFormatter::error('Role Document Control tidak memiliki wewenang untuk melakukan persetujuan (Approve to Publish) dokumen.', 403);
        }

        $doc = Document::findOrFail($id);

        // Validasi: Masa berlaku dokumen (4 tahun dari doc_created) tidak boleh lebih rendah dari hari ini (sudah obsolete)
        // Dokumen legacy (ID numerik) dikecualikan karena tanggal aslinya berasal dari AIMS lama.
        $isLegacy = ctype_digit((string) $doc->id);
        $docCreated = $doc->doc_created ? \Carbon\Carbon::parse($doc->doc_created) : null;
        if ($docCreated && !$isLegacy) {
            $expireDate = $docCreated->copy()->addYears(4)->endOfDay();
            if ($expireDate->lt(now())) {
                return ResponseFormatter::error(
                    'Tanggal dokumen masa berlaku tidak dapat lebih rendah dari tanggal penguploadan/hari ini karena sudah masuk kategori obsolete (masa berlaku 4 tahun telah berakhir pada ' .
                    $expireDate->format('d/m/Y') .
                    '). Dokumen tidak dapat dilakukan approve to publish. Silakan buat revisi dokumen baru.',
                    422
                );
            }
        }

        if ($request->level == 1) {
            // ── Level 1 (CRS) — Direct Final Approval → Active ───────────────
            $uncontrolledPath       = null;
            $uncontrolledBlobUrl    = null;
            $uncontrolledBlobRespon = null;
            try {
                $latestAttachment = Attachment::where('document_id', $doc->id)
                    ->where('file_type', 'pdf')
                    ->latest()
                    ->first();

                if ($latestAttachment && $latestAttachment->path) {
                    $sas = GetBlobSasUri('aims-cntr', $latestAttachment->path);
                    $sasUrl = is_array($sas)
                        ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? null)
                        : $sas;

                    if ($sasUrl) {
                        $originalFileName = $latestAttachment->file_name ?? 'document.pdf';
                        $cleanFileName = preg_replace('/^FINAL[_-]/', '', $originalFileName);
                        $uncontrolledFileName = 'FINAL-' . $cleanFileName;

                        $watermarkService = app(WatermarkService::class);
                        $watermarkedTmp = $watermarkService->applyWatermark(
                            $sasUrl,
                            $uncontrolledFileName,
                            'review'
                        );

                        $safeClean = preg_replace('/[^a-zA-Z0-9._-]/', '_', $cleanFileName);
                        $uniqueUncontrolledBlobName = 'FINAL-' . now()->format('YmdHis') . '_' . Str::random(4) . '_' . $safeClean;

                        $uploadResult = uploadToBlobStorage(
                            $uniqueUncontrolledBlobName,
                            $watermarkedTmp,
                            'document-systems-files/uncontrolled'
                        );

                        $watermarkService->cleanup($watermarkedTmp);

                        if ($uploadResult && !empty($uploadResult['fileBlobPathName'])) {
                            $uncontrolledPath       = $uploadResult['fileBlobPathName'];
                            $uncontrolledBlobUrl    = $uploadResult['fileBlobUrl'] ?? null;
                            $uncontrolledBlobRespon = json_encode($uploadResult['blobResponse'] ?? []);
                        }
                    }
                }
            } catch (\Exception $e) {
                \Log::error('WatermarkService failed on CRS approval for doc ' . $doc->id . ': ' . $e->getMessage());
            }

            try {
                $docService = new DocumentSystemService();
                $docService->renameToBlobFinal($doc);
            } catch (\Exception $e) {
                \Log::error('Failed to rename blobs to FINAL_ on CRS approval: ' . $e->getMessage());
            }

            $updatePayload = [
                'status'          => '5',
                'approved_by_dc_ims' => $userId,
                'approved_at_dc_ims' => now(),
            ];
            if ($uncontrolledPath) {
                $updatePayload['uncontrolled_file_path']   = $uncontrolledPath;
                $updatePayload['uncontrolled_blob_url']    = $uncontrolledBlobUrl ?? null;
                $updatePayload['uncontrolled_blob_respon'] = $uncontrolledBlobRespon ?? null;
            }
            // Auto-heal revision: jika masih bernilai '0' padahal ada versi terdahulu dengan nomor yang sama
            if ((string) ($doc->revision ?? '0') === '0') {
                $maxOldRevision = Document::where('document_number', $doc->document_number)
                    ->where('id', '!=', $doc->id)
                    ->max(DB::raw('CAST(revision AS UNSIGNED)'));

                if ($maxOldRevision !== null) {
                    $updatePayload['revision'] = (string) ($maxOldRevision + 1);
                }
            }

            $doc->update($updatePayload);

            // Tandai versi lama dari nomor dokumen yang sama sebagai obsolete
            Document::where('document_number', $doc->document_number)
                ->where('id', '!=', $doc->id)
                ->where('is_obsolate', false)
                ->update([
                    'status' => '8',
                    'is_obsolate' => true,
                ]);

            // Notify maker & invited people (Mengetahui): Approved & Active
            $doc->load(['mapping.category.module', 'invitedPeople.user', 'owner', 'creator']);

            $mengetahuiEmails = collect($doc->invitedPeople)->map(function ($p) {
                if ($p->email && filter_var($p->email, FILTER_VALIDATE_EMAIL)) {
                    return strtolower(trim($p->email));
                }
                if ($p->user && $p->user->email && filter_var($p->user->email, FILTER_VALIDATE_EMAIL)) {
                    return strtolower(trim($p->user->email));
                }
                if ($p->email) {
                    $usr = \App\Models\User::find($p->email);
                    if ($usr && $usr->email && filter_var($usr->email, FILTER_VALIDATE_EMAIL)) {
                        return strtolower(trim($usr->email));
                    }
                    $mgr = \App\Models\AreaManager::with('user')->find($p->email);
                    if ($mgr?->user?->email && filter_var($mgr->user->email, FILTER_VALIDATE_EMAIL)) {
                        return strtolower(trim($mgr->user->email));
                    }
                }
                return null;
            })->filter()->unique()->values();

            $makerEmail = strtolower(trim($doc->creator?->email ?? $doc->owner?->email ?? ''));
            if ($makerEmail && filter_var($makerEmail, FILTER_VALIDATE_EMAIL)) {
                $mengetahuiEmails->push($makerEmail);
            }

            $receivers = $mengetahuiEmails->unique()->filter()->implode(';');
            if ($receivers) {
                $attachmentsList = [];
                if ($uncontrolledPath) {
                    try {
                        $sas = GetBlobSasUri('aims-cntr', $uncontrolledPath);
                        $url = is_array($sas)
                            ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? null)
                            : $sas;
                        if ($url) {
                            $client = new \GuzzleHttp\Client(['verify' => config('app.env') === 'production']);
                            $contents = $client->get($url)->getBody()->getContents();
                            $tempPath = tempnam(sys_get_temp_dir(), 'mail_doc_');
                            file_put_contents($tempPath, $contents);
                            $attachmentsList[] = [
                                'name' => basename($uncontrolledPath),
                                'path' => $tempPath,
                            ];
                        }
                    } catch (\Throwable $e) {
                        \Log::error('Failed to download attachment for level 1 email: ' . $e->getMessage());
                    }
                }

                $dcImsCc = $this->getDcImsNotificationCcEmails($user, $mengetahuiEmails->all());

                $this->sendEmailAuto(
                    $receivers,
                    'AIMS - Dokumen Disetujui & Diterbitkan - ' . $doc->title,
                    view('documentsystem::email_templates.document_system_review', [
                        'document'         => $doc,
                        'title'            => $doc->title,
                        'pic'              => $doc->owner?->name ?? '-',
                        'action_url'       => route('doc.active.detail', $doc->id),
                        'header_title'     => 'Dokumen Disetujui & Diterbitkan (Published)',
                        'description_text' => "Kabar baik! Dokumen '{$doc->title}' ({$doc->document_number}) telah disetujui (Approved to Publish) dan resmi diterbitkan berstatus aktif. Pemberitahuan ini dikirimkan kepada daftar Mengetahui dan pembuat dokumen.",
                    ])->render(),
                    $dcImsCc ?: null,
                    $attachmentsList
                );

                // Cleanup
                foreach ($attachmentsList as $att) {
                    if (isset($att['path']) && file_exists($att['path'])) {
                        @unlink($att['path']);
                    }
                }
            }
        } else {
            // ── Level 2 (PJA / Final Approval) ───────────────────────────────
            // 1. Apply watermark BEFORE renaming so we use the original blob path
            $uncontrolledPath       = null;
            $uncontrolledBlobUrl    = null;
            $uncontrolledBlobRespon = null;
            try {
                // Query fresh from DB to avoid stale eager-loaded relation
                $latestAttachment = Attachment::where('document_id', $doc->id)
                    ->where('file_type', 'pdf')
                    ->latest()
                    ->first();

                if ($latestAttachment && $latestAttachment->path) {
                    $sas = GetBlobSasUri('aims-cntr', $latestAttachment->path);
                    $sasUrl = is_array($sas)
                        ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? null)
                        : $sas;

                    if ($sasUrl) {
                        // Use FINAL-{original_filename} for uncontrolled copy
                        $originalFileName = $latestAttachment->file_name ?? 'document.pdf';
                        // Strip any existing FINAL_ prefix to avoid duplication
                        $cleanFileName = preg_replace('/^FINAL[_-]/', '', $originalFileName);
                        $uncontrolledFileName = 'FINAL-' . $cleanFileName;

                        $watermarkService = app(WatermarkService::class);
                        $watermarkedTmp = $watermarkService->applyWatermark(
                            $sasUrl,
                            $uncontrolledFileName,
                            'review'
                        );

                        $safeClean = preg_replace('/[^a-zA-Z0-9._-]/', '_', $cleanFileName);
                        $uniqueUncontrolledBlobName = 'FINAL-' . now()->format('YmdHis') . '_' . Str::random(4) . '_' . $safeClean;

                        // Upload watermarked file to the 'uncontrolled' subfolder
                        $uploadResult = uploadToBlobStorage(
                            $uniqueUncontrolledBlobName,
                            $watermarkedTmp,
                            'document-systems-files/uncontrolled'
                        );

                        \Log::info('Uncontrolled upload result', [
                            'doc_id'       => $doc->id,
                            'fileName'     => $uncontrolledFileName,
                            'uploadResult' => $uploadResult,
                        ]);

                        // Clean up temp file after upload
                        $watermarkService->cleanup($watermarkedTmp);

                        if ($uploadResult && !empty($uploadResult['fileBlobPathName'])) {
                            $uncontrolledPath       = $uploadResult['fileBlobPathName'];
                            $uncontrolledBlobUrl    = $uploadResult['fileBlobUrl'] ?? null;
                            $uncontrolledBlobRespon = json_encode($uploadResult['blobResponse'] ?? []);
                        } else {
                            \Log::error('Uncontrolled upload returned empty fileBlobPathName', [
                                'doc_id' => $doc->id,
                                'result' => $uploadResult,
                            ]);
                        }
                    }
                }
            } catch (\Exception $e) {
                // Non-fatal: log but continue with approval
                \Log::error('WatermarkService failed on final approval for doc ' . $doc->id . ': ' . $e->getMessage());
            }

            // 2. Rename attachments to FINAL_ in blob storage (after watermark)
            try {
                $docService = new DocumentSystemService();
                $docService->renameToBlobFinal($doc);
            } catch (\Exception $e) {
                \Log::error('Failed to rename blobs to FINAL_ on final approval: ' . $e->getMessage());
            }

            // 3. Update document status to ACTIVE and store uncontrolled path if generated
            $updatePayload = [
                'status'          => '5',
                'approved_by_dc_ims' => $userId,
                'approved_at_dc_ims' => now(),
            ];
            if ($uncontrolledPath) {
                $updatePayload['uncontrolled_file_path']    = $uncontrolledPath;
                $updatePayload['uncontrolled_blob_url']     = $uncontrolledBlobUrl ?? null;
                $updatePayload['uncontrolled_blob_respon']  = $uncontrolledBlobRespon ?? null;
            }
            // Auto-heal revision: jika masih bernilai '0' padahal ada versi terdahulu dengan nomor yang sama
            if ((string) ($doc->revision ?? '0') === '0') {
                $maxOldRevision = Document::where('document_number', $doc->document_number)
                    ->where('id', '!=', $doc->id)
                    ->max(DB::raw('CAST(revision AS UNSIGNED)'));

                if ($maxOldRevision !== null) {
                    $updatePayload['revision'] = (string) ($maxOldRevision + 1);
                }
            }

            $doc->update($updatePayload);

            // Tandai versi lama dari nomor dokumen yang sama sebagai obsolete
            Document::where('document_number', $doc->document_number)
                ->where('id', '!=', $doc->id)
                ->where('is_obsolate', false)
                ->update([
                    'status' => '8',
                    'is_obsolate' => true,
                ]);

            // Notify maker & invited people: Final approval (Active)
            $doc->load(['mapping.category.module', 'invitedPeople.user', 'owner', 'creator']);

            $mengetahuiEmails = collect($doc->invitedPeople)->map(function ($p) {
                if ($p->email && filter_var($p->email, FILTER_VALIDATE_EMAIL)) {
                    return strtolower(trim($p->email));
                }
                if ($p->user && $p->user->email && filter_var($p->user->email, FILTER_VALIDATE_EMAIL)) {
                    return strtolower(trim($p->user->email));
                }
                if ($p->email) {
                    $usr = \App\Models\User::find($p->email);
                    if ($usr && $usr->email && filter_var($usr->email, FILTER_VALIDATE_EMAIL)) {
                        return strtolower(trim($usr->email));
                    }
                    $mgr = \App\Models\AreaManager::with('user')->find($p->email);
                    if ($mgr?->user?->email && filter_var($mgr->user->email, FILTER_VALIDATE_EMAIL)) {
                        return strtolower(trim($mgr->user->email));
                    }
                }
                return null;
            })->filter()->unique()->values();

            $makerEmail = strtolower(trim($doc->creator?->email ?? $doc->owner?->email ?? ''));
            if ($makerEmail && filter_var($makerEmail, FILTER_VALIDATE_EMAIL)) {
                $mengetahuiEmails->push($makerEmail);
            }

            $receivers = $mengetahuiEmails->unique()->filter()->implode(';');
            if ($receivers) {
                $attachmentsList = [];
                if ($uncontrolledPath) {
                    try {
                        $sas = GetBlobSasUri('aims-cntr', $uncontrolledPath);
                        $url = is_array($sas)
                            ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? null)
                            : $sas;
                        if ($url) {
                            $client = new \GuzzleHttp\Client(['verify' => config('app.env') === 'production']);
                            $contents = $client->get($url)->getBody()->getContents();
                            $tempPath = tempnam(sys_get_temp_dir(), 'mail_doc_');
                            file_put_contents($tempPath, $contents);
                            $attachmentsList[] = [
                                'name' => basename($uncontrolledPath),
                                'path' => $tempPath,
                            ];
                        }
                    } catch (\Throwable $e) {
                        \Log::error('Failed to download attachment for level 2 email: ' . $e->getMessage());
                    }
                }

                $dcImsCc = $this->getDcImsNotificationCcEmails($user, $mengetahuiEmails->all());

                $this->sendEmailAuto(
                    $receivers,
                    'AIMS - Dokumen Disetujui & Diterbitkan - ' . $doc->title,
                    view('documentsystem::email_templates.document_system_review', [
                        'document'         => $doc,
                        'title'            => $doc->title,
                        'pic'              => $doc->owner?->name ?? '-',
                        'action_url'       => route('doc.active.detail', $doc->id),
                        'header_title'     => 'Dokumen Disetujui & Diterbitkan (Published)',
                        'description_text' => "Kabar baik! Dokumen '{$doc->title}' ({$doc->document_number}) telah disetujui (Approved to Publish) dan resmi diterbitkan berstatus aktif. Pemberitahuan ini dikirimkan kepada daftar Mengetahui dan pembuat dokumen.",
                    ])->render(),
                    $dcImsCc ?: null,
                    $attachmentsList
                );

                // Cleanup
                foreach ($attachmentsList as $att) {
                    if (isset($att['path']) && file_exists($att['path'])) {
                        @unlink($att['path']);
                    }
                }
            }
        }

        // Log activity
        DB::table('document_system_activities')->insert([
            'id' => Str::uuid(),
            'document_id' => $doc->id,
            'user_id' => $userId,
            'activity' => "Dokumen disetujui (Level {$request->level}): {$request->notes}",
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        UserActivityLogService::log(
            module: 'document_system',
            action: 'approve',
            resource: 'Document',
            resourceId: $doc->id,
            description: "Menyetujui dokumen '{$doc->document_number}' (Level {$request->level})",
            oldData: ['status' => $doc->fresh()->status], // status updated before log
            newData: $doc->toArray(),
            request: $request,
        );

        return ResponseFormatter::success($doc, 'Dokumen berhasil disetujui.');
    }

    /**
     * Route a document for further approval (status 6) to DC-IMS with comment and attachments.
     */
    public function routeApproval(Request $request, string $id)
    {
        $request->validate([
            'notes'   => 'nullable|string',
            'comment' => 'nullable|string',
            'files'   => 'nullable|array',
            'files.*' => 'file',
            'file'    => 'nullable|file',
        ]);

        $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
        $userId = $user ? $user->id : null;

        $userRoles = $user ? \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_modules.slug', 'document-system')
            ->pluck('aims_roles.slug')
            ->toArray() : [];

        $hasApprovalPermission = $user ? \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_modules.slug', 'document-system')
            ->where('aims_permissions.can_approval', 1)
            ->exists() : false;

        $hasApprovalRole = in_array('approval_dc_ims', $userRoles) || in_array('approval_crs', $userRoles) || in_array('approval_pja', $userRoles) || $hasApprovalPermission;
        $isSuperAdmin = ($user && $user->role === 'super_admin') || in_array('super_admin', $userRoles) || in_array('system_admin', $userRoles);

        if (!$isSuperAdmin && !$hasApprovalRole) {
            return ResponseFormatter::error('Role Document Control tidak memiliki wewenang untuk melakukan Approved by DC IMS (Routing to Approval).', 403);
        }

        $doc = Document::findOrFail($id);

        $doc->update([
            'status'          => '6',
            'approved_by_crs' => $userId,
            'approved_at_crs' => now(),
        ]);

        $comment = $request->input('comment') ?? $request->input('notes');

        // Notify invited people & maker: routed for further approval
        $doc->load(['mapping.category.module', 'invitedPeople.user', 'owner', 'creator']);
        $recipientsList = collect($doc->invitedPeople)->map(function ($p) {
            if ($p->email && filter_var($p->email, FILTER_VALIDATE_EMAIL)) {
                return strtolower(trim($p->email));
            }
            if ($p->user?->email && filter_var($p->user->email, FILTER_VALIDATE_EMAIL)) {
                return strtolower(trim($p->user->email));
            }
            return null;
        })->filter();

        $makerEmail = strtolower(trim($doc->creator?->email ?? $doc->owner?->email ?? ''));
        if ($makerEmail && filter_var($makerEmail, FILTER_VALIDATE_EMAIL)) {
            $recipientsList->push($makerEmail);
        }

        $receivers = $recipientsList->unique()->implode(';');
        $dcImsCc   = $this->getDcImsNotificationCcEmails($user, $recipientsList->all());

        if ($receivers) {
            $html = view('documentsystem::email_templates.document_system_review', [
                'document'         => $doc,
                'title'            => $doc->title,
                'pic'              => $doc->owner?->name ?? '-',
                'action_url'       => route('doc.active.detail', $doc->id),
                'header_title'     => 'Dokumen Disetujui (Approved by DC IMS)',
                'description_text' => 'Pemberitahuan: Dokumen berikut telah berhasil disetujui oleh DC IMS (Approved by DC IMS) dan diteruskan untuk persetujuan tahap berikutnya.' . ($comment ? ' Catatan: ' . $comment : ''),
            ])->render();
            $this->sendEmailAuto(
                recipients: $receivers,
                subject: 'AIMS - Dokumen Approved by DC IMS - ' . $doc->title,
                body: $html,
                cc: $dcImsCc ?: null
            );
        }

        $activityId = (string) \Illuminate\Support\Str::uuid();
        $activityText = 'Approved by DC IMS' . ($comment ? ': ' . $comment : '');

        DB::table('document_system_activities')->insert([
            'id'          => $activityId,
            'document_id' => $doc->id,
            'user_id'     => $userId,
            'activity'    => $activityText,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        // Upload attachments if provided
        $uploadedFiles = [];
        if ($request->hasFile('files')) {
            $uploadedFiles = $request->file('files');
        } elseif ($request->hasFile('file')) {
            $uploadedFiles = [$request->file('file')];
        }

        if (!empty($uploadedFiles)) {
            $service = app(DocumentSystemService::class);
            $uploadPath = $service->buildUploadPath($doc->mapping_id);
            foreach ($uploadedFiles as $file) {
                if (!$file) continue;
                $uploadResult = $service->uploadAttachment($file, $uploadPath);
                if ($uploadResult) {
                    $attachmentId = (string) \Illuminate\Support\Str::uuid();
                    DB::table('document_system_activities_attachments')->insert([
                        'id'            => $attachmentId,
                        'activity_id'   => $activityId,
                        'name'          => $file->getClientOriginalName(),
                        'file_type'     => strtolower($file->getClientOriginalExtension()),
                        'file_size'     => $file->getSize(),
                        'path'          => $uploadResult['fileBlobPathName'],
                        'blob_url'      => $uploadResult['fileBlobUrl'],
                        'blob_response' => json_encode($uploadResult['blobResponse']),
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);

                    $existing = Attachment::where('document_id', $doc->id)
                        ->where(function ($q) use ($file) {
                            $ext = strtolower($file->getClientOriginalExtension());
                            $q->where('file_type', $ext)
                              ->orWhere('file_name', $file->getClientOriginalName());
                        })
                        ->latest()
                        ->first();

                    if (!$existing && Attachment::where('document_id', $doc->id)->count() === 1) {
                        $existing = Attachment::where('document_id', $doc->id)->first();
                    }

                    if ($existing) {
                        $existing->update([
                            'file_name'   => $file->getClientOriginalName(),
                            'file_type'   => strtolower($file->getClientOriginalExtension()),
                            'file_size'   => $file->getSize(),
                            'path'        => $uploadResult['fileBlobPathName'],
                            'blob_url'    => $uploadResult['fileBlobUrl'],
                            'blob_respon' => json_encode($uploadResult['blobResponse']),
                            'status'      => 1,
                        ]);
                    } else {
                        Attachment::create([
                            'id'          => $attachmentId,
                            'document_id' => $doc->id,
                            'file_name'   => $file->getClientOriginalName(),
                            'file_type'   => strtolower($file->getClientOriginalExtension()),
                            'file_size'   => $file->getSize(),
                            'path'        => $uploadResult['fileBlobPathName'],
                            'blob_url'    => $uploadResult['fileBlobUrl'],
                            'blob_respon' => json_encode($uploadResult['blobResponse']),
                            'status'      => 1,
                        ]);
                    }
                }
            }
        }

        UserActivityLogService::log(
            module: 'document_system',
            action: 'route',
            resource: 'Document',
            resourceId: $doc->id,
            description: "Approved by DC IMS dokumen '{$doc->document_number}'",
            oldData: ['status' => $doc->fresh()->status],
            newData: $doc->toArray(),
            request: $request,
        );

        return ResponseFormatter::success($doc, 'Dokumen berhasil disetujui (Approved by DC IMS).');
    }

    /**
     * Reject a document via API
     */
    public function reject(Request $request, string $id)
    {
        $request->validate([
            'reason' => 'required|string',
            'files' => 'nullable|array',
            'files.*' => 'file',
        ]);

        $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
        $userId = $user ? $user->id : null;

        $userRoles = $user ? \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_modules.slug', 'document-system')
            ->pluck('aims_roles.slug')
            ->toArray() : [];

        $hasApprovalPermission = $user ? \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_modules.slug', 'document-system')
            ->where('aims_permissions.can_approval', 1)
            ->exists() : false;

        $hasApprovalRole = in_array('approval_dc_ims', $userRoles) || in_array('approval_crs', $userRoles) || in_array('approval_pja', $userRoles) || $hasApprovalPermission;
        $isSuperAdmin = ($user && $user->role === 'super_admin') || in_array('super_admin', $userRoles) || in_array('system_admin', $userRoles);

        if (!$isSuperAdmin && !$hasApprovalRole) {
            return ResponseFormatter::error('Role Document Control tidak memiliki wewenang untuk melakukan penolakan (Reject & Return) dokumen.', 403);
        }

        $doc = Document::findOrFail($id);

        // Kembalikan ke status RETURN (4) — semua reject jadi RETURN agar maker tau perlu revisi
        $newStatus = '4';

        DB::beginTransaction();
        try {
            $doc->update(['status' => $newStatus]);

            $activityId = Str::uuid()->toString();

            DB::table('document_system_activities')->insert([
                'id' => $activityId,
                'document_id' => $doc->id,
                'user_id' => $userId,
                'activity' => "Dokumen direturn: {$request->reason}",
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Handle uploaded evidence files
            if ($request->hasFile('files')) {
                $service = app(DocumentSystemService::class);
                foreach ($request->file('files') as $file) {
                    // Upload to blob storage in the 'revisions' or 'activities' subfolder
                    $uploadResult = $service->uploadAttachment($file, 'activities');
                    if ($uploadResult) {
                        DB::table('document_system_activities_attachments')->insert([
                            'id' => Str::uuid()->toString(),
                            'activity_id' => $activityId,
                            'name' => $file->getClientOriginalName(),
                            'file_type' => strtolower($file->getClientOriginalExtension()),
                            'file_size' => $file->getSize(),
                            'path' => $uploadResult['fileBlobPathName'],
                            'blob_url' => $uploadResult['fileBlobUrl'],
                            'blob_response' => json_encode($uploadResult['blobResponse']),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }

            // Notify maker & invited people: document rejected/returned
            $doc->load(['mapping.category.module', 'invitedPeople.user', 'owner', 'creator']);
            $recipientsList = collect($doc->invitedPeople)->map(function ($p) {
                if ($p->email && filter_var($p->email, FILTER_VALIDATE_EMAIL)) {
                    return strtolower(trim($p->email));
                }
                if ($p->user?->email && filter_var($p->user->email, FILTER_VALIDATE_EMAIL)) {
                    return strtolower(trim($p->user->email));
                }
                return null;
            })->filter();

            $makerEmail = strtolower(trim($doc->creator?->email ?? $doc->owner?->email ?? ''));
            if ($makerEmail && filter_var($makerEmail, FILTER_VALIDATE_EMAIL)) {
                $recipientsList->push($makerEmail);
            }

            $receivers = $recipientsList->unique()->implode(';');
            $dcImsCc   = $this->getDcImsNotificationCcEmails($user, $recipientsList->all());

            if ($receivers) {
                $html = view('documentsystem::email_templates.document_system_review', [
                    'document'         => $doc,
                    'title'            => $doc->title,
                    'pic'              => $doc->owner?->name ?? '-',
                    'action_url'       => route('doc.active.detail', $doc->id),
                    'header_title'     => 'Dokumen Dikembalikan (Returned/Rejected)',
                    'description_text' => 'Pemberitahuan: Dokumen berikut telah dikembalikan oleh peninjau untuk dilakukan revisi/perbaikan.',
                ])->render();
                $this->sendEmailAuto(
                    recipients: $receivers,
                    subject: 'AIMS - Dokumen Returned/Rejected - ' . $doc->title,
                    body: $html,
                    cc: $dcImsCc ?: null
                );
            }

            if ((string) $doc->status === '5') {
                try {
                    app(DocumentSystemService::class)->renameToBlobFinal($doc);
                } catch (\Throwable $e) {
                    \Log::error('Failed to rename blobs to FINAL_ on direct publish: ' . $e->getMessage());
                }
                $this->notifyDirectPublish($doc);
            }

            DB::commit();

            UserActivityLogService::log(
                module: 'document_system',
                action: 'reject',
                resource: 'Document',
                resourceId: $doc->id,
                description: "Menolak/Kembalikan dokumen '{$doc->document_number}': {$request->reason}",
                oldData: ['status' => $doc->fresh()->status],
                newData: $doc->toArray(),
                request: $request,
            );

            return ResponseFormatter::success($doc, 'Dokumen berhasil ditolak.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseFormatter::error('Gagal memproses penolakan: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Show document details and approval privileges via API.
     */
    public function show(string $id)
    {
        $document = Document::with(['company', 'businessProcess.head.user', 'department', 'areaManager.user', 'owner', 'creator', 'category', 'module', 'mapping.category.module', 'attachments', 'invitedPeople', 'activities.user', 'activities.attachments', 'approvedByCrsUser', 'approvedByDcImsUser'])
            ->findOrFail($id);

        // Dynamically resolve legacy UUIDs stored in email column
        foreach ($document->invitedPeople as $person) {
            if (!filter_var($person->email, FILTER_VALIDATE_EMAIL)) {
                $mgr = \App\Models\AreaManager::with('user')->find($person->email);
                if ($mgr && $mgr->user) {
                    $person->email = $mgr->user->email;
                    if (!$person->user_id) {
                        $person->user_id = $mgr->user_id;
                        $person->save();
                    }
                } else {
                    $usr = \App\Models\User::find($person->email);
                    if ($usr) {
                        $person->email = $usr->email;
                        if (!$person->user_id) {
                            $person->user_id = $usr->id;
                            $person->save();
                        }
                    }
                }
            }
        }

        $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
        $userRoles = $user ? \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_modules.slug', 'document-system')
            ->pluck('aims_roles.slug')
            ->toArray() : [];

        // Cek wewenang approval dari role spesifik atau permission matrix can_approval
        $hasApprovalPermission = $user ? \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_modules.slug', 'document-system')
            ->where('aims_permissions.can_approval', 1)
            ->exists() : false;

        $hasApprovalRole = in_array('approval_dc_ims', $userRoles) || in_array('approval_crs', $userRoles) || in_array('approval_pja', $userRoles) || $hasApprovalPermission;
        $unscopedAdmin = method_exists($user, 'isScopedByModuleRoles')
            ? ($user->isSystemAdmin() && !$user->isScopedByModuleRoles('document-system'))
            : (empty($userRoles) && in_array($user?->role ?? null, ['super_admin', 'system_admin']));
        $isSuperAdmin = in_array('super_admin', $userRoles) || in_array('system_admin', $userRoles) || $unscopedAdmin;

        $canApprove = $isSuperAdmin || $hasApprovalRole;

        $canApproveL1 = $canApprove;
        $canApproveL2 = $canApprove;
        $isCreator = $user && ($user->id === $document->user_id || $user->id === $document->created_by);
        $userDeptId = $user?->department_id ?: $user?->employee?->department_id;
        $isSameDeptDc = in_array('document_control', $userRoles) && (
            empty($document->department_id) ||
            (!empty($userDeptId) && $userDeptId === $document->department_id)
        );
        $isDcIms = in_array('approval_dc_ims', $userRoles);
        $canRevise = $isCreator || $isSuperAdmin || $isSameDeptDc || $isDcIms;

        return ResponseFormatter::success([
            'document' => $document,
            'canApproveL1' => $canApproveL1,
            'canApproveL2' => $canApproveL2,
            'canRevise' => $canRevise,
        ], 'Document retrieved successfully');
    }

    /**
     * Check if user is authorized to modify document attachments.
     */
    private function canModifyDocumentAttachments(Document $doc, $user): bool
    {
        if (!$user) return false;
        if (($user->role ?? null) === 'super_admin' || ($user->role ?? null) === 'system_admin') return true;

        $userRoles = \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_modules.slug', 'document-system')
            ->pluck('aims_roles.slug')
            ->toArray();

        if (in_array('super_admin', $userRoles) || in_array('system_admin', $userRoles)) return true;

        $docStatus = (string) $doc->status;

        // 1. Pada tahap review ('1', '3') dan prepare approval ('6'):
        // Hanya role approval_dc_ims yang berwenang mengelola lampiran secara langsung
        if (in_array($docStatus, ['1', '3', '6'])) {
            return in_array('approval_dc_ims', $userRoles);
        }

        // 2. Pada tahap Draft (status 2) atau Revisi/Return (status 4):
        // Pembuat dokumen (maker/creator), document_control, dan approval_dc_ims berwenang mengelola lampiran
        if (in_array($docStatus, ['2', '4'])) {
            $isCreator = $doc->user_id === $user->id || $doc->created_by === $user->id;
            return $isCreator 
                || in_array('document_control', $userRoles) 
                || in_array('approval_dc_ims', $userRoles)
                || $this->userHasDocumentPermission($user->id, ['can_delete', 'can_edit']);
        }

        return false;
    }

    /**
     * Helper to get the user's role slugs for the document-system module.
     */
    private function getDocumentRoles(string $userId): array
    {
        return \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->where('aims_user_roles.user_id', $userId)
            ->where('aims_modules.slug', 'document-system')
            ->pluck('aims_roles.slug')
            ->toArray();
    }

    /**
     * Resolve email recipients for submit-for-review notifications.
     * Hanya user aktif dengan role approval_dc_ims pada modul document-system.
     *
     * @param  array<int, string|null>  $excludeUserIds
     * @return array<int, string>
     */
    private function getApprovalDcImsEmails(array $excludeUserIds = []): array
    {
        $excludeUserIds = array_values(array_filter($excludeUserIds));

        return \App\Models\User::query()
            ->where('is_active', true)
            ->whereHas('documentRoles', function ($q) {
                $q->where('slug', 'approval_dc_ims')
                  ->whereHas('module', function ($mq) {
                      $mq->where('slug', 'document-system');
                  });
            })
            ->when(!empty($excludeUserIds), function ($q) use ($excludeUserIds) {
                $q->whereNotIn('id', $excludeUserIds);
            })
            ->pluck('email')
            ->filter()
            ->map(fn ($email) => strtolower(trim($email)))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Resolve email CC for submit-for-review notifications.
     * Menggabungkan daftar invitedPeople (Mengetahui) dan penanggung jawab Bisnis Proses (jika ada).
     *
     * @param  \Modules\DocumentSystem\Entities\Document  $doc
     * @param  array<int, string>  $excludeEmails  Email yang sudah masuk To / sender
     * @return string
     */
    private function getSubmitReviewCcEmails(Document $doc, array $excludeEmails = []): string
    {
        $excludeNormalized = array_map(fn($e) => strtolower(trim($e)), array_filter($excludeEmails));

        $ccList = collect($doc->invitedPeople)->pluck('email')->filter();

        // Ambil email penanggung jawab bisnis proses (head BP)
        $bpHeadEmail = $doc->businessProcess?->head?->user?->email
            ?? $doc->businessProcess?->user?->email;

        if ($bpHeadEmail) {
            $ccList->push($bpHeadEmail);
        }

        return $ccList
            ->map(fn($e) => strtolower(trim($e)))
            ->filter(fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL) && !in_array($e, $excludeNormalized, true))
            ->unique()
            ->values()
            ->implode(';');
    }

    /**
     * Resolve email CC for approvers (Approval DC IMS) so they receive a copy
     * when a document is approved, routed, or returned.
     *
     * @param  \App\Models\User|null  $actor  User who executed the action
     * @param  array<int, string>     $excludeEmails
     * @return string
     */
    private function getDcImsNotificationCcEmails(?\App\Models\User $actor = null, array $excludeEmails = []): string
    {
        $excludeNormalized = array_map(fn($e) => strtolower(trim($e)), array_filter($excludeEmails));
        $emails = collect($this->getApprovalDcImsEmails());

        if ($actor && $actor->email && filter_var($actor->email, FILTER_VALIDATE_EMAIL)) {
            $emails->push(strtolower(trim($actor->email)));
        }

        return $emails
            ->map(fn($e) => strtolower(trim($e)))
            ->filter(fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL) && !in_array($e, $excludeNormalized, true))
            ->unique()
            ->values()
            ->implode(';');
    }

    /**
     * Helper to check aims_permissions for document-system module.
     */
    private function userHasDocumentPermission(string $userId, array $permissionFields): bool
    {
        return \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
            ->where('aims_user_roles.user_id', $userId)
            ->where('aims_modules.slug', 'document-system')
            ->where(function ($q) use ($permissionFields) {
                foreach ($permissionFields as $field) {
                    $q->orWhere("aims_permissions.{$field}", 1);
                }
            })
            ->exists();
    }

    /**
     * Replace an existing attachment file with a new file.
     * Document approval workflow status is preserved without resetting.
     */
    public function replaceAttachment(Request $request, string $id)
    {
        $request->validate([
            'file' => 'required|file|max:51200',
        ]);

        $attachment = Attachment::findOrFail($id);
        $doc = Document::findOrFail($attachment->document_id);

        $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
        if (!$this->canModifyDocumentAttachments($doc, $user)) {
            return ResponseFormatter::error('Anda tidak memiliki wewenang untuk mengganti lampiran dokumen ini.', 403);
        }

        $service = app(DocumentSystemService::class);
        $uploadPath = $service->buildUploadPath($doc->mapping_id);
        $file = $request->file('file');

        $uploadResult = $service->uploadAttachment($file, $uploadPath);
        if (!$uploadResult) {
            return ResponseFormatter::error('Gagal mengunggah berkas pengganti ke penyimpanan.', 500);
        }

        $oldData = $attachment->toArray();
        $oldPath = $attachment->path;

        $attachment->update([
            'file_name'   => $file->getClientOriginalName(),
            'file_type'   => strtolower($file->getClientOriginalExtension()),
            'file_size'   => $file->getSize(),
            'path'        => $uploadResult['fileBlobPathName'],
            'blob_url'    => $uploadResult['fileBlobUrl'],
            'blob_respon' => json_encode($uploadResult['blobResponse'] ?? []),
        ]);

        $userId = $user ? $user->id : null;
        $actId = (string) \Illuminate\Support\Str::uuid();
        DB::table('document_system_activities')->insert([
            'id'          => $actId,
            'document_id' => $doc->id,
            'user_id'     => $userId,
            'activity'    => "Mengganti berkas lampiran '{$oldData['file_name']}' menjadi '{$file->getClientOriginalName()}'",
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        DB::table('document_system_activities_attachments')->insert([
            'id'            => (string) \Illuminate\Support\Str::uuid(),
            'activity_id'   => $actId,
            'name'          => $file->getClientOriginalName(),
            'file_type'     => strtolower($file->getClientOriginalExtension()),
            'file_size'     => $file->getSize(),
            'path'          => $uploadResult['fileBlobPathName'],
            'blob_url'      => $uploadResult['fileBlobUrl'],
            'blob_response' => json_encode($uploadResult['blobResponse'] ?? []),
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        // Best-effort cleanup after DB update so failed uploads never drop a live blob.
        if (!empty($oldPath) && $oldPath !== $uploadResult['fileBlobPathName']) {
            $this->deleteDocumentBlobIfUnreferenced($oldPath);
        }

        UserActivityLogService::log(
            module: 'document_system',
            action: 'update',
            resource: 'DocumentAttachment',
            resourceId: (string) $id,
            description: "Mengganti lampiran dokumen dari '{$oldData['file_name']}' menjadi '{$file->getClientOriginalName()}'",
            oldData: $oldData,
            newData: $attachment->fresh()->toArray(),
            request: $request,
        );

        return ResponseFormatter::success($attachment->fresh(), 'Lampiran berhasil diperbarui.');
    }

    /**
     * Add new attachment(s) to a document without resetting the approval workflow.
     */
    public function addAttachment(Request $request, string $id)
    {
        $request->validate([
            'file'    => 'nullable|file|max:51200',
            'files'   => 'nullable|array',
            'files.*' => 'file|max:51200',
        ]);

        $doc = Document::findOrFail($id);

        $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
        if (!$this->canModifyDocumentAttachments($doc, $user)) {
            return ResponseFormatter::error('Anda tidak memiliki wewenang untuk menambahkan lampiran pada dokumen ini.', 403);
        }

        $files = [];
        if ($request->hasFile('files')) {
            $files = $request->file('files');
        } elseif ($request->hasFile('file')) {
            $files = [$request->file('file')];
        }

        if (empty($files)) {
            return ResponseFormatter::error('Tidak ada berkas yang dipilih untuk diunggah.', 422);
        }

        $service = app(DocumentSystemService::class);
        $uploadPath = $service->buildUploadPath($doc->mapping_id);
        $createdAttachments = [];
        $userId = $user ? $user->id : null;

        foreach ($files as $file) {
            if (!$file) continue;
            $uploadResult = $service->uploadAttachment($file, $uploadPath);
            if ($uploadResult) {
                $att = Attachment::create([
                    'document_id' => $doc->id,
                    'file_name'   => $file->getClientOriginalName(),
                    'file_type'   => strtolower($file->getClientOriginalExtension()),
                    'file_size'   => $file->getSize(),
                    'path'        => $uploadResult['fileBlobPathName'],
                    'blob_url'    => $uploadResult['fileBlobUrl'],
                    'blob_respon' => json_encode($uploadResult['blobResponse'] ?? []),
                    'status'      => 1,
                ]);
                $createdAttachments[] = $att;

                $actId = (string) \Illuminate\Support\Str::uuid();
                DB::table('document_system_activities')->insert([
                    'id'          => $actId,
                    'document_id' => $doc->id,
                    'user_id'     => $userId,
                    'activity'    => "Menambahkan berkas lampiran baru: '{$file->getClientOriginalName()}'",
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);

                DB::table('document_system_activities_attachments')->insert([
                    'id'            => (string) \Illuminate\Support\Str::uuid(),
                    'activity_id'   => $actId,
                    'name'          => $file->getClientOriginalName(),
                    'file_type'     => strtolower($file->getClientOriginalExtension()),
                    'file_size'     => $file->getSize(),
                    'path'          => $uploadResult['fileBlobPathName'],
                    'blob_url'      => $uploadResult['fileBlobUrl'],
                    'blob_response' => json_encode($uploadResult['blobResponse'] ?? []),
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);

                UserActivityLogService::log(
                    module: 'document_system',
                    action: 'create',
                    resource: 'DocumentAttachment',
                    resourceId: (string) $att->id,
                    description: "Menambahkan lampiran dokumen '{$file->getClientOriginalName()}'",
                    newData: $att->toArray(),
                    request: $request,
                );
            }
        }

        return ResponseFormatter::success($createdAttachments, 'Lampiran berhasil ditambahkan.');
    }

    private function deleteDocumentBlobIfUnreferenced(?string $path): void
    {
        if (empty($path)) {
            return;
        }

        $isStillUsed = Attachment::where('path', $path)->exists()
            || DB::table('document_system_activities_attachments')->where('path', $path)->exists();

        if (!$isStillUsed) {
            deleteFromBlobStorage('aims-cntr', $path);
        }
    }

    /**
     * Delete attachment via API without resetting document status.
     */
    public function deleteAttachment(string $id)
    {
        $attachment = Attachment::findOrFail($id);
        $doc = Document::find($attachment->document_id);

        $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
        if ($doc && !$this->canModifyDocumentAttachments($doc, $user)) {
            return ResponseFormatter::error('Anda tidak memiliki wewenang untuk menghapus lampiran dokumen ini.', 403);
        }

        $oldData = $attachment->toArray();
        $oldPath = $attachment->path;
        $attachment->delete();

        $this->deleteDocumentBlobIfUnreferenced($oldPath);

        $userId = $user ? $user->id : null;
        if ($doc) {
            DB::table('document_system_activities')->insert([
                'id'          => (string) \Illuminate\Support\Str::uuid(),
                'document_id' => $doc->id,
                'user_id'     => $userId,
                'activity'    => "Menghapus berkas lampiran '{$oldData['file_name']}'",
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        UserActivityLogService::log(
            module: 'document_system',
            action: 'delete',
            resource: 'DocumentAttachment',
            resourceId: (string) $id,
            description: "Menghapus lampiran dokumen '{$oldData['file_name']}'",
            oldData: $oldData,
        );

        return ResponseFormatter::success(null, 'Lampiran berhasil dihapus.');
    }

    /**
     * Delete (soft-delete or hard-delete) one or more documents.
     */
    public function destroy(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'string',
        ]);

        $user = $request->user() ?? auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
        $isSuper = $user && in_array($user->role, ['super_admin', 'system_admin']);
        $userId = $user?->id;
        $userRoles = $userId ? $this->getDocumentRoles($userId) : [];
        if (in_array('super_admin', $userRoles) || in_array('system_admin', $userRoles)) {
            $isSuper = true;
        }

        // UAT P0-1: Restriksi delete dokumen aktif hanya untuk superuser/admin
        $activeCount = Document::whereIn('id', $request->ids)->where('status', '5')->count();
        if ($activeCount > 0 && !$isSuper) {
            return ResponseFormatter::error('Hanya superuser/admin yang berwenang menghapus dokumen aktif.', 403);
        }

        if (!$isSuper) {
            $targetDocs = Document::whereIn('id', $request->ids)->get();
            $isDcRole = in_array('document_control', $userRoles);
            $userDeptId = $user?->department_id;

            foreach ($targetDocs as $targetDoc) {
                $isCreator = $userId && ($targetDoc->user_id === $userId || $targetDoc->created_by === $userId);
                $isSameDeptDc = $isDcRole && !empty($userDeptId) && $userDeptId === $targetDoc->department_id;

                if (!$isCreator && !$isSameDeptDc) {
                    return ResponseFormatter::error('Anda tidak memiliki wewenang untuk menghapus dokumen: ' . ($targetDoc->title ?? $targetDoc->document_number), 403);
                }
            }
        }

        $deleted = 0;
        $deletedDocs = [];
        $attachmentPaths = [];
        $uncontrolledPaths = [];
        foreach ($request->ids as $id) {
            $doc = Document::find($id);
            if ($doc) {
                $deletedDocs[] = $doc->toArray();
                $attachmentPaths = array_merge(
                    $attachmentPaths,
                    \Modules\DocumentSystem\Entities\Attachment::where('document_id', $doc->id)
                        ->pluck('path')
                        ->all()
                );
                if (!empty($doc->uncontrolled_file_path)) {
                    $uncontrolledPaths[] = $doc->uncontrolled_file_path;
                }
                // Also delete related attachments records
                \Modules\DocumentSystem\Entities\Attachment::where('document_id', $doc->id)->delete();
                $doc->delete();
                $deleted++;
            }
        }

        // Delete blobs only after all selected DB rows are removed so shared revisions stay intact.
        foreach (array_unique(array_filter($attachmentPaths)) as $path) {
            $this->deleteDocumentBlobIfUnreferenced($path);
        }
        foreach (array_unique(array_filter($uncontrolledPaths)) as $path) {
            if (!Document::where('uncontrolled_file_path', $path)->exists()) {
                deleteFromBlobStorage('aims-cntr', $path);
            }
        }

        UserActivityLogService::log(
            module: 'document_system',
            action: 'delete',
            resource: 'Document',
            resourceId: implode(',', $request->ids),
            description: "Menghapus {$deleted} dokumen secara massal",
            oldData: $deletedDocs,
            request: $request,
        );

        return ResponseFormatter::success(['deleted' => $deleted], "{$deleted} dokumen berhasil dihapus.");
    }

    /**
     * Export safety documents to Excel with chronological revision dates.
     */
    public function export(Request $request)
    {
        $idsStr = $request->query('ids');
        $ids = $idsStr ? explode(',', $idsStr) : [];

        $query = Document::with(['company', 'businessProcess.head', 'department.head', 'areaManager.user', 'owner']);
        if (!empty($ids)) {
            $query->whereIn('id', $ids);
        } else {
            // Default to active, expired, and obsolete documents/revisions
            $query->whereIn('status', ['5', '7', '8']);

            $this->applyDocumentListFilters($query, $request);
        }
        $docs = $query->get();

        $documents = [];
        $maxRevisionCol = 0;

        foreach ($docs as $doc) {
            // Find all revision history by tracing related_document_id back to revision 0
            $historyDocs = [];
            $current = $doc;
            while ($current) {
                $historyDocs[] = $current;
                if ($current->related_document_id) {
                    $current = Document::find($current->related_document_id);
                } else {
                    $current = null;
                }
            }

            // Sort by revision ascending to make sure they are in order: Rev 0, Rev 1, Rev 2...
            usort($historyDocs, function($a, $b) {
                return (int)$a->revision <=> (int)$b->revision;
            });

            // The creation date of the earliest revision (Rev 0) is the "Tanggal Pembuatan"
            $firstDocCreated = count($historyDocs) > 0 ? $historyDocs[0]->doc_created : $doc->doc_created;

            // Revision dates are for Rev 1, Rev 2, etc. (excluding Rev 0)
            $revisionDates = [];
            if (count($historyDocs) > 1) {
                for ($i = 1; $i < count($historyDocs); $i++) {
                    $revisionDates[] = $historyDocs[$i]->doc_created ? $historyDocs[$i]->doc_created->format('d/m/Y') : '';
                }
            }

            $maxRevisionCol = max($maxRevisionCol, count($revisionDates));

            $documents[] = [
                'id' => $doc->id,
                'title' => $doc->title,
                'document_number' => $doc->document_number,
                'win' => $doc->sop_add_win,
                'form' => $doc->sop_add_form,
                'pic' => $this->resolvePenanggungJawabName($doc),
                'revision' => $doc->revision ?? 0,
                'first_doc_created' => $firstDocCreated ? $firstDocCreated->format('d/m/Y') : '-',
                'revision_date' => $revisionDates,
                'parent_document' => $doc->parent_document,
                'document_level' => $doc->document_level,
                'children' => [],
            ];
        }

        // Standard grouping/sorting logic matching aims export
        $doc_ts = collect($documents)->filter(function ($item) {
            return $item['document_level'] == 'TS';
        });
        $doc_mn = collect($documents)->filter(function ($item) {
            return $item['document_level'] == 'MN';
        })->all();
        $sop_doc = collect($documents)->filter(function ($item) {
            return $item['document_level'] == 'SOP';
        })->all();
        $doc_win = collect($documents)->filter(function ($item) {
            return $item['document_level'] == 'WIN';
        })->all();
        $doc_form = collect($documents)->filter(function ($item) {
            return $item['document_level'] == 'FORM';
        })->all();

        $sortedDocs = collect($doc_mn)
            ->merge($sop_doc)
            ->merge($doc_ts)
            ->merge($doc_win)
            ->merge($doc_form);

        $data = [];
        $children = collect($sortedDocs)->filter(function ($item) {
            return $item['parent_document'] != null;
        })->all();
        $parentDocs = collect($sortedDocs)->filter(function ($item) {
            return $item['parent_document'] == null;
        })->all();

        $combine = [];
        if (count($children) > 0) {
            $win_child = collect($children)->filter(function ($item) {
                return $item['win'] != null;
            });
            $form_child = collect($children)->filter(function ($item) {
                return $item['form'] != null;
            });
            $combine_child = collect($win_child)->merge($form_child);
            $combine = collect($parentDocs)->map(function ($item) use ($combine_child) {
                $id = $item['id'];
                $item['children'] = collect($combine_child)->filter(function ($i) use ($id) {
                    return $i['parent_document'] == $id;
                })->all();

                return $item;
            })->values();
        }

        if (count($combine) == 0) {
            $data = $parentDocs;
        } else {
            $data = $combine;
        }
        if (count($data) == 0) {
            $data = $children;
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \Modules\DocumentSystem\Exports\DocumentSystemExport($data, $maxRevisionCol),
            'Dokumen Induk - ' . date('Y-m-d') . '.xlsx'
        );
    }

    /**
     * Download Excel template for document updates.
     */
    public function exportTemplate(Request $request)
    {
        $idsStr = $request->query('ids');
        $ids = $idsStr ? explode(',', $idsStr) : [];

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \Modules\DocumentSystem\Exports\DocumentTemplateExport($ids),
            'Template_Update_Dokumen_' . date('Y-m-d') . '.xlsx'
        );
    }

    /**
     * Import Excel file to update existing documents in database.
     */
    public function importUpdate(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:10240'
        ]);

        try {
            $importer = new \Modules\DocumentSystem\Imports\DocumentImportUpdate();
            \Maatwebsite\Excel\Facades\Excel::import($importer, $request->file('file'));

            return ResponseFormatter::success(
                ['updated_count' => $importer->getUpdatedCount()],
                'Berhasil memperbarui ' . $importer->getUpdatedCount() . ' dokumen dari file Excel.'
            );
        } catch (\Exception $e) {
            return ResponseFormatter::error(
                'Gagal memproses file Excel: ' . $e->getMessage(),
                500
            );
        }
    }
}
