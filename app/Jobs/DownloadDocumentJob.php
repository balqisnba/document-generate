<?php

namespace App\Jobs;

use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;


class DownloadDocumentJob implements ShouldQueue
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
        $max_attepts = 10;
        $attempts = 0;
        $delay = 10;
        $current_status = '';
        $response = null;
        //

        while (true) {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->payload['certus_api_key'],
                'issuer-impersonate' => $this->payload['issuer'],
            ])
            ->get(env('CERTUS_BASE_API_URL_INTEGRATION') . '/batches' . '/' . $this->payload['batch_id']);

            $current_status = $response['status'];
            $downloadable_status = ['GENERATED','DOWNLOADED'];

            if (!in_array($current_status,$downloadable_status)) { // $current_status != "GENERATED"
                sleep($delay);
                $attempts++;
            } else {
                break;
            }

            if ($attempts == $max_attepts) {
                throw new Exception("Maximum attempts limit reached. Issue with Document Generation for {$this->payload['batch_id']}");
            }
        }

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->payload['certus_api_key'],
            'issuer-impersonate' => $this->payload['issuer'],
        ])
        ->get(env('CERTUS_BASE_API_URL_INTEGRATION') . '/batches' . '/' . $this->payload['batch_id'] . '/download');

        if ($response->successful()) {
            $temp = tmpfile();
            fwrite($temp,$response->body());
            $meta = stream_get_meta_data($temp);
            $temp_path = $meta['uri'];

            $zip = new \ZipArchive();

            if ($zip->open($temp_path) == true) {
                for ($i = 0; $i <$zip->numFiles; $i++) {
                    $filename = $zip->getNameIndex($i);
                    $contents = $zip->getFromIndex($i);

                    if ($contents == false) {
                        continue;
                    } else {
                        if (str_ends_with(strtolower($filename), '.pdf')) {
                            $student_id_number = explode('_',basename($filename))[0];
                            Storage::disk('local')->put('unzipped/'. $student_id_number . '/' . 'PDF/' . basename($filename), $contents);
                        } else {
                            $student_id_number = explode('_',basename($filename))[0];
                            $new_filename = explode('.',basename($filename))[0] . '_QR.png';
                            Storage::disk('local')->put('unzipped/'. $student_id_number . '/' . 'QR/' . $new_filename, $contents);
                        }
                    }
                }
            }
            
            // Save as zip file in storage/app/zips/
            //Storage::disk("local")->put('zipped/' . $this->payload['batch_id'] . '.zip',$response->body());
        } else {
            throw new \Exception("Failed to download zip: " . $response->status());
        }

        DB::table('documents')->where('batch_id',$this->payload['batch_id'])
        ->update([
            'status' => 'DOWNLOADED',
            'updated_at' => now()
        ]);
    }
}
