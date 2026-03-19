<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class ActivateDocumentJob implements ShouldQueue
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
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        //
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->payload['certus_api_key'],
            'issuer-impersonate' => $this->payload['issuer'],
        ])
        ->put(env('CERTUS_BASE_API_URL_INTEGRATION') . '/batches' . '/' . $this->payload['batch_id'] . '/activation');

        if ($response->successful()) {
            DB::table('documents')->where('batch_id',$this->payload['batch_id'])
            ->update([
                'status' => 'ACTIVATED',
                'updated_at' => now()
            ]);
        } else {
            throw new \Exception("Document " . $this->payload['batch_id'] . " failed to activate!");
        }
    }
}
