<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use App\Models\Document;
use App\Jobs\DownloadDocumentJob;

class GenerateDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $payload;

    /**
     * Create a new job instance.
     */
    public function __construct(array $payload)
    {
        //
        $this->payload = $payload;
        // Payload Content:
        //     - certus_api_key
        //     - issuer
        //     - document_name
        //     - row: csv data
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        //
         $file_name = $this->payload['document_name'] . '.csv';

        $handle = fopen('php://temp', 'r+');
        if (is_array(reset($this->payload['row']))) {
            fputcsv($handle, array_keys($this->payload['row'][0]));

            foreach ($this->payload['row'] as $row) {
                fputcsv($handle, array_values($row));
            }

        } else {
            fputcsv($handle, array_keys($this->payload['row']));
            fputcsv($handle, array_values($this->payload['row']));
        }

        rewind($handle);
        $csv = stream_get_contents($handle);

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->payload['certus_api_key'],
            'issuer-impersonate' => $this->payload['issuer'],
        ])
        ->attach(
            'csv',     // field name expected by API
            $handle,    // stream resource
            $file_name  // filename
        )
        ->post(env('CERTUS_BASE_API_URL_INTEGRATION') . '/batches', [
            'name' => $this->payload['document_name'],
            'description' => $this->payload['document_name'],
            'templateId' => $this->payload['template'],
            'documentTypeId' => env('CERTUS_DOCUMENT_TYPE_INTEGRATION'),
            'mergedPdf' => false
        ]);

        
        if ($response->failed()) {

            // Extract message (or full body)
            $errorMessage = $response->body(); // or json('message')

            // Throw an exception so Laravel logs it in failed_jobs
            throw new \Exception("API request failed: " . $errorMessage);
        }


        fclose($handle);

        //Document::create(['name' => $this->payload['row']['ID'], 'batch_id' => $response['batchId']]);
        $doc = Document::find($this->payload['id']);
        $doc->update([
            'batch_id' => $response['batchId'],
            'updated_at' => now()
        ]);

        DownloadDocumentJob::dispatch([
            'batch_id' => $response['batchId'],
            'certus_api_key' => $this->payload['certus_api_key'],
            'issuer' => $this->payload['issuer']
        ])->onQueue('download');
        // $path = 'processed/' . $file_name;
        // //Storage::disk('local')->put($path, $csv);
        // //Storage::disk('myDocuments')->put($path, $csv);
        // Storage::disk('local')->put($path, $csv);
    }
}
