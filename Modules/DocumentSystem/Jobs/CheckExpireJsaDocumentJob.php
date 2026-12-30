<?php

namespace Modules\DocumentSystem\Jobs;

use Modules\DocumentSystem\Entities\Document;
use Modules\DocumentSystem\Entities\JsaDocument;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class CheckExpireJsaDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        DB::beginTransaction();
        try {
            $documents = JsaDocument::select('id', 'status', 'doc_created', 'created_at')
                ->where('status', JsaDocument::ACTIVE)
                ->where('is_obsolate', false)
                ->get();

            $emails = [];
            $ids = [];
            foreach ($documents as $document) {
                $createdDate = $document->doc_created ? Carbon::parse($document->doc_created) : Carbon::parse($document->created_at);
                $expire_date = $createdDate->copy()->addDays(30);

                if ($expire_date <= Carbon::now()) {
                    $exp_doc = JsaDocument::with(['people', 'user', 'creator'])
                        ->find($document->id);
                    if (!$exp_doc) {
                        continue;
                    }

                    $ids[] = $document->id;
                    $peoples = $exp_doc->people;
                    if ($peoples && count($peoples) > 0) {
                        $pEmails = collect($peoples)->pluck('email')->filter()->all();
                        $emails = array_merge($emails, $pEmails);
                    }
                    if ($exp_doc->user?->email) {
                        $emails[] = $exp_doc->user->email;
                    }
                    if ($exp_doc->creator?->email) {
                        $emails[] = $exp_doc->creator->email;
                    }

                    $exp_doc->status = JsaDocument::EXPIRED;
                    $exp_doc->is_obsolate = true;
                    $exp_doc->save();

                    \Modules\DocumentSystem\Entities\JsaDocumentActivity::create([
                        'document_id'     => $exp_doc->id,
                        'user_id'         => null,
                        'status_document' => 'Document Expired',
                        'description'     => 'Masa berlaku JSA (30 hari) telah berakhir. Dokumen otomatis kedaluwarsa.',
                    ]);
                }
            }

            $emails = array_values(array_unique(array_filter($emails)));
            if (count($emails) > 0 && count($ids) > 0) {
                NotifyExpireJsaDocumentJob::dispatch($emails, $ids);
            }
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('CheckExpireJsaDocumentJob error: ' . $th->getMessage());
        }
    }
}
