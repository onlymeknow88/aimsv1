<?php

namespace Modules\DocumentSystem\Jobs;

use Modules\DocumentSystem\Entities\JsaDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyCreateJsaDocument implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, \App\Traits\SendsEmail;

    public $document_id;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($document_id)
    {
        $this->document_id = $document_id;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $document = JsaDocument::with([
            'peoples:document_id,email',
            'attachments:document_id,path',
            'user:id,name'
        ])->find($this->document_id);

        if (! $document || (!app()->isProduction() && !env('JSA_ENABLE_EMAIL', false))) {
            return;
        }

        $receiver = collect($document->peoples)->pluck('email')->filter()->implode(';');
        $attachments = $document->attachments;
        $attachmentPath = $attachments->isNotEmpty() ? $attachments->first()->path : '';
        $attachmentName = $attachmentPath ? basename($attachmentPath) : '';

        $attachmentsList = [];
        if ($attachmentPath) {
            try {
                $sas = GetBlobSasUri('aims-cntr', $attachmentPath);
                $url = is_array($sas)
                    ? ($sas['blobUriSas'] ?? $sas['sasUri'] ?? $sas['url'] ?? $sas['blobUri'] ?? null)
                    : $sas;
                if ($url) {
                    $client = new \GuzzleHttp\Client(['verify' => config('app.env') === 'production']);
                    $contents = $client->get($url)->getBody()->getContents();
                    $tempPath = tempnam(sys_get_temp_dir(), 'mail_jsa_');
                    file_put_contents($tempPath, $contents);
                    $attachmentsList[] = [
                        'name' => $attachmentName ?: 'document.pdf',
                        'path' => $tempPath,
                    ];
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Failed to download attachment for NotifyCreateJsaDocument job: ' . $e->getMessage());
            }
        }

        if ($receiver) {
            $html = view('documentsystem::email_templates.document_system_review', [
                'title'      => $document->title,
                'pic'        => $document->user->name,
                'action_url' => route('login'),
            ])->render();

            $this->sendEmailAuto(
                $receiver,
                'AIMS - Dokumen JSA Baru - ' . $document->title,
                $html,
                null,
                $attachmentsList
            );
        }

        foreach ($attachmentsList as $att) {
            if (isset($att['path']) && file_exists($att['path'])) {
                @unlink($att['path']);
            }
        }
    }
}
