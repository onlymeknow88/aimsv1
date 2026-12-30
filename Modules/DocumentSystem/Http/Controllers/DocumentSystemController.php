<?php

namespace Modules\DocumentSystem\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\DocumentSystem\Entities\Document;
use Modules\DocumentSystem\Entities\JsaDocument;
use Modules\DocumentSystem\Entities\PtwDocument;
use Modules\DocumentSystem\Entities\Module;
use Modules\DocumentSystem\Entities\Category;
use Modules\DocumentSystem\Entities\Mapping;
use Illuminate\Support\Facades\DB;

class DocumentSystemController extends Controller
{
    /**
     * Display the dashboard statistics.
     */
    public function index()
    {
        $stats = [
            'active_docs'   => Document::whereIn('status', ['5', '7'])->count(),
            'ongoing_docs'  => Document::whereIn('status', ['1', '3', '4', '6'])->count(),
            'draft_docs'    => Document::where('status', '2')->count(),
            'obsolete_docs' => Document::where('status', '8')->count(),
            'jsa_active'    => JsaDocument::where('status', '5')->count(),
            'ptw_active'    => PtwDocument::where('status', '5')->count(),
        ];

        return inertia('DocumentSystem/Index', [
            'stats' => $stats
        ]);
    }

    /**
     * Document Maker page (Draft + Active + Expired).
     */
    public function maker()
    {
        $documents = Document::whereIn('status', ['5', '7'])
            ->where('is_obsolate', false)
            ->with(['company', 'businessProcess', 'department', 'owner', 'mapping.category.module', 'attachments'])
            ->latest()
            ->get();

        return inertia('DocumentSystem/Maker/Index', [
            'documents' => $documents
        ]);
    }

    private function userCanDirectPublish(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }
        $userRoles = \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->where('aims_user_roles.user_id', (string) $user->id)
            ->where('aims_modules.slug', 'document-system')
            ->pluck('aims_roles.slug')
            ->toArray();

        $unscopedAdmin = method_exists($user, 'isScopedByModuleRoles')
            ? ($user->isSystemAdmin() && !$user->isScopedByModuleRoles('document-system'))
            : (empty($userRoles) && in_array($user->role ?? null, ['super_admin', 'system_admin']));

        return in_array('approval_dc_ims', $userRoles)
            || in_array('system_admin', $userRoles)
            || in_array('super_admin', $userRoles)
            || $unscopedAdmin;
    }

    /**
     * Create document form page.
     */
    public function create()
    {
        return inertia('DocumentSystem/Maker/Create', [
            'canDirectPublish' => $this->userCanDirectPublish(),
        ]);
    }

    /**
     * Edit document form page.
     */
    public function edit($id)
    {
        $document = Document::with(['company', 'businessProcess', 'department', 'owner', 'category', 'module', 'mapping.category.module', 'attachments', 'invitedPeople'])
            ->findOrFail($id);

        $user = auth()->user();
        $userId = (string) ($user?->id ?? '');
        $userRoles = \DB::table('aims_user_roles')
            ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
            ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
            ->where('aims_user_roles.user_id', $userId)
            ->where('aims_modules.slug', 'document-system')
            ->pluck('aims_roles.slug')
            ->toArray();

        $unscopedAdmin = method_exists($user, 'isScopedByModuleRoles')
            ? ($user->isSystemAdmin() && !$user->isScopedByModuleRoles('document-system'))
            : (empty($userRoles) && in_array($user?->role ?? null, ['super_admin', 'system_admin']));

        $isCreator = $user && ($user->id === $document->user_id || $user->id === $document->created_by);
        $isSuperAdmin = in_array('super_admin', $userRoles) || in_array('system_admin', $userRoles) || $unscopedAdmin;
        $userDeptId = $user?->department_id ?: $user?->employee?->department_id;
        $isSameDeptDc = in_array('document_control', $userRoles) && (
            empty($document->department_id) ||
            (!empty($userDeptId) && $userDeptId === $document->department_id)
        );
        $isDcIms = in_array('approval_dc_ims', $userRoles);

        if (in_array((string) $document->status, ['1', '3']) && !$isDcIms && !$isSuperAdmin) {
            return redirect()->route('doc.active.detail', $document->id)
                ->with('error', 'Dokumen sedang dalam tahap review dan tidak dapat diedit sebelum disetujui atau dikembalikan oleh Approval DC IMS.');
        }

        if (in_array((string) $document->status, ['5', '7'])) {
            $canRevise = $isCreator || $isSuperAdmin || $isSameDeptDc || $isDcIms;

            if (!$canRevise) {
                abort(403, 'Hanya pembuat dokumen (creator), Document Control satu departemen, atau admin yang dapat memperbarui (revisi) dokumen ini.');
            }

            $service = new \Modules\DocumentSystem\Services\DocumentSystemService();
            $newDoc = $service->replicate($document);
            return redirect()->route('doc.active.edit', $newDoc->id);
        }

        if (in_array((string) $document->status, ['1', '2', '3', '4', '6'])) {
            $canEdit = $isCreator || $isSuperAdmin || $isSameDeptDc || $isDcIms;
            if (!$canEdit) {
                abort(403, 'Anda tidak memiliki wewenang untuk mengedit dokumen ini.');
            }
        }

        return inertia('DocumentSystem/Maker/Create', [
            'document' => $document,
            'canDirectPublish' => $this->userCanDirectPublish(),
        ]);
    }

    /**
     * View document detail page.
     */
    public function detail($id)
    {
        return inertia('DocumentSystem/Maker/Detail', [
            'id' => $id
        ]);
    }

    /**
     * Active Documents browser.
     */
    public function activeDocument()
    {
        return inertia('DocumentSystem/ActiveDocument/Index', [
            'documents' => []
        ]);
    }

    /**
     * Ongoing Review page.
     */
    public function ongoing()
    {
        return inertia('DocumentSystem/OnGoing/Index', [
            'documents' => []
        ]);
    }

    /**
     * Draft Documents workspace.
     */
    public function draft()
    {
        return inertia('DocumentSystem/Draft/Index', [
            'documents' => []
        ]);
    }

    /**
     * Obsolete Documents archive.
     */
    public function obsolete()
    {
        return inertia('DocumentSystem/Obsolete/Index', [
            'documents' => []
        ]);
    }

    /**
     * Approval Action center.
     */
    public function approval()
    {
        return inertia('DocumentSystem/Approval/Index', [
            'documents' => []
        ]);
    }

    /**
     * View approval detail page (redirects to standard active document detail).
     */
    public function approvalDetail($id)
    {
        return redirect()->route('doc.active.detail', $id);
    }



    /**
     * PTW Permit listing.
     */
    public function ptw()
    {
        return inertia('DocumentSystem/Ptw/Index', [
            'documents' => []
        ]);
    }

    /**
     * Master Data Settings.
     */
    public function master()
    {
        $taxonomy = Module::with('categories.mappings')->get();

        return inertia('DocumentSystem/Master/Index', [
            'taxonomy'    => $taxonomy,
        ]);
    }

    /**
     * AIMS Legacy Documents browser.
     */
    public function aimsLegacy()
    {
        return inertia('DocumentSystem/AimsLegacy/Index');
    }
}
