<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Document;
use App\Jobs\GenerateDocumentJob;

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
        $csv = $this->payload['jobPayload']['csv'];
        foreach ($csv as $row) {
                $doc = Document::create(['name' => $row['ID'],'student_type' => $this->payload['jobPayload']['student_type']]);
                $payload = [
                    'id' => $doc->id,
                    'document_name' => $row['ID'],
                    'row' => $row,
                    'certus_api_key' => $this->payload['jobPayload']['user']->certus_api_key,
                    'issuer' => $this->payload['jobPayload']['user']->issuer,
                    'template' => $this->payload['jobPayload']['template']
                ];
                GenerateDocumentJob::dispatch($payload)->onQueue('generate');
            }
    }
}
