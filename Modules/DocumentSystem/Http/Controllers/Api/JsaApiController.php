<?php

namespace Modules\DocumentSystem\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Services\UserActivityLogService;
use App\Traits\SendsEmail;
use Illuminate\Http\Request;
use Modules\DocumentSystem\Entities\JsaDocument;
use Modules\DocumentSystem\Entities\JsaDocumentActivity;
use Modules\DocumentSystem\Entities\JsaDocumentPeople;
use Modules\DocumentSystem\Entities\JsaDocumentAttachment;
use Modules\DocumentSystem\Services\DocumentSystemService;

class JsaApiController extends Controller
{
    use SendsEmail;
    /**
     * List all JSA documents
     */
    public function index(Request $request)
    {
        $query = JsaDocument::with(['activities', 'people', 'attachments', 'company', 'businessProcess', 'department', 'user', 'creator'])
            ->where('is_obsolate', false);

        if ($request->boolean('is_obsolete', false)) {
            // Obsolete archive
            $query = JsaDocument::with(['activities', 'people', 'attachments', 'company', 'businessProcess', 'department', 'user', 'creator'])
                ->where('is_obsolate', true);
        } elseif ($request->boolean('is_draft', false)) {
            // Draft & Rejected documents both appear in Draft tab (UAT P0-3)
            $query->whereIn('status', [JsaDocument::DRAFT, JsaDocument::REJECTED]);
            $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
            if ($user && $user->id) {
                $query->where(function ($q) use ($user) {
                    $q->where('created_by', $user->id)
                      ->orWhere('user_id', $user->id);
                });
            }
        } elseif ($request->boolean('is_approval', false)) {
            // Approval JSA: Waiting for approval (Status 2: PENDING_REVIEW)
            $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
            $query->where('status', JsaDocument::PENDING_REVIEW);
            if ($user && !in_array($user->role, ['super_admin', 'system_admin'])) {
                $userRoles = \DB::table('aims_user_roles')
                    ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
                    ->where('aims_user_roles.user_id', $user->id)
                    ->pluck('aims_roles.slug')
                    ->toArray();
                $hasApprovalRole = in_array('approval_dc_ims', $userRoles) || in_array('approval_crs', $userRoles) || in_array('approval_pja', $userRoles);
                if (!$hasApprovalRole) {
                    $query->where(function($q) use ($user) {
                        $q->whereHas('people', function($pq) use ($user) {
                            $pq->where('user_id', $user->id)
                              ->orWhere('email', $user->email);
                        })->orWhere('area_manager_id', $user->id);
                    });
                }
            }
        } elseif ($request->boolean('is_ongoing', false)) {
            // JSA On Review & Draft merged workflow: tampilkan dokumen milik user yang sedang draft, rejected, atau pending review
            $query->whereIn('status', [JsaDocument::DRAFT, JsaDocument::PENDING_REVIEW, JsaDocument::REJECTED])
                ->where('is_obsolate', false);
            $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
            if ($user && $user->id) {
                $query->where(function ($q) use ($user) {
                    $q->where('created_by', $user->id)
                      ->orWhere('user_id', $user->id)
                      ->orWhereHas('people', function ($pq) use ($user) {
                          $pq->where('user_id', $user->id);
                          if ($user->email) {
                              $pq->orWhere('email', $user->email);
                          }
                      });
                });
            }
        } elseif ($request->has('status') && $request->status !== '') {
            // Specific status filter
            $query->where('status', $request->status);
        } else {
            // Default: Active JSA — only active (5) and non-obsolete
            $query->where('status', JsaDocument::ACTIVE);
        }

        // Search query (global search)
        $search = $request->query('search');
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('document_number', 'like', "%{$search}%");
            });
        }

        // Column-wise searches
        if ($request->filled('filter_company')) {
            $comp = $request->query('filter_company');
            $query->whereHas('company', function ($q) use ($comp) {
                if (\Illuminate\Support\Str::isUuid($comp)) {
                    $selected = \App\Models\Company::find($comp);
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

        if ($request->filled('filter_department')) {
            $dept = $request->query('filter_department');
            $query->whereHas('department', function ($q) use ($dept) {
                $q->where('name', 'like', "%{$dept}%");
            });
        }

        if ($request->filled('filter_pic')) {
            $pic = $request->query('filter_pic');
            $query->whereHas('user', function ($q) use ($pic) {
                $q->where('name', 'like', "%{$pic}%");
            });
        }

        if ($request->filled('filter_title')) {
            $query->where('title', 'like', '%' . $request->query('filter_title') . '%');
        }

        if ($request->filled('filter_document_number')) {
            $query->where('document_number', 'like', '%' . $request->query('filter_document_number') . '%');
        }

        if ($request->filled('filter_detail_location')) {
            $query->where('detail_location', 'like', '%' . $request->query('filter_detail_location') . '%');
        }

        if ($request->filled('filter_status')) {
            $statusVal = $request->query('filter_status');
            $STATUS_MAP = [
                'draft' => '1',
                'pending review' => '2',
                'rejected' => '3',
                'active' => '5',
            ];
            $mappedStatus = $STATUS_MAP[strtolower($statusVal)] ?? null;
            if ($mappedStatus) {
                $query->where('status', $mappedStatus);
            } else {
                $query->where('status', 'like', '%' . $statusVal . '%');
            }
        }

        $query->latest();

        if ($request->has('page') || $request->has('limit')) {
            $limit = $request->query('limit', 10);
            $documents = $query->paginate($limit);
        } else {
            $documents = $query->get();
        }

        return ResponseFormatter::success($documents, 'JSA documents retrieved successfully');
    }

    /**
     * Store new JSA document
     */
    public function store(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'title'       => 'required|string|max:255',
            'work_type'   => 'nullable|string',
            'location'    => 'required|string',
            'company_id'  => 'required',
        ], [
            'title.required'      => 'Judul JSA wajib diisi.',
            'company_id.required' => 'Perusahaan wajib dipilih.',
            'location.required'   => 'Detail Lokasi wajib diisi.',
        ]);

        if ($validator->fails()) {
            return ResponseFormatter::error($validator->errors(), 422);
        }

        $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
        $userId = $user ? $user->id : null;

        $businessProcessId = $request->input('business_process_id') ?: $request->input('department_id') ?: null;
        $departmentId      = $request->input('department_id') ?: null;

        $documentNumber = $request->document_number;
        if (empty($documentNumber)) {
            $companyCode = 'MAC';
            if ($request->company_id) {
                $comp = \App\Models\Company::find($request->company_id);
                if ($comp) {
                    $companyCode = $comp->document_code ?: substr(strtoupper($comp->company_name), 0, 3);
                }
            }

            $deptCode = 'MIS';
            if ($businessProcessId) {
                $bp = \App\Models\BusinessProcess::find($businessProcessId) ?? \App\Models\Department::find($businessProcessId);
                if ($bp) {
                    $deptCode = $bp->document_code ?: $bp->code ?: substr(strtoupper($bp->name), 0, 3);
                }
            }

            $prefix = "JSA-{$companyCode}-{$deptCode}-";
            $count = JsaDocument::where('document_number', 'like', "{$prefix}%")->count();
            $nextNum = str_pad($count + 1, 3, '0', STR_PAD_LEFT);
            $documentNumber = "{$prefix}{$nextNum}";
        }

        $doc = JsaDocument::create([
            'title'               => $request->title,
            'description'         => $request->description,
            'doc_created'         => $request->doc_created ? date('Y-m-d H:i:s', strtotime($request->doc_created)) : now(),
            'company_id'          => $request->company_id ?: null,
            'business_process_id' => $businessProcessId ?: null,
            'department_id'       => $departmentId ?: null,
            'status'              => $request->status ?? '1', // 1 = Draft
            'detail_location'     => $request->location ?: null,
            'document_number'     => $documentNumber,
            'revision'            => $request->revision ?? '0',
            'user_id'             => $userId,
            'created_by'          => $userId,
            'area_manager_id'     => $request->area_manager_id ?: null,
        ]);

        JsaDocumentActivity::create([
            'document_id'     => $doc->id,
            'user_id'         => $userId,
            'status_document' => 'Dibuat',
            'description'     => "Membuat dokumen JSA baru '{$doc->title}' ({$doc->document_number})",
        ]);

        if ($request->has('invited_emails')) {
            $invitedEmails = $request->input('invited_emails', []);
            foreach ($invitedEmails as $email) {
                if ($email) {
                    $userObj = \App\Models\User::where('email', $email)->first();
                    JsaDocumentPeople::create([
                        'document_id' => $doc->id,
                        'email' => $email,
                        'user_id' => $userObj ? $userObj->id : null,
                        'type' => 1,
                        'is_notify_email' => true,
                    ]);
                }
            }
        }

        if ($request->hasFile('files')) {
            $service = app(DocumentSystemService::class);
            foreach ($request->file('files') as $file) {
                $uploadResult = $service->uploadAttachment($file, 'jsa');
                if ($uploadResult) {
                    JsaDocumentAttachment::create([
                        'jsa_document_id' => $doc->id,
                        'file_path'       => $uploadResult['fileBlobPathName'],
                        'blob_url'        => $uploadResult['fileBlobUrl'],
                        'blob_respon'     => json_encode($uploadResult['blobResponse']),
                    ]);
                }
            }
        }

        UserActivityLogService::log(
            module: 'document_system',
            action: 'create',
            resource: 'JsaDocument',
            resourceId: $doc->id,
            description: "Membuat JSA baru '{$doc->document_number} - {$doc->title}'",
            newData: $doc->toArray(),
            request: $request,
        );

        return ResponseFormatter::success($doc, 'JSA berhasil dibuat.');
    }

    /**
     * Update JSA document
     */
    public function update(Request $request, string $id)
    {
        $doc = JsaDocument::findOrFail($id);

        $validator = \Validator::make($request->all(), [
            'title'       => 'sometimes|required|string|max:255',
            'work_type'   => 'nullable|string',
            'location'    => 'sometimes|required|string',
            'company_id'  => 'sometimes|required',
        ], [
            'title.required'      => 'Judul JSA wajib diisi.',
            'company_id.required' => 'Perusahaan wajib dipilih.',
            'location.required'   => 'Detail Lokasi wajib diisi.',
        ]);

        if ($validator->fails()) {
            return ResponseFormatter::error($validator->errors(), 422);
        }

        $user = $request->user() ?? auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
        $userId = $user ? $user->id : null;

        $oldData = $doc->toArray();

        $businessProcessId = $request->input('business_process_id') ?: ($request->has('business_process_id') ? null : $doc->business_process_id);
        $departmentId      = $request->input('department_id') ?: ($request->has('department_id') ? null : $doc->department_id);

        $doc->update([
            'title'               => $request->title ?? $doc->title,
            'description'         => $request->description ?? $doc->description,
            'doc_created'         => $request->doc_created ? date('Y-m-d H:i:s', strtotime($request->doc_created)) : $doc->doc_created,
            'company_id'          => $request->company_id ?: $doc->company_id,
            'business_process_id' => $businessProcessId ?: null,
            'department_id'       => $departmentId ?: null,
            'status'              => $request->status ?? $doc->status,
            'detail_location'     => $request->location ?? $doc->detail_location,
            'revision'            => $request->revision ?? $doc->revision,
            'user_id'             => $doc->user_id ?? $userId,
            'created_by'          => $doc->created_by ?? $userId,
            'area_manager_id'     => $request->area_manager_id ?: $doc->area_manager_id,
        ]);

        if ($request->has('invited_emails') || $request->has('has_invited_emails')) {
            JsaDocumentPeople::where('document_id', $doc->id)->delete();
            $invitedEmails = $request->input('invited_emails', []);
            if (is_array($invitedEmails)) {
                foreach ($invitedEmails as $email) {
                    if ($email) {
                        $userObj = \App\Models\User::where('email', $email)->first();
                        JsaDocumentPeople::create([
                            'document_id' => $doc->id,
                            'email' => $email,
                            'user_id' => $userObj ? $userObj->id : null,
                            'type' => 1,
                            'is_notify_email' => true,
                        ]);
                    }
                }
            }
        }

        if ($request->hasFile('files')) {
            $service = app(DocumentSystemService::class);
            foreach ($request->file('files') as $file) {
                $uploadResult = $service->uploadAttachment($file, 'jsa');
                if ($uploadResult) {
                    JsaDocumentAttachment::create([
                        'jsa_document_id' => $doc->id,
                        'file_path'       => $uploadResult['fileBlobPathName'],
                        'blob_url'        => $uploadResult['fileBlobUrl'],
                        'blob_respon'     => json_encode($uploadResult['blobResponse']),
                    ]);
                }
            }
        }

        UserActivityLogService::log(
            module: 'document_system',
            action: 'update',
            resource: 'JsaDocument',
            resourceId: $doc->id,
            description: "Memperbarui JSA '{$doc->document_number} - {$doc->title}'",
            oldData: $oldData,
            newData: $doc->fresh()->toArray(),
            request: $request,
        );

        return ResponseFormatter::success($doc, 'JSA berhasil diperbarui.');
    }

    private function deleteJsaBlobIfUnreferenced(?string $path): void
    {
        if (!empty($path) && !JsaDocumentAttachment::where('file_path', $path)->exists()) {
            deleteFromBlobStorage('aims-cntr', $path);
        }
    }

    /**
     * Delete JSA document
     */
    public function destroy(string $id)
    {
        $doc = JsaDocument::findOrFail($id);
        $oldData = $doc->toArray();
        $paths = JsaDocumentAttachment::where('jsa_document_id', $doc->id)
            ->pluck('file_path')
            ->filter()
            ->unique()
            ->all();

        // Also delete related attachments records
        JsaDocumentAttachment::where('jsa_document_id', $doc->id)->delete();

        $doc->delete();

        foreach ($paths as $path) {
            $this->deleteJsaBlobIfUnreferenced($path);
        }

        UserActivityLogService::log(
            module: 'document_system',
            action: 'delete',
            resource: 'JsaDocument',
            resourceId: (string) $id,
            description: "Menghapus JSA '{$oldData['document_number']} - {$oldData['title']}'",
            oldData: $oldData,
        );

        return ResponseFormatter::success(null, 'JSA berhasil dihapus.');
    }

    /**
     * Delete JSA attachment
     */
    public function deleteAttachment(string $id)
    {
        $attachment = JsaDocumentAttachment::findOrFail($id);
        $oldPath = $attachment->file_path;
        $attachment->delete();

        $this->deleteJsaBlobIfUnreferenced($oldPath);

        return ResponseFormatter::success(null, 'Lampiran JSA berhasil dihapus.');
    }

    /**
     * Show JSA document details
     */
    public function show(string $id)
    {
        $document = JsaDocument::with(['company', 'businessProcess', 'department', 'user', 'creator', 'parent', 'attachments', 'people.user', 'activities.user'])
            ->findOrFail($id);

        $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
        if (!$user) {
            return ResponseFormatter::success([
                'document' => $document,
                'canApprove' => false,
            ], 'JSA document retrieved successfully');
        }

        $userRoles = \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_modules.slug', 'document-system')
            ->pluck('aims_roles.slug')
            ->toArray();

        // Cek permission can_approval di modul document-system untuk JSA
        $hasApprovalPermission = \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->join('aims_permissions', 'aims_roles.id', '=', 'aims_permissions.role_id')
            ->join('aims_menus', 'aims_permissions.menu_id', '=', 'aims_menus.id')
            ->where('aims_user_roles.user_id', $user->id)
            ->where('aims_modules.slug', 'document-system')
            ->whereIn('aims_menus.slug', ['doc.jsa.approval', 'doc.jsa', 'doc.approval'])
            ->where('aims_permissions.can_approval', 1)
            ->exists();

        $unscopedAdmin = method_exists($user, 'isScopedByModuleRoles')
            ? ($user->isSystemAdmin() && !$user->isScopedByModuleRoles('document-system'))
            : (empty($userRoles) && in_array($user->role ?? null, ['super_admin', 'system_admin']));

        // Role creator JSA atau document_control saja (Maker) TIDAK BOLEH approve JSA
        $isMakerOnly = (in_array('creator_jsa', $userRoles) || in_array('document_control', $userRoles)) && !$hasApprovalPermission;

        $canApprove = !$isMakerOnly && ($hasApprovalPermission || $unscopedAdmin);

        $isCreator = $user && ($user->id === $document->user_id || $user->id === $document->created_by);
        $isDocumentSystemAdmin = in_array('system_admin', $userRoles)
            || in_array('super_admin', $userRoles)
            || $unscopedAdmin;
        $canRevise = $isCreator || $isDocumentSystemAdmin;

        return ResponseFormatter::success([
            'document' => $document,
            'canApprove' => (bool) $canApprove,
            'canRevise' => (bool) $canRevise,
        ], 'JSA document retrieved successfully');
    }

    /**
     * Submit JSA for review (DRAFT / REJECTED → PENDING_REVIEW)
     */
    public function submitForReview(string $id)
    {
        $doc = JsaDocument::findOrFail($id);

        if (!in_array((string)$doc->status, [JsaDocument::DRAFT, JsaDocument::REJECTED])) {
            return ResponseFormatter::error('Dokumen bukan berstatus Draft atau Rejected.', 422);
        }

        $validator = \Validator::make($doc->toArray(), [
            'title'           => 'required',
            'company_id'      => 'required',
            'detail_location' => 'required',
        ], [
            'title.required'           => 'Judul JSA wajib diisi sebelum diajukan review.',
            'company_id.required'      => 'Perusahaan wajib dipilih sebelum diajukan review.',
            'detail_location.required' => 'Detail Lokasi wajib diisi sebelum diajukan review.',
        ]);

        if ($validator->fails()) {
            return ResponseFormatter::error($validator->errors(), 422);
        }

        // Validasi: Masa berlaku JSA 30 hari dari tanggal pembuatan dokumen
        $docCreated = $doc->doc_created ? \Carbon\Carbon::parse($doc->doc_created) : ($doc->created_at ? \Carbon\Carbon::parse($doc->created_at) : null);
        if ($docCreated && $docCreated->copy()->addDays(30)->isPast()) {
            return ResponseFormatter::error(
                'Masa berlaku JSA telah berakhir (masa berlaku 30 hari berakhir pada ' .
                $docCreated->copy()->addDays(30)->format('d/m/Y') . '). Silakan perbarui tanggal pembuatan dokumen sebelum mengajukan review.',
                422
            );
        }

        $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();

        $doc->update(['status' => JsaDocument::PENDING_REVIEW]);

        JsaDocumentActivity::create([
            'document_id'     => $doc->id,
            'user_id'         => $user?->id,
            'status_document' => 'Submitted for Review',
            'description'     => 'Dokumen dikirim untuk direview.',
        ]);

        // Notify reviewers (approvers & invited people)
        $doc->load([
            'people.user',
            'user',
            'creator',
            'company',
            'department',
            'businessProcess.head.user',
            'businessProcess.user',
            'activities.user',
        ]);

        $toEmails  = $this->getJsaReviewRecipients($doc, $user?->id);
        $receivers = implode(';', $toEmails);
        $cc        = $this->getJsaCcEmails($doc, $toEmails);

        \Illuminate\Support\Facades\Log::info('JSA submit-for-review recipients', [
            'document_id' => $doc->id,
            'to'          => $toEmails,
            'cc'          => $cc,
        ]);

        $shouldSendEmail = app()->isProduction() || env('JSA_ENABLE_EMAIL', false);
        if ($receivers && $shouldSendEmail) {
            $html = view('documentsystem::email_templates.jsa_review', [
                'document'         => $doc,
                'title'            => $doc->title,
                'pic'              => $doc->creator?->name ?? $doc->user?->name ?? '-',
                'action_url'       => url('/document-system/jsa/detail/' . $doc->id),
                'header_title'     => 'Dokumen JSA Submitted for Review',
                'description_text' => "Dokumen Job Safety Analysis '{$doc->title}' ({$doc->document_number}) telah diajukan untuk proses review dan persetujuan.",
            ])->render();

            $this->sendEmailAuto(
                recipients: $receivers,
                subject: 'AIMS - JSA Submitted for Review - ' . $doc->title,
                body: $html,
                cc: $cc
            );
        }

        UserActivityLogService::log(
            module: 'document_system',
            action: 'submit',
            resource: 'JsaDocument',
            resourceId: $doc->id,
            description: "Mengirim JSA untuk direview '{$doc->document_number}'",
            oldData: ['status' => JsaDocument::DRAFT],
            newData: $doc->fresh()->toArray(),
        );

        return ResponseFormatter::success($doc, 'Dokumen berhasil dikirim untuk review.');
    }

    /**
     * Approve JSA (PENDING_REVIEW → ACTIVE)
     */
    public function approve(Request $request, string $id)
    {
        $doc = JsaDocument::findOrFail($id);

        if ((string)$doc->status !== JsaDocument::PENDING_REVIEW) {
            return ResponseFormatter::error('Dokumen bukan berstatus Pending Review.', 422);
        }

        // Validasi: Masa berlaku JSA 30 hari dari tanggal pembuatan dokumen
        $docCreated = $doc->doc_created ? \Carbon\Carbon::parse($doc->doc_created) : ($doc->created_at ? \Carbon\Carbon::parse($doc->created_at) : null);
        if ($docCreated && $docCreated->copy()->addDays(30)->isPast()) {
            return ResponseFormatter::error(
                'Masa berlaku JSA telah berakhir (masa berlaku 30 hari berakhir pada ' .
                $docCreated->copy()->addDays(30)->format('d/m/Y') . '). Dokumen ini tidak dapat disetujui. Silakan perbarui tanggal dokumen atau buat revisi baru.',
                422
            );
        }

        $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();

        $doc->update(['status' => JsaDocument::ACTIVE]);

        JsaDocumentActivity::create([
            'document_id'     => $doc->id,
            'user_id'         => $user?->id,
            'status_document' => 'Document Approved',
            'description'     => $request->input('notes', 'Dokumen telah disetujui dan diaktifkan.'),
        ]);

        // Notify maker & invited people: JSA approved
        $doc->load([
            'people.user',
            'user',
            'creator',
            'company',
            'department',
            'businessProcess.head.user',
            'businessProcess.user',
            'activities.user',
        ]);

        $toEmails = collect($doc->people)->pluck('email')
            ->push($doc->creator?->email, $doc->user?->email)
            ->map(fn($e) => strtolower(trim($e)))
            ->filter(fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();

        $receivers = implode(';', $toEmails);
        $cc        = $this->getJsaCcEmails($doc, $toEmails);

        $shouldSendEmail = app()->isProduction() || env('JSA_ENABLE_EMAIL', false);
        if ($receivers && $shouldSendEmail) {
            $html = view('documentsystem::email_templates.jsa_review', [
                'document'         => $doc,
                'title'            => $doc->title,
                'pic'              => $doc->creator?->name ?? $doc->user?->name ?? '-',
                'action_url'       => url('/document-system/jsa/detail/' . $doc->id),
                'header_title'     => 'Dokumen JSA Disetujui (Approved & Active)',
                'description_text' => "Kabar baik! Dokumen Job Safety Analysis '{$doc->title}' ({$doc->document_number}) telah disetujui dan kini berstatus aktif.",
            ])->render();

            $this->sendEmailAuto(
                recipients: $receivers,
                subject: 'AIMS - JSA Disetujui & Aktif - ' . $doc->title,
                body: $html,
                cc: $cc
            );
        }

        UserActivityLogService::log(
            module: 'document_system',
            action: 'approve',
            resource: 'JsaDocument',
            resourceId: $doc->id,
            description: "Menyetujui JSA '{$doc->document_number}'",
            oldData: ['status' => JsaDocument::PENDING_REVIEW],
            newData: $doc->fresh()->toArray(),
            request: $request,
        );

        return ResponseFormatter::success($doc, 'Dokumen berhasil disetujui.');
    }

    /**
     * Reject JSA (PENDING_REVIEW → REJECTED)
     */
    public function reject(Request $request, string $id)
    {
        $request->validate([
            'description' => 'required|string|max:500',
            'files'       => 'nullable|array',
            'files.*'     => 'file',
        ], [
            'description.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $doc = JsaDocument::findOrFail($id);

        if ((string)$doc->status !== JsaDocument::PENDING_REVIEW) {
            return ResponseFormatter::error('Dokumen bukan berstatus Pending Review.', 422);
        }

        $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();

        $doc->update(['status' => JsaDocument::REJECTED]);

        // Notify maker: JSA rejected/returned
        $doc->load([
            'people.user',
            'user',
            'creator',
            'company',
            'department',
            'businessProcess.head.user',
            'businessProcess.user',
            'activities.user',
        ]);

        $toEmails = collect($doc->people)->pluck('email')
            ->push($doc->creator?->email, $doc->user?->email)
            ->map(fn($e) => strtolower(trim($e)))
            ->filter(fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();

        $receivers = implode(';', $toEmails);
        $cc        = $this->getJsaCcEmails($doc, $toEmails);

        $shouldSendEmail = app()->isProduction() || env('JSA_ENABLE_EMAIL', false);
        if ($receivers && $shouldSendEmail) {
            $html = view('documentsystem::email_templates.jsa_review', [
                'document'         => $doc,
                'title'            => $doc->title,
                'pic'              => $doc->creator?->name ?? $doc->user?->name ?? '-',
                'action_url'       => url('/document-system/jsa/detail/' . $doc->id),
                'header_title'     => 'Dokumen JSA Dikembalikan untuk Revisi (Rejected)',
                'description_text' => "Dokumen Job Safety Analysis '{$doc->title}' ({$doc->document_number}) telah ditolak dan dikembalikan untuk revisi.",
                'reason'           => $request->description,
            ])->render();

            $this->sendEmailAuto(
                recipients: $receivers,
                subject: 'AIMS - JSA Dikembalikan untuk Revisi - ' . $doc->title,
                body: $html,
                cc: $cc
            );
        }

        UserActivityLogService::log(
            module: 'document_system',
            action: 'reject',
            resource: 'JsaDocument',
            resourceId: $doc->id,
            description: "Menolak JSA: {$request->description}",
            oldData: ['status' => JsaDocument::PENDING_REVIEW],
            newData: $doc->fresh()->toArray(),
            request: $request,
        );

        $uploadedAttachments = [];
        if ($request->hasFile('files')) {
            $service = app(DocumentSystemService::class);
            foreach ($request->file('files') as $file) {
                $uploadResult = $service->uploadAttachment($file, 'jsa_activities');
                if ($uploadResult) {
                    $uploadedAttachments[] = [
                        'id'        => \Illuminate\Support\Str::uuid()->toString(),
                        'file_name' => $file->getClientOriginalName(),
                        'file_type' => strtolower($file->getClientOriginalExtension()),
                        'file_size' => $file->getSize(),
                        'path'      => $uploadResult['fileBlobPathName'],
                        'blob_url'  => $uploadResult['blobUrl'] ?? null,
                    ];
                }
            }
        }

        JsaDocumentActivity::create([
            'document_id'     => $doc->id,
            'user_id'         => $user?->id,
            'status_document' => 'Document Rejected',
            'description'     => $request->input('description'),
            'attachments'     => $uploadedAttachments,
        ]);

        return ResponseFormatter::success($doc, 'Dokumen berhasil ditolak.');
    }

    /**
     * Resolve email recipients for JSA submit-for-review notifications.
     */
    private function getJsaReviewRecipients(JsaDocument $doc, ?string $actorId = null): array
    {
        $excludeIds = array_values(array_filter([$doc->user_id, $doc->created_by, $actorId]));

        // 1. Approvers dengan role approval_dc_ims, approval_crs, approval_pja pada modul document-system
        $approverEmails = \App\Models\User::query()
            ->where('is_active', true)
            ->whereHas('documentRoles', function ($q) {
                $q->whereIn('slug', ['approval_dc_ims', 'approval_crs', 'approval_pja'])
                  ->whereHas('module', function ($mq) {
                      $mq->where('slug', 'document-system');
                  });
            })
            ->when(!empty($excludeIds), fn ($q) => $q->whereNotIn('id', $excludeIds))
            ->pluck('email')
            ->filter()
            ->all();

        // 2. Undangan / Mengetahui (people)
        $invitedEmails = collect($doc->people)->pluck('email')->filter()->all();

        return collect(array_merge($approverEmails, $invitedEmails))
            ->map(fn($e) => strtolower(trim($e)))
            ->filter(fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Resolve CC emails for JSA (Head Bisnis Proses).
     */
    private function getJsaCcEmails(JsaDocument $doc, array $excludeEmails = []): ?string
    {
        $excludeNormalized = array_map(fn($e) => strtolower(trim($e)), array_filter($excludeEmails));

        $bpHeadEmail = $doc->businessProcess?->head?->user?->email
            ?? $doc->businessProcess?->user?->email;

        if ($bpHeadEmail && filter_var($bpHeadEmail, FILTER_VALIDATE_EMAIL)) {
            $cleaned = strtolower(trim($bpHeadEmail));
            if (!in_array($cleaned, $excludeNormalized, true)) {
                return $cleaned;
            }
        }

        return null;
    }
}

