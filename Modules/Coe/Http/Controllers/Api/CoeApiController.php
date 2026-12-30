<?php

namespace Modules\Coe\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Services\UserActivityLogService;
use Illuminate\Http\Request;
use Modules\Coe\Entities\Category;
use Modules\Coe\Entities\Event;
use Modules\Coe\Services\CoeEventTemplateService;
use Modules\Coe\Services\CoeEventImportService;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use App\Traits\SendsEmail;

class CoeApiController extends Controller
{
    use SendsEmail;

    /**
     * Get categories list with pagination and search.
     */
    public function getCategories(Request $request)
    {
        $search = $request->query('search');
        $query = Category::query()->orderBy('name', 'asc');

        if (!empty($search)) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->has('page') || $request->has('limit')) {
            $limit = $request->query('limit', 10);
            $categories = $query->paginate($limit);
        } else {
            $categories = $query->get();
        }

        return ResponseFormatter::success($categories, 'Categories retrieved successfully');
    }

    /**
     * Store a new category.
     */
    public function storeCategory(Request $request)
    {
        $request->validate([
            'name'  => 'required|string|max:255',
            'color' => 'required|string|max:7', // hex string e.g. #FF0000
        ]);

        $category = Category::create([
            'name'  => $request->name,
            'color' => $request->color,
        ]);

        UserActivityLogService::log(
            module: 'coe',
            action: 'create',
            resource: 'CoeCategory',
            resourceId: $category->id,
            description: "Membuat kategori COE baru '{$category->name}'",
            newData: $category->toArray(),
            request: $request,
        );

        return ResponseFormatter::success($category, 'Category created successfully');
    }

    /**
     * Update an existing category.
     */
    public function updateCategory(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $request->validate([
            'name'  => 'required|string|max:255',
            'color' => 'required|string|max:7',
        ]);

        $oldData = $category->toArray();

        $category->update([
            'name'  => $request->name,
            'color' => $request->color,
        ]);

        UserActivityLogService::log(
            module: 'coe',
            action: 'update',
            resource: 'CoeCategory',
            resourceId: $category->id,
            description: "Memperbarui kategori COE '{$category->name}'",
            oldData: $oldData,
            newData: $category->fresh()->toArray(),
            request: $request,
        );

        return ResponseFormatter::success($category, 'Category updated successfully');
    }

    /**
     * Delete a category.
     */
    public function deleteCategory($id)
    {
        $category = Category::findOrFail($id);
        $oldData = $category->toArray();
        $category->delete();

        UserActivityLogService::log(
            module: 'coe',
            action: 'delete',
            resource: 'CoeCategory',
            resourceId: (string) $id,
            description: "Menghapus kategori COE '{$oldData['name']}'",
            oldData: $oldData,
        );

        return ResponseFormatter::success(null, 'Category deleted successfully');
    }

    /**
     * Get all events with optional filters (supports pagination).
     */
    public function getEvents(Request $request)
    {
        $query = Event::with(['category', 'section']);

        if ($request->has('category_id') && !empty($request->category_id)) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->has('search') && !empty($request->search)) {
            $query->where('title', 'like', "%{$request->search}%");
        }

        $query->orderBy('start_date', 'desc');

        if ($request->has('page') || $request->has('limit')) {
            $limit = $request->query('limit', 10);
            $events = $query->paginate($limit);
        } else {
            $events = $query->get();
        }

        return ResponseFormatter::success($events, 'Events retrieved successfully');
    }

    public function storeEvent(Request $request)
    {
        if ($request->has('invited_emails')) {
            $request->merge([
                'invited_emails' => $this->normalizeEmailRecipients($request->invited_emails),
            ]);
        }

        $request->validate([
            'title'           => 'required|string|max:255',
            'category_id'     => 'required|exists:coe_categories,id',
            'section_id'      => 'nullable|exists:sections,id',
            'start_date'      => 'required|date',
            'end_date'        => 'nullable|date|after_or_equal:start_date',
            'frequency'       => 'nullable|string|max:100',
            'status'          => 'required|string|max:100',
            'description'     => 'nullable|string',
            'invited_emails'  => 'nullable|array',
            'repeat'          => 'boolean',
            'must_send_email' => 'boolean',
            'file'            => 'nullable|file|max:10240', // Max 10MB
        ]);

        $attachment = null;
        $blobUrl = null;
        $blobRespon = null;

        $uploadResult = $this->handleFileUpload($request);
        if ($uploadResult) {
            $attachment = $uploadResult['fileBlobPathName'];
            $blobUrl = $uploadResult['fileBlobUrl'];
            $blobRespon = json_encode($uploadResult['blobResponse']);
        }

        $event = Event::create([
            'user_id'         => $request->user()?->id,
            'category_id'     => $request->category_id,
            'section_id'      => $request->section_id,
            'title'           => $request->title,
            'status'          => $request->status,
            'description'     => $request->description,
            'invited_emails'  => $request->invited_emails,
            'start_date'      => $request->start_date,
            'end_date'        => $request->end_date,
            'frequency'       => $request->frequency,
            'repeat'          => $request->has('repeat') ? filter_var($request->repeat, FILTER_VALIDATE_BOOLEAN) : true,
            'must_send_email' => $request->has('must_send_email') ? filter_var($request->must_send_email, FILTER_VALIDATE_BOOLEAN) : true,
            'attachment'      => $attachment,
            'blob_url'        => $blobUrl,
            'blob_respon'     => $blobRespon,
        ]);

        UserActivityLogService::log(
            module: 'coe',
            action: 'create',
            resource: 'CoeEvent',
            resourceId: $event->id,
            description: "Membuat event COE baru '{$event->title}'",
            newData: $event->toArray(),
            request: $request,
        );

        $this->sendInvitationEmail($event);

        return ResponseFormatter::success($event, 'Event created successfully');
    }

    /**
     * Update an existing event.
     */
    public function updateEvent(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        if ($request->has('invited_emails')) {
            $request->merge([
                'invited_emails' => $this->normalizeEmailRecipients($request->invited_emails),
            ]);
        }

        $request->validate([
            'title'           => 'required|string|max:255',
            'category_id'     => 'required|exists:coe_categories,id',
            'section_id'      => 'nullable|exists:sections,id',
            'start_date'      => 'required|date',
            'end_date'        => 'nullable|date|after_or_equal:start_date',
            'frequency'       => 'nullable|string|max:100',
            'status'          => 'required|string|max:100',
            'description'     => 'nullable|string',
            'invited_emails'  => 'nullable|array',
            'repeat'          => 'boolean',
            'must_send_email' => 'boolean',
            'file'            => 'nullable|file|max:10240', // Max 10MB
        ]);

        $attachment = $event->attachment;
        $blobUrl = $event->blob_url;
        $blobRespon = $event->blob_respon;

        $uploadResult = $this->handleFileUpload($request);
        if ($uploadResult) {
            $attachment = $uploadResult['fileBlobPathName'];
            $blobUrl = $uploadResult['fileBlobUrl'];
            $blobRespon = json_encode($uploadResult['blobResponse']);
        }

        $oldData = $event->toArray();

        $event->update([
            'category_id'     => $request->category_id,
            'section_id'      => $request->section_id,
            'title'           => $request->title,
            'status'          => $request->status,
            'description'     => $request->description,
            'invited_emails'  => $request->invited_emails,
            'start_date'      => $request->start_date,
            'end_date'        => $request->end_date,
            'frequency'       => $request->frequency,
            'repeat'          => $request->has('repeat') ? filter_var($request->repeat, FILTER_VALIDATE_BOOLEAN) : true,
            'must_send_email' => $request->has('must_send_email') ? filter_var($request->must_send_email, FILTER_VALIDATE_BOOLEAN) : true,
            'attachment'      => $attachment,
            'blob_url'        => $blobUrl,
            'blob_respon'     => $blobRespon,
        ]);

        UserActivityLogService::log(
            module: 'coe',
            action: 'update',
            resource: 'CoeEvent',
            resourceId: $event->id,
            description: "Memperbarui event COE '{$event->title}'",
            oldData: $oldData,
            newData: $event->fresh()->toArray(),
            request: $request,
        );

        $this->sendInvitationEmail($event);

        return ResponseFormatter::success($event, 'Event updated successfully');
    }

    /**
     * Delete an event.
     */
    public function deleteEvent($id)
    {
        $event = Event::findOrFail($id);
        $oldData = $event->toArray();
        $event->delete();

        UserActivityLogService::log(
            module: 'coe',
            action: 'delete',
            resource: 'CoeEvent',
            resourceId: (string) $id,
            description: "Menghapus event COE '{$oldData['title']}'",
            oldData: $oldData,
        );

        return ResponseFormatter::success(null, 'Event deleted successfully');
    }

    /**
     * Get sections list.
     */
    public function getSections()
    {
        $sections = \App\Models\Section::select('id', 'name')->orderBy('name', 'asc')->get();
        return ResponseFormatter::success($sections, 'Sections retrieved successfully');
    }

    /**
     * Get dashboard statistics.
     */
    public function getDashboardStats()
    {
        $totalEvents = Event::count();
        $completedEvents = Event::where('status', 'Completed')->count();
        $upcomingEvents = Event::where('status', 'Scheduled')->count();
        $cancelledEvents = Event::where('status', 'Cancelled')->count();

        // Chart 1: Events by Category
        $categoriesData = Event::select('category_id', \DB::raw('count(*) as count'))
            ->groupBy('category_id')
            ->with('category:id,name')
            ->get();

        $chart1Labels = [];
        $chart1Data = [];
        foreach ($categoriesData as $data) {
            $chart1Labels[] = $data->category->name ?? 'Unknown';
            $chart1Data[] = $data->count;
        }

        // Chart 3: Events by Status
        $statusCounts = Event::select('status', \DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->all();

        $chart3Labels = array_keys($statusCounts);
        $chart3Data = array_values($statusCounts);

        return ResponseFormatter::success([
            'kpis' => [
                'total' => $totalEvents,
                'completed' => $completedEvents,
                'upcoming' => $upcomingEvents,
                'cancelled' => $cancelledEvents,
            ],
            'chart1' => [
                'labels' => $chart1Labels,
                'data' => $chart1Data,
            ],
            'chart3' => [
                'labels' => $chart3Labels,
                'data' => $chart3Data,
            ]
        ], 'Dashboard statistics retrieved successfully');
    }

    /**
     * Send event invitation / cancellation email.
     */
    private function sendInvitationEmail($event)
    {
        if (!app()->environment('production') && !env('COE_ENABLE_EMAIL', false)) {
            Log::info("COE event invitation email skipped (non-production) for event: {$event->id}");
            return;
        }

        // Status PENDING tidak perlu kirim email.
        // Hanya status Scheduled dan Cancelled yang mengirimkan notifikasi email.
        $statusLower = strtolower(trim((string) ($event->status ?? '')));
        $allowedStatuses = ['scheduled', 'schedule', 'cancelled', 'cancel', 'canceled'];

        if (!in_array($statusLower, $allowedStatuses)) {
            Log::info("COE email skipped for event {$event->id}: status '{$event->status}' tidak memerlukan pengiriman email.");
            return;
        }

        // Explicitly check must_send_email as boolean
        $mustSend = filter_var($event->must_send_email, FILTER_VALIDATE_BOOLEAN);
        
        if ($mustSend && !empty($event->invited_emails)) {
            $filteredEmails = $this->normalizeEmailRecipients($event->invited_emails);

            if (empty($filteredEmails)) {
                return;
            }

            $emails = implode(';', $filteredEmails);
            
            $attachments = [];
            $tempPath = null;
            
            if ($event->attachment) {
                $sas = GetBlobSasUri('aims-cntr', $event->attachment);
                $url = is_array($sas)
                    ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? null)
                    : $sas;
                    
                if ($url) {
                    try {
                        $client = new \GuzzleHttp\Client(['verify' => config('app.env') === 'production']);
                        $contents = $client->get($url)->getBody()->getContents();
                        
                        $tempPath = tempnam(sys_get_temp_dir(), 'coe_');
                        file_put_contents($tempPath, $contents);
                        
                        $attachments[] = [
                            'name' => basename($event->attachment),
                            'path' => $tempPath,
                        ];
                    } catch (\Throwable $e) {
                        Log::error('Failed to download attachment from blob for event email: ' . $e->getMessage());
                    }
                }
            }

            $isCancelled = in_array($statusLower, ['cancelled', 'cancel', 'canceled']);
            $subject = $isCancelled
                ? 'AIMS - Pembatalan Acara COE - ' . $event->title
                : 'AIMS - Undangan Acara COE - ' . $event->title;

            $this->sendEmailAuto(
                $emails,
                $subject,
                view('coe::emails.event_invitation', [
                    'event'       => $event,
                    'isCancelled' => $isCancelled,
                ])->render(),
                null,
                $attachments
            );

            // Clean up temporary file
            if ($tempPath && file_exists($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    /**
     * Upload file attachment to Azure Blob Storage.
     */
    private function handleFileUpload(Request $request)
    {
        if ($request->hasFile('file')) {
            $uploadedFile = $request->file('file');
            $filetype = $uploadedFile->getClientOriginalExtension();
            $file_name_clean = "" . Str::slug($request->title) . "-" . Str::slug(now()->toDateTimeString()) . ".$filetype";
            
            // Temp local path
            $tempPath = $uploadedFile->storeAs('tmp/coe_attachment', $file_name_clean, ['disk' => 'local']);
            $filePathTemp = storage_path('app/' . $tempPath);
            
            // Upload to Azure blob
            $blobResult = uploadToBlobStorage($file_name_clean, $filePathTemp, 'coe_attachment');
            
            // Delete temp file
            if (File::exists($filePathTemp)) {
                File::delete($filePathTemp);
            }
            
            return $blobResult;
        }

        return null;
    }

    /**
     * Download Excel template for COE Event Import.
     */
    public function downloadTemplate(Request $request)
    {
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \Modules\Coe\Exports\CoeEventTemplateExport(),
            'Template_Import_Agenda_COE.xlsx'
        );
    }

    /**
     * Export all / filtered COE events to Excel (mirip Document System export).
     */
    public function export(Request $request)
    {
        $query = Event::with(['category', 'section', 'user']);

        if ($request->has('category_id') && !empty($request->category_id)) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->has('search') && !empty($request->search)) {
            $query->where('title', 'like', "%{$request->search}%");
        }

        if ($request->has('status') && !empty($request->status)) {
            $query->where('status', $request->status);
        }

        $events = $query->orderBy('start_date', 'desc')->get();

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \Modules\Coe\Exports\CoeEventExport($events),
            'Daftar_Agenda_COE_' . date('Y-m-d') . '.xlsx'
        );
    }

    /**
     * Import COE events from uploaded Excel spreadsheet.
     */
    public function importEvents(Request $request, CoeEventImportService $importService)
    {
        $request->validate([
            'file'              => 'required|file|max:10240|mimes:xlsx,xls,csv',
            'send_notification' => 'nullable|boolean',
        ], [
            'file.required' => 'Berkas Excel wajib dipilih.',
            'file.file'     => 'Berkas yang diunggah tidak valid.',
            'file.max'      => 'Ukuran berkas tidak boleh melebihi 10 MB.',
            'file.mimes'    => 'Format berkas harus berupa Excel (.xlsx atau .xls).',
        ]);

        $sendNotification = filter_var($request->input('send_notification', false), FILTER_VALIDATE_BOOLEAN);

        $result = $importService->import(
            $request->file('file'),
            $request->user(),
            $sendNotification
        );

        if ($result['created'] > 0) {
            UserActivityLogService::log(
                module: 'coe',
                action: 'import',
                resource: 'CoeEvent',
                resourceId: null,
                description: "Mengimpor {$result['created']} agenda COE dari berkas Excel",
                newData: [
                    'created' => $result['created'],
                    'failed'  => $result['failed'],
                ],
                request: $request,
            );
        }

        if (!$result['success'] && $result['created'] === 0) {
            return ResponseFormatter::error($result, $result['message'], 422);
        }

        return ResponseFormatter::success($result, $result['message']);
    }
}
