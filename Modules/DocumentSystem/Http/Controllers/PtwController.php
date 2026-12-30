<?php

namespace Modules\DocumentSystem\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\DocumentSystem\Entities\PtwDocument;

class PtwController extends Controller
{
    /**
     * PTW Documents listing page.
     */
    public function index()
    {
        return inertia('DocumentSystem/Ptw/Index', [
            'documents' => []
        ]);
    }

    /**
     * Create PTW page.
     */
    public function create()
    {
        return inertia('DocumentSystem/Ptw/Create');
    }

    /**
     * Edit PTW page.
     */
    public function edit($id)
    {
        $document = PtwDocument::with(['user', 'attachments', 'peoples', 'areaManager.user'])->findOrFail($id);

        if ((string)$document->status === '5') {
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

            $canRevise = in_array('approval_dc_ims', $userRoles)
                || in_array('system_admin', $userRoles)
                || in_array('super_admin', $userRoles)
                || $unscopedAdmin;

            if (!$canRevise) {
                abort(403, 'Hanya role approval_dc_ims dan system_admin yang dapat memperbarui (revisi) PTW ini.');
            }

            $newDoc = $document->replicate();
            $newDoc->doc_created = now();
            $newDoc->status = '1'; // Draft
            
            if ($newDoc->save()) {
                // Replicate people
                $peoples = \DB::table('ptw_document_people')
                    ->where('ptw_document_id', $document->id)
                    ->get();
                foreach ($peoples as $person) {
                    \DB::table('ptw_document_people')->insert([
                        'id' => \Illuminate\Support\Str::uuid()->toString(),
                        'ptw_document_id' => $newDoc->id,
                        'user_id' => $person->user_id,
                        'email' => $person->email,
                        'status' => $person->status,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                
                // Replicate attachments
                $attachments = \Modules\DocumentSystem\Entities\PtwDocumentAttachment::where('ptw_document_id', $document->id)->get();
                foreach ($attachments as $attachment) {
                    $newAtt = $attachment->replicate();
                    $newAtt->ptw_document_id = $newDoc->id;
                    $newAtt->save();
                }
                
                return redirect()->route('doc.ptw.edit', $newDoc->id);
            }
        }

        return inertia('DocumentSystem/Ptw/Create', [
            'document' => $document
        ]);
    }

    /**
     * View PTW document detail page.
     */
    public function detail($id)
    {
        return inertia('DocumentSystem/Ptw/Detail', [
            'id' => $id
        ]);
    }
}

