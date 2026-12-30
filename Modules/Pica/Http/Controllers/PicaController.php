<?php

namespace Modules\Pica\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Modules\Pica\Entities\PicaDocument;

class PicaController extends Controller
{
    public function dashboard()
    {
        return Inertia::render('Pica/Dashboard/Index');
    }

    public function activeDocument()
    {
        return Inertia::render('Pica/ActiveDocument/Index');
    }

    public function create()
    {
        return Inertia::render('Pica/ActiveDocument/Create');
    }

    public function edit(string $id)
    {
        \Modules\Pica\Entities\PicaDocument::findOrFail($id);
        return Inertia::render('Pica/ActiveDocument/Edit', ['id' => $id]);
    }

    public function detail(string $id)
    {
        \Modules\Pica\Entities\PicaDocument::findOrFail($id);
        return Inertia::render('Pica/ActiveDocument/Detail', ['id' => $id]);
    }

    public function draft()
    {
        return Inertia::render('Pica/Draft/Index');
    }

    public function returnDocument()
    {
        return Inertia::render('Pica/ReturnDocument/Index');
    }

    public function reviewCrs()
    {
        return Inertia::render('Pica/ReviewCrs/Index');
    }

    public function reviewCrsDetail(string $id)
    {
        \Modules\Pica\Entities\PicaDocument::findOrFail($id);
        return Inertia::render('Pica/ReviewCrs/Detail', ['id' => $id]);
    }

    /**
     * Direct review via signed URL (tanpa menulis session login baru).
     */
    public function reviewDirect(Request $request, string $id)
    {
        $this->authenticateStatelessDirectUser($request);

        $doc = PicaDocument::findOrFail($id);

        $initialDoc = null;
        try {
            $res = app(\Modules\Pica\Http\Controllers\Api\PicaApiController::class)->show($id);
            $initialDoc = $res->getData(true)['result'] ?? null;
        } catch (\Throwable) {}

        $approvalActionUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'pica.review-direct.approval',
            now()->addDays(14),
            array_filter(['id' => $id, 'email' => $request->query('email')])
        );

        return Inertia::render('Pica/ActiveDocument/DirectReview', [
            'id'                => $id,
            'isDirectReview'    => true,
            'initialDoc'        => $initialDoc,
            'approvalActionUrl' => $approvalActionUrl,
            'isCrsView'         => $doc->status === 'On Review CRS',
        ]);
    }

    public function reviewDirectApprovalAction(Request $request, string $id)
    {
        $this->authenticateStatelessDirectUser($request);
        return app(\Modules\Pica\Http\Controllers\Api\PicaApiController::class)
            ->approval($request, $id);
    }

    private function authenticateStatelessDirectUser(Request $request): void
    {
        if (!$request->hasValidSignature()) {
            abort(403, 'Tautan persetujuan tidak valid atau sudah kedaluwarsa.');
        }

        $email = $request->query('email');
        if (!Auth::check() && $email) {
            $user = User::where('email', $email)->first();
            if ($user) {
                Auth::onceUsingId($user->id);
            }
        }
    }
}
