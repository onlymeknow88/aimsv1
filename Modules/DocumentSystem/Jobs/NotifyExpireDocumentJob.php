<?php


namespace Modules\DocumentSystem\Jobs;

use Modules\DocumentSystem\Entities\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyExpireDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $receiver;
    public $ids;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($receiver, $ids)
    {
        $this->receiver = $receiver;
        $this->ids = $ids;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        if (empty($this->ids) || empty($this->receiver)) {
            return;
        }

        $data = [];
        foreach ($this->ids as $id) {
            $document = Document::select(
                'title',
                'id',
                'sop_number',
                'sop_add_win',
                'sop_add_form',
                'document_number',
                'document_level',
                'department_id',
                'prefix_code'
            )->find($id);

            if (! $document) {
                continue;
            }

            $data[] = [
                'title' => $document->title,
                'document_number' => $document->document_number ?? '-',
            ];
        }

        if (empty($data)) {
            return;
        }

        $receiver = is_array($this->receiver)
            ? implode(';', $this->receiver)
            : $this->receiver;

        $html = view('documentsystem::email_templates.expire_document', [
            'documents' => $data,
        ])->render();

        sendPowerAutomateEmail([
            'SendTo'        => $receiver,
            'Title'         => 'AIMS - Dokumen Kedaluwarsa',
            'MsgBody'       => $html,
            'AttchmentPath' => '',
            'AttchmentName' => '',
            'SendCC'        => '',
        ]);
    }
}
