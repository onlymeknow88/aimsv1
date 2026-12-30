<?php

namespace Modules\Audit\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use Illuminate\Http\Request;
use Modules\Audit\Entities\Audit;
use Modules\Audit\Entities\AuditAnotherAttachment;
use Modules\Audit\Entities\AuditClosingAttendance;
use Modules\Audit\Entities\AuditGlossary;
use Modules\Audit\Entities\AuditNoticeLetter;
use Modules\Audit\Entities\AuditOpeningAttendance;
use Modules\Audit\Entities\AuditReportResult;
use Modules\Audit\Entities\AuditResponseAudit;

class AuditDocumentApiController extends AuditBaseApiController
{
    private function modelFor(string $kind): string
    {
        return match ($kind) {
            'notice-letter' => AuditNoticeLetter::class,
            'response-audit' => AuditResponseAudit::class,
            'report-result' => AuditReportResult::class,
            'opening-attendance' => AuditOpeningAttendance::class,
            'closing-attendance' => AuditClosingAttendance::class,
            'another-attachment' => AuditAnotherAttachment::class,
            default => throw new \InvalidArgumentException('Jenis dokumen tidak dikenal'),
        };
    }

    public function index(Request $request, string $id, string $kind)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $model = $this->modelFor($kind);
        $docs = $model::where('audit_id', $id)->orderBy('created_at', 'desc')->get();
        return ResponseFormatter::success($docs, 'Documents retrieved');
    }

    public function store(Request $request, string $id, string $kind)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $request->validate(['doc' => 'required|file|max:20480']);
        if (!Audit::where('id', $id)->exists()) return ResponseFormatter::error('Audit not found', 404);
        $model = $this->modelFor($kind);

        $meta = $this->uploadAuditFile($request->file('doc'), $id, str_replace('-', '_', $kind));
        // Blob wajib — jangan simpan baris DB bila upload gagal (url lokal tidak bisa diakses preview/download).
        if (!$meta['blob_url']) {
            return ResponseFormatter::error('Upload ke blob storage gagal. Silakan coba lagi.', 500);
        }
        $doc = $model::create([
            'audit_id' => $id,
            'original_name' => $meta['original_name'],
            'url' => $meta['url'],
            'blob_url' => $meta['blob_url'],
            'size' => $meta['size'],
            'status' => self::SUBMITTED,
        ]);

        return ResponseFormatter::success($doc, 'Document uploaded', 201);
    }

    public function destroy(string $id, string $kind, string $docId)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $model = $this->modelFor($kind);
        $doc = $model::where('audit_id', $id)->where('id', $docId)->first();
        if (!$doc) return ResponseFormatter::error('Document not found', 404);
        $doc->delete();
        return ResponseFormatter::success(null, 'Document deleted');
    }

    public function preview(string $id, string $kind, string $docId)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $model = $this->modelFor($kind);
        $doc = $model::where('audit_id', $id)->where('id', $docId)->first();
        if (!$doc) abort(404);
        return $this->previewBlob($doc->url);
    }

    public function download(string $id, string $kind, string $docId)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $model = $this->modelFor($kind);
        $doc = $model::where('audit_id', $id)->where('id', $docId)->first();
        if (!$doc) abort(404);
        return $this->downloadBlob($doc->url);
    }

    // ── GLOSSARY ──
    public function indexGlossary(Request $request)
    {
        $q = AuditGlossary::with('creator:id,name')->orderBy('document_name');
        if ($category = $request->query('category')) $q->category($category);
        if ($s = $request->query('search')) $q->where('document_name', 'like', "%{$s}%");
        return ResponseFormatter::success($q->paginate($request->query('limit', 10)), 'Glossary retrieved');
    }

    public function storeGlossary(Request $request)
    {
        $validated = $request->validate([
            'audit_category' => 'required|in:SMKP,SMK3,ISO45001,ISO9001,ISO14001',
            'document_name' => 'required|string|max:255',
            'doc' => 'required|file|max:20480',
        ]);
        $meta = $this->uploadAuditFile($request->file('doc'), 'glossary', 'glossary');
        if (!$meta['blob_url']) {
            return ResponseFormatter::error('Upload ke blob storage gagal. Silakan coba lagi.', 500);
        }
        $doc = AuditGlossary::create([
            'audit_category' => $validated['audit_category'],
            'document_name' => $validated['document_name'],
            'file' => $meta['url'],
            'blob_url' => $meta['blob_url'],
            'size' => $meta['size'],
            'created_by' => (string) auth()->id(),
        ]);
        return ResponseFormatter::success($doc, 'Glossary uploaded', 201);
    }

    public function destroyGlossary(string $docId)
    {
        $doc = AuditGlossary::find($docId);
        if (!$doc) return ResponseFormatter::error('Glossary not found', 404);
        $doc->delete();
        return ResponseFormatter::success(null, 'Glossary deleted');
    }

    public function downloadGlossary(string $docId)
    {
        $doc = AuditGlossary::find($docId);
        if (!$doc) abort(404);
        return $this->downloadBlob($doc->file);
    }

    public function previewGlossary(string $docId)
    {
        $doc = AuditGlossary::find($docId);
        if (!$doc) abort(404);
        return $this->previewBlob($doc->file);
    }
}
