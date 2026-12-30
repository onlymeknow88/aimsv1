<?php

namespace Modules\DocumentSystem\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\DocumentSystem\Entities\Attachment;
use Modules\DocumentSystem\Entities\Document;
use Modules\DocumentSystem\Services\DownloadStampService;
use Modules\DocumentSystem\Services\WatermarkService;

class GeneralController extends Controller
{
    /**
     * Preview or stream attachment file
     */
    /**
     * Preview or stream attachment file
     */
    public function previewAttachment(string $id, Request $request)
    {
        $type = $request->query('type', 'document');

        // Uncontrolled copy — path passed directly via query string
        if ($type === 'uncontrolled') {
            $filePath = $request->query('path');
            if (!$filePath) abort(404, 'Path tidak ditemukan.');
            $fileName = basename($filePath);
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $mimeType = match($ext) {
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
            $localPath = Storage::disk('public')->path($filePath);
            if (!file_exists($localPath)) {
                $sas = GetBlobSasUri('aims-cntr', $filePath);
                $url = is_array($sas)
                    ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? null)
                    : $sas;
                if ($url) {
                    try {
                        $client = new \GuzzleHttp\Client([
                            'verify' => config('app.env') === 'production'
                        ]);
                        $fileContents = $client->get($url)->getBody()->getContents();
                    } catch (\Throwable $e) {
                        abort(404, 'File tidak dapat diambil dari storage.');
                    }
                    return response($fileContents, 200, [
                        'Content-Type' => $mimeType,
                        'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
                        'Cache-Control' => 'no-cache, no-store, must-revalidate',
                        'Pragma' => 'no-cache',
                        'Expires' => '0',
                    ]);
                }
            }
            return response()->file($localPath, [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
        }
        if ($type === 'activity') {
            $attachment = \Modules\DocumentSystem\Entities\ActivityAttachment::findOrFail($id);
            $fileName = $attachment->name;
            $mimeType = $this->getMimeType($fileName, $attachment->file_type ?? null);
        } elseif ($type === 'jsa_activity') {
            $path = $request->query('path');
            if ($id !== 'none') {
                $activity = \Modules\DocumentSystem\Entities\JsaDocumentActivity::where('attachments', 'like', "%{$id}%")->firstOrFail();
                $attachmentData = collect($activity->attachments)->firstWhere('id', $id);
            } else {
                $filename = basename($path);
                $activity = \Modules\DocumentSystem\Entities\JsaDocumentActivity::where('attachments', 'like', "%{$filename}%")->firstOrFail();
                $attachmentData = collect($activity->attachments)->first(function($item) use ($path) {
                    return ($item['path'] ?? '') === $path;
                });
            }
            if (!$attachmentData) {
                abort(404);
            }
            $fileName = $attachmentData['file_name'];
            $mimeType = $this->getMimeType($fileName, $attachmentData['file_type'] ?? null);
            $filePath = $attachmentData['path'] ?? '';
            $attachment = (object)[
                'path' => $filePath,
                'file_path' => $filePath,
            ];
        } elseif ($type === 'jsa') {
            $attachment = \Modules\DocumentSystem\Entities\JsaDocumentAttachment::findOrFail($id);
            $fileName = basename($attachment->file_path);
            $mimeType = $this->getMimeType($fileName, $attachment->file_type ?? null);
        } elseif ($type === 'ptw') {
            $attachment = \Modules\DocumentSystem\Entities\PtwDocumentAttachment::findOrFail($id);
            $fileName = $attachment->file_name;
            $mimeType = $this->getMimeType($fileName, $attachment->mime_type ?? null);
        } else {
            $attachment = Attachment::findOrFail($id);
            $fileName = $attachment->file_name;
            $mimeType = $this->getMimeType($fileName, $attachment->file_type ?? null);
        }

        $filePath = ($type === 'jsa' || $type === 'jsa_activity' || $type === 'ptw') ? ($attachment->file_path ?? '') : ($attachment->path ?? '');
        $localPath = Storage::disk('public')->path($filePath);

        // Early return: jika path kosong langsung 404
        if (!$filePath) {
            abort(404, 'Path file tidak ditemukan.');
        }

        if (!file_exists($localPath)) {
            $sas = GetBlobSasUri('aims-cntr', $filePath);
            if ($sas) {
                $url = is_array($sas)
                    ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? $sas[0]['sasUri'] ?? null)
                    : $sas;

                if ($url) {
                    // Stream via PHP so we control Content-Disposition header
                    // Direct redirect to Azure causes forced download due to blob storage headers
                    try {
                        $client = new \GuzzleHttp\Client([
                            'verify' => config('app.env') === 'production'
                        ]);
                        $fileContents = $client->get($url)->getBody()->getContents();
                    } catch (\Throwable $e) {
                        abort(404, 'File tidak dapat diambil dari storage.');
                    }
                    return response($fileContents, 200, [
                        'Content-Type' => $mimeType,
                        'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
                        'Cache-Control' => 'no-cache, no-store, must-revalidate',
                        'Pragma' => 'no-cache',
                        'Expires' => '0',
                    ]);
                }
            }
            abort(404, 'File tidak ditemukan di storage.');
        }

        return response()->file($localPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Download attachment file
     */
    public function downloadAttachment(string $id, Request $request)
    {
        $type = $request->query('type', 'document');
        $tz = config('app.display_timezone', 'Asia/Jakarta');
        $nowDisplay = now()->timezone($tz);
        $dateStr = $nowDisplay->translatedFormat('d F Y');
        $timeStr = $nowDisplay->format('H:i:s') . ' WIB';
        $timestampText = "Diunduh pada: {$dateStr}, pukul {$timeStr}";

        // Uncontrolled copy — path passed directly via query string
        if ($type === 'uncontrolled') {
            $filePath = $request->query('path');
            if (!$filePath) abort(404, 'Path tidak ditemukan.');

            // Normalisasi filePath jika berupa full URL Azure
            if (filter_var($filePath, FILTER_VALIDATE_URL) && str_contains($filePath, 'blob.core.windows.net')) {
                $parsedUrl = parse_url($filePath);
                $urlPath = ltrim($parsedUrl['path'] ?? '', '/');
                $parts = explode('/', $urlPath, 2);
                if (count($parts) === 2) {
                    $filePath = urldecode($parts[1]);
                }
            }

            $fileName = basename($filePath);

            $this->logDownloadActivity($request, $fileName, 'uncontrolled');

            $localPath = Storage::disk('public')->path($filePath);
            $sourceTarget = file_exists($localPath) ? $localPath : null;

            if (!$sourceTarget) {
                $sas = GetBlobSasUri('aims-cntr', $filePath);
                $url = is_array($sas)
                    ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? null)
                    : $sas;
                if ($url) {
                    $sourceTarget = $url;
                }
            }

            if (!$sourceTarget) {
                abort(404, 'File tidak ditemukan.');
            }

            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            if ($ext === 'pdf') {
                try {
                    $stampService = app(DownloadStampService::class);
                    $stampedPath = $stampService->stamp($sourceTarget, $fileName, $timestampText);
                    return response()->download($stampedPath, $fileName, [
                        'X-Download-Date' => $dateStr,
                        'X-Download-Time' => $timeStr,
                    ])->deleteFileAfterSend(true);
                } catch (\Throwable $e) {
                    \Log::warning("Gagal membubuhkan timestamp download pada {$fileName}: " . $e->getMessage());
                }
            }

            if (file_exists($localPath)) {
                return response()->download($localPath, $fileName, [
                    'X-Download-Date' => $dateStr,
                    'X-Download-Time' => $timeStr,
                ]);
            }

            if (filter_var($sourceTarget, FILTER_VALIDATE_URL)) {
                return $this->streamDownloadRemote($sourceTarget, $fileName, $dateStr, $timeStr);
            }

            return redirect($sourceTarget);
        }
        if ($type === 'activity') {
            $attachment = \Modules\DocumentSystem\Entities\ActivityAttachment::findOrFail($id);
            $fileName = $attachment->name;
        } elseif ($type === 'jsa_activity') {
            $path = $request->query('path');
            if ($id !== 'none') {
                $activity = \Modules\DocumentSystem\Entities\JsaDocumentActivity::where('attachments', 'like', "%{$id}%")->firstOrFail();
                $attachmentData = collect($activity->attachments)->firstWhere('id', $id);
            } else {
                $filename = basename($path);
                $activity = \Modules\DocumentSystem\Entities\JsaDocumentActivity::where('attachments', 'like', "%{$filename}%")->firstOrFail();
                $attachmentData = collect($activity->attachments)->first(function($item) use ($path) {
                    return ($item['path'] ?? '') === $path;
                });
            }
            if (!$attachmentData) {
                abort(404);
            }
            $fileName = $attachmentData['file_name'];
            $filePath = $attachmentData['path'] ?? '';
            $attachment = (object)[
                'path' => $filePath,
                'file_path' => $filePath,
            ];
        } elseif ($type === 'jsa') {
            $attachment = \Modules\DocumentSystem\Entities\JsaDocumentAttachment::findOrFail($id);
            $fileName = basename($attachment->file_path);
        } elseif ($type === 'ptw') {
            $attachment = \Modules\DocumentSystem\Entities\PtwDocumentAttachment::findOrFail($id);
            $fileName = $attachment->file_name;
        } else {
            $attachment = Attachment::findOrFail($id);
            $fileName = $attachment->file_name;
        }

        $this->logDownloadActivity($request, $fileName, $type, $attachment ?? null);

        $filePath = ($type === 'jsa' || $type === 'jsa_activity' || $type === 'ptw') ? ($attachment->file_path ?? '') : ($attachment->path ?? '');

        // Normalisasi jika $filePath berupa full URL Azure
        if (filter_var($filePath, FILTER_VALIDATE_URL) && str_contains($filePath, 'blob.core.windows.net')) {
            $parsedUrl = parse_url($filePath);
            $urlPath = ltrim($parsedUrl['path'] ?? '', '/');
            $parts = explode('/', $urlPath, 2);
            if (count($parts) === 2) {
                $filePath = urldecode($parts[1]);
            }
        }

        $localPath = Storage::disk('public')->path($filePath);
        $sourceTarget = ($filePath && file_exists($localPath)) ? $localPath : null;

        if (!$sourceTarget && $filePath) {
            $sas = GetBlobSasUri('aims-cntr', $filePath);
            if ($sas) {
                $url = is_array($sas) ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? $sas[0]['sasUri'] ?? null) : $sas;
                if ($url) {
                    $sourceTarget = $url;
                }
            }
        }

        if (!$sourceTarget) {
            abort(404, 'File tidak ditemukan.');
        }

        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $isFinalFile = str_starts_with(strtoupper($fileName), 'FINAL_')
            || ($filePath && str_starts_with(strtoupper(basename($filePath)), 'FINAL_'));
        if ($ext === 'pdf' && $isFinalFile) {
            try {
                $stampService = app(DownloadStampService::class);
                $stampedPath = $stampService->stamp($sourceTarget, $fileName, $timestampText);
                return response()->download($stampedPath, $fileName, [
                    'X-Download-Date' => $dateStr,
                    'X-Download-Time' => $timeStr,
                ])->deleteFileAfterSend(true);
            } catch (\Throwable $e) {
                \Log::warning("Gagal membubuhkan timestamp download pada {$fileName}: " . $e->getMessage());
            }
        }

        if (file_exists($localPath)) {
            return response()->download($localPath, $fileName, [
                'X-Download-Date' => $dateStr,
                'X-Download-Time' => $timeStr,
            ]);
        }

        if (filter_var($sourceTarget, FILTER_VALIDATE_URL)) {
            return $this->streamDownloadRemote($sourceTarget, $fileName, $dateStr, $timeStr);
        }

        return redirect($sourceTarget);
    }

    /**
     * Stream download file dari remote Azure Blob Storage dengan header Content-Disposition yang tepat
     */
    private function streamDownloadRemote(string $url, string $fileName, string $dateStr, string $timeStr)
    {
        try {
            $client = new \GuzzleHttp\Client([
                'verify' => config('app.env') === 'production',
                'timeout' => 120,
            ]);
            $remoteResponse = $client->get($url, ['stream' => true]);
            $mimeType = $this->getMimeType($fileName);
            $headers = [
                'Content-Type'    => $mimeType,
                'X-Download-Date' => $dateStr,
                'X-Download-Time' => $timeStr,
            ];
            $contentLength = $remoteResponse->getHeaderLine('Content-Length');
            if (!empty($contentLength)) {
                $headers['Content-Length'] = $contentLength;
            }

            // ponytail: direct guzzle chunk stream to output response; upgrade to S3/Flysystem stream if multi-cloud
            return response()->streamDownload(function () use ($remoteResponse) {
                $body = $remoteResponse->getBody();
                while (!$body->eof()) {
                    echo $body->read(1024 * 64);
                }
            }, $fileName, $headers);
        } catch (\Throwable $e) {
            \Log::error("Gagal stream download berkas {$fileName} dari remote: " . $e->getMessage());
            return redirect($url);
        }
    }

    /**
     * Catat log aktivitas saat berkas diunduh
     */
    private function logDownloadActivity(Request $request, string $fileName, string $type, $attachment = null): void
    {
        try {
            $user = auth()->user() ?? auth('admin')->user() ?? auth('web')->user();
            $userId = $user ? $user->id : null;
            $now = now();
            $tz = config('app.display_timezone', 'Asia/Jakarta');
            $nowDisplay = $now->copy()->timezone($tz);
            $formattedDate = $nowDisplay->translatedFormat('d F Y');
            $formattedTime = $nowDisplay->format('H:i:s') . ' WIB';

            $docId = null;
            if ($attachment && isset($attachment->document_id)) {
                $docId = $attachment->document_id;
            } elseif ($attachment && isset($attachment->activity_id)) {
                $act = \Modules\DocumentSystem\Entities\Activity::find($attachment->activity_id);
                if ($act) $docId = $act->document_id;
            } elseif ($type === 'uncontrolled' && $request->filled('path')) {
                $doc = Document::where('uncontrolled_file_path', $request->query('path'))->first();
                if ($doc) $docId = $doc->id;
            }

            if ($docId) {
                \Illuminate\Support\Facades\DB::table('document_system_activities')->insert([
                    'id'          => (string) \Illuminate\Support\Str::uuid(),
                    'document_id' => $docId,
                    'user_id'     => $userId,
                    'activity'    => "Mengunduh berkas '{$fileName}' pada {$formattedDate}, pukul {$formattedTime}",
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('Log download activity skipped: ' . $e->getMessage());
        }
    }

    /**
     * Generate temporary SAS / signed URL for file access
     */
    public function sasUrl(Request $request, string $id)
    {
        $type = $request->query('type', 'document');

        // Uncontrolled — path passed directly via query string, no DB lookup needed
        if ($type === 'uncontrolled') {
            $filePath = $request->query('path');
            if (!$filePath) return response()->json(['url' => null], 404);
            $sas = GetBlobSasUri('aims-cntr', $filePath);
            $url = is_array($sas) ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? $sas[0]['sasUri'] ?? null) : $sas;
            return response()->json(['url' => $url]);
        }

        if ($type === 'activity') {
            $attachment = \Modules\DocumentSystem\Entities\ActivityAttachment::findOrFail($id);
        } elseif ($type === 'jsa') {
            $attachment = \Modules\DocumentSystem\Entities\JsaDocumentAttachment::findOrFail($id);
        } elseif ($type === 'ptw') {
            $attachment = \Modules\DocumentSystem\Entities\PtwDocumentAttachment::findOrFail($id);
        } else {
            $attachment = Attachment::findOrFail($id);
        }

        $filePath = ($type === 'jsa' || $type === 'ptw') ? ($attachment->file_path ?? '') : ($attachment->path ?? '');

        if (str_starts_with($filePath, 'test/') || str_starts_with($filePath, 'aims/') || !file_exists(Storage::disk('public')->path($filePath))) {
            $sas = GetBlobSasUri('aims-cntr', $filePath);
            $url = is_array($sas) ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? $sas[0]['sasUri'] ?? null) : $sas;
            return response()->json(['url' => $url]);
        }

        $url = Storage::disk('public')->temporaryUrl($filePath, now()->addMinutes(30));

        return response()->json(['url' => $url]);
    }

    /**
     * Helper method to derive exact MIME type from file extension or file_type column
     */
    private function getMimeType(string $fileName, ?string $fileType = null): string
    {
        $ext = strtolower($fileType ?? pathinfo($fileName, PATHINFO_EXTENSION));
        if (str_contains($ext, '/')) {
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        }

        return match ($ext) {
            'pdf'         => 'application/pdf',
            'png'         => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif'         => 'image/gif',
            'webp'        => 'image/webp',
            'docx'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc'         => 'application/msword',
            'xlsx'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls'         => 'application/vnd.ms-excel',
            'pptx'        => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'ppt'         => 'application/vnd.ms-powerpoint',
            'txt'         => 'text/plain',
            default       => 'application/octet-stream',
        };
    }

    /**
     * Get recent notifications (Approved, Submitted, and Rejected documents from Document System, JSA, PTW)
     */
    public function notifications(Request $request)
    {
        // Query builder mengembalikan string tanpa zona waktu; kirim ISO UTC ("...Z") agar browser konversi ke WIB dengan benar
        $isoDate = fn ($value) => $value ? \Carbon\Carbon::parse($value)->toIso8601ZuluString() : null;

        $user = auth()->user() ?? $request->user();
        $userId = $user?->id;
        $userRoles = [];
        if ($user) {
            $userRoles = \Illuminate\Support\Facades\DB::table('aims_user_roles')
                ->join('aims_roles', 'aims_user_roles.role_id', '=', 'aims_roles.id')
                ->join('aims_modules', 'aims_roles.module_id', '=', 'aims_modules.id')
                ->where('aims_user_roles.user_id', $user->id)
                ->where('aims_modules.slug', 'document-system')
                ->pluck('aims_roles.slug')
                ->toArray();
        }

        $isSuperAdmin = ($user && in_array($user->role, ['super_admin', 'system_admin']))
            || in_array('super_admin', $userRoles)
            || in_array('system_admin', $userRoles);

        // Role approval_dc_ims dan system_admin dapat melihat semua notifikasi.
        // Document Control (pembuat) hanya dapat melihat notifikasi dokumen yang dibuatnya.
        $canViewAllNotifications = $isSuperAdmin || in_array('approval_dc_ims', $userRoles);

        $docsQuery = \Illuminate\Support\Facades\DB::table('document_system_documents')
            ->whereIn('status', ['1', '3', '4', '6', '5']);

        if (!$canViewAllNotifications && $userId) {
            $docsQuery->where(function ($q) use ($userId) {
                $q->where('created_by', $userId)
                  ->orWhere('user_id', $userId);
            });
        }

        $docs = $docsQuery
            ->select('id', 'title', 'document_number', 'status', 'created_at', 'updated_at')
            ->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($d) use ($isoDate) {
                $statusStr   = (string) $d->status;
                $isApproved  = $statusStr === '5';
                $isRejected  = $statusStr === '4';
                $type        = $isApproved ? 'approved' : ($isRejected ? 'rejected' : 'submission');
                $statusLabel = $isApproved ? 'Approved' : ($isRejected ? 'Rejected' : 'Diajukan');
                $message     = $isApproved
                    ? 'Dokumen telah disetujui (Active)'
                    : ($isRejected ? 'Dokumen ditolak / dikembalikan (Revision)' : 'Pengajuan dokumen menunggu persetujuan');

                return [
                    'id'              => 'doc-' . $d->id,
                    'source_id'       => $d->id,
                    'module'          => 'Document',
                    'type'            => $type,
                    'title'           => $d->title ?: ($d->document_number ?: 'Dokumen'),
                    'document_number' => $d->document_number,
                    'message'         => $message,
                    'status'          => $statusStr,
                    'status_label'    => $statusLabel,
                    'url'             => "/document-system/active/detail/{$d->id}",
                    'date'            => $isoDate($d->updated_at ?: $d->created_at),
                ];
            });

        $jsasQuery = \Illuminate\Support\Facades\DB::table('jsa_documents')
            ->whereIn('status', ['2', '3', '5', 2, 3, 5]);

        if (!$canViewAllNotifications && $userId) {
            $jsasQuery->where(function ($q) use ($userId) {
                $q->where('created_by', $userId)
                  ->orWhere('user_id', $userId);
            });
        }

        $jsas = $jsasQuery
            ->select('id', 'title', 'document_number', 'status', 'created_at', 'updated_at')
            ->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($j) use ($isoDate) {
                $statusStr   = (string) $j->status;
                $isApproved  = $statusStr === '5';
                $isRejected  = $statusStr === '3';
                $type        = $isApproved ? 'approved' : ($isRejected ? 'rejected' : 'submission');
                $statusLabel = $isApproved ? 'Approved' : ($isRejected ? 'Rejected' : 'Diajukan');
                $message     = $isApproved
                    ? 'JSA telah disetujui (Active)'
                    : ($isRejected ? 'JSA ditolak (Rejected)' : 'Pengajuan JSA menunggu persetujuan');

                return [
                    'id'              => 'jsa-' . $j->id,
                    'source_id'       => $j->id,
                    'module'          => 'JSA',
                    'type'            => $type,
                    'title'           => $j->title ?: ($j->document_number ?: 'JSA'),
                    'document_number' => $j->document_number,
                    'message'         => $message,
                    'status'          => $statusStr,
                    'status_label'    => $statusLabel,
                    'url'             => "/document-system/jsa/detail/{$j->id}",
                    'date'            => $isoDate($j->updated_at ?: $j->created_at),
                ];
            });

        $ptwsQuery = \Illuminate\Support\Facades\DB::table('ptw_documents')
            ->whereIn('status', ['2', '3', '5', 2, 3, 5]);

        if (!$canViewAllNotifications && $userId) {
            $ptwsQuery->where('user_id', $userId);
        }

        $ptws = $ptwsQuery
            ->select('id', 'title', 'document_number', 'status', 'created_at', 'updated_at')
            ->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($p) use ($isoDate) {
                $statusStr   = (string) $p->status;
                $isApproved  = $statusStr === '5';
                $isRejected  = $statusStr === '3';
                $type        = $isApproved ? 'approved' : ($isRejected ? 'rejected' : 'submission');
                $statusLabel = $isApproved ? 'Approved' : ($isRejected ? 'Rejected' : 'Diajukan');
                $message     = $isApproved
                    ? 'PTW telah disetujui (Active)'
                    : ($isRejected ? 'PTW ditolak (Rejected)' : 'Pengajuan PTW menunggu persetujuan');

                return [
                    'id'              => 'ptw-' . $p->id,
                    'source_id'       => $p->id,
                    'module'          => 'PTW',
                    'type'            => $type,
                    'title'           => $p->title ?: ($p->document_number ?: 'PTW'),
                    'document_number' => $p->document_number,
                    'message'         => $message,
                    'status'          => $statusStr,
                    'status_label'    => $statusLabel,
                    'url'             => "/document-system/ptw/detail/{$p->id}",
                    'date'            => $isoDate($p->updated_at ?: $p->created_at),
                ];
            });

        $items = collect($docs)->concat($jsas)->concat($ptws)
            ->sortByDesc('date')
            ->values()
            ->take(15);

        $docPendingQuery = \Illuminate\Support\Facades\DB::table('document_system_documents')
            ->whereIn('status', ['1', '3', '6']);
        $docRejectedQuery = \Illuminate\Support\Facades\DB::table('document_system_documents')
            ->where('status', '4');

        $jsaPendingQuery = \Illuminate\Support\Facades\DB::table('jsa_documents')
            ->whereIn('status', ['2', 2])
            ->where('is_obsolate', false);
        $jsaRejectedQuery = \Illuminate\Support\Facades\DB::table('jsa_documents')
            ->whereIn('status', ['3', 3])
            ->where('is_obsolate', false);

        $ptwPendingQuery = \Illuminate\Support\Facades\DB::table('ptw_documents')
            ->whereIn('status', ['2', 2]);
        $ptwRejectedQuery = \Illuminate\Support\Facades\DB::table('ptw_documents')
            ->whereIn('status', ['3', 3]);

        if (!$canViewAllNotifications && $userId) {
            $docPendingQuery->where(fn($q) => $q->where('created_by', $userId)->orWhere('user_id', $userId));
            $docRejectedQuery->where(fn($q) => $q->where('created_by', $userId)->orWhere('user_id', $userId));

            $jsaPendingQuery->where(fn($q) => $q->where('created_by', $userId)->orWhere('user_id', $userId));
            $jsaRejectedQuery->where(fn($q) => $q->where('created_by', $userId)->orWhere('user_id', $userId));

            $ptwPendingQuery->where('user_id', $userId);
            $ptwRejectedQuery->where('user_id', $userId);
        }

        $totalDocPending = $docPendingQuery->count();
        $totalDocRejected = $docRejectedQuery->count();
        $totalJsaPending = $jsaPendingQuery->count();
        $totalJsaRejected = $jsaRejectedQuery->count();
        $totalPtwPending = $ptwPendingQuery->count();
        $totalPtwRejected = $ptwRejectedQuery->count();

        $totalRejected = $totalDocRejected + $totalJsaRejected + $totalPtwRejected;
        $totalSubmissionPending = $totalDocPending + $totalJsaPending + $totalPtwPending;

        return response()->json([
            'result' => $items,
            'meta'   => [
                'total'                    => $items->count(),
                'pending_submission_count' => $totalSubmissionPending,
                'submission_count'         => $totalSubmissionPending,
                'rejected_count'           => $totalRejected,
                'approved_count'           => $items->where('type', 'approved')->count(),
            ]
        ]);
    }
}
