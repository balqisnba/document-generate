<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class RevokeDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $payload;
    /**
     * Create a new job instance.
     */
    public function __construct($payload)
    {
        //
        $this->payload = $payload;
        // Payload Content:
        //     - certus_api_key
        //     - batch_id
        //     - issuer
        //     - name
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        //
        $url = env('CERTUS_BASE_API_URL_INTEGRATION') . '/batches' . '/' . $this->payload['batch_id'] . '/documents/revocation';
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->payload['certus_api_key'],
            'issuer-impersonate' => $this->payload['issuer'],
        ])
        ->post($url, [
            'documentIds' => $this->payload['name'],
            'reason' => 'Automated Revocation'
        ]);

        if ($response->successful()) {
            DB::table('documents')->where('batch_id',$this->payload['batch_id'])
            ->update([
                'status' => 'REVOKED',
                'updated_at' => now()
            ]);
        } else {
            throw new \Exception("Document " . $this->payload['batch_id'] . " failed to revoke!" . $this->payload['document_name']);
        }
    }
}
