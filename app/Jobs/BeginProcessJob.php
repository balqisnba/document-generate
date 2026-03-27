<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Document;
use App\Jobs\GenerateDocumentJob;
use App\Jobs\ActivateDocumentJob;
use App\Jobs\RevokeDocumentJob;

class BeginProcessJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $payload;

    /**
     * Create a new job instance.
     */
    public function __construct($payload)
    {
        $this->payload = $payload;

        // Content:
        //     - jobType
        //     - jobPayload
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        
        $jobType = $this->payload['jobType'] ?? null;
        $jobPayload = $this->payload['jobPayload'] ?? [];


        if ($jobType == "generate") {
            $csv = $jobPayload['csv'] ?? [];
            if (!empty($csv)) {
                foreach ($csv as $row) {
                    $doc = Document::create(['name' => $row['ID'],'student_type' => $jobPayload['student_type']]);
                    $payload = [
                        'id' => $doc->id,
                        'document_name' => $row['ID'],
                        'row' => $row,
                        'certus_api_key' => $jobPayload['user']->certus_api_key,
                        'issuer' => $jobPayload['user']->issuer,
                        'template' => $jobPayload['template']
                    ];
                    GenerateDocumentJob::dispatch($payload)->onQueue('generate');
                }
            }
        } elseif ($jobType == "activate") {
            foreach ($jobPayload['documents'] as $key => $value) {
                ActivateDocumentJob::dispatch([
                    "issuer" => $jobPayload['user']->issuer,
                    "certus_api_key" => $jobPayload['user']->certus_api_key,
                    "batch_id" => $value['batch_id']
                ])->onQueue('activate');
            }
        } elseif ($jobType == "revoke") {
            foreach($jobPayload['documents'] as $doc) {
                RevokeDocumentJob::dispatch([
                        "issuer" => $jobPayload['user']->issuer,
                        "certus_api_key" => $jobPayload['user']->certus_api_key,
                        "batch_id" => $doc['batch_id'],
                        "name" => [$doc['name']]
                    ])->onQueue('revoke');
            }
        }
    }
}
