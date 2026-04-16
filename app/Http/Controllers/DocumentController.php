<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Document;
use App\Jobs\GenerateDocumentJob;
use App\Jobs\ActivateDocumentJob;
use App\Jobs\RevokeDocumentJob;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Jobs\BeginProcessJob;
use Illuminate\Support\Facades\Http;

class DocumentController extends Controller
{
    public function getDocuments() {
        $user = Auth::user();
        $documents = Document::orderBy('updated_at', 'desc')->get();

        return view('documents.show', compact('documents'));
    }

    public function createDocuments(Request $request) {
        $user = Auth::user();
        $userRole = $user->role->name ?? null;
        if (!$userRole) {
            return back()->with('error', 'No role assigned');
        }

        $allowed = [
            'SUPER ADMIN' => ['UG', 'UG-SEPARA', 'PG'],
            'UG ADMIN' => ['UG'],
            'UG SEPARA ADMIN' => ['UG-SEPARA'],
            'PG ADMIN' => ['PG'],
        ];

        $studentType = $request->student_type;

        if (!in_array($studentType, $allowed[$userRole] ?? [])) {
            return back()->with('error', 'Not allowed');
        }

        $selection = $request['student_type'] . "_" . $request['document_type'];

        $student_type = $request['student_type'];
        $running_number = DB::table('running_numbers')
            ->where('student_type', $request['student_type'])
            ->where('document_type', $request['document_type'])
            ->first();

        $uploaded_csv = $request->hasFile('document_file') ? $request->file('document_file') : null;
        $check = $request->hasFile('document_file');

        list($cleaned_output,$template) = $this->selectDataProcess($selection,$running_number,$uploaded_csv);

        if (!empty($cleaned_output) || $cleaned_output != null) {
            $jobPayload = [
                    'user' => $user,
                    'student_type' => $student_type,
                    'template' => $template,
                    'csv' => $cleaned_output
                ];

            $payload = $this->createPayload('generate',$jobPayload);

            BeginProcessJob::dispatch($payload)->onQueue('process');
            // foreach ($cleaned_output as $row) {
            //     $doc = Document::create(['name' => $row['ID'],'student_type' => $student_type]);
            //     $payload = [
            //         'id' => $doc->id,
            //         'document_name' => $row['ID'],
            //         'row' => $row,
            //         'certus_api_key' => $user->certus_api_key,
            //         'issuer' => $user->issuer,
            //         'template' => $template
            //     ];
            //     GenerateDocumentJob::dispatch($payload)->onQueue('generate');
            // }

            DB::table('running_numbers')->where('student_type',$running_number->student_type)
            ->where('document_type',$running_number->document_type)
            ->update([
                'current_number' => $running_number->current_number,
                'updated_at' => now()
            ]);
        }

        return back();

        // return view('documents.create', compact('selection','cleaned_output','running_number','template','student_type','check'));

    }

    protected function selectDataProcess($selection,$running_number,$csv) {
        $output = null;
        $template = null;
            
        switch($selection) {
            case 'UG_TR':
                $template = 'utemKQVEMN';
                // $initial_column_selection = [
                //     DB::raw("'' AS ID"), DB::raw("'' AS SERIAL_NUMBER"), 'SESI_KONVO AS CONVO_SESSION','KOD_FAKULTI AS FACULTY_CODE', 'FAKULTI AS FACULTY',
                //     'KOD_PROGRAM AS PROGRAMME_CODE', 'PROGRAM AS PROGRAMME', 'NAMA AS NAME', 'NOMATRIK AS STUDENT_ID_NUMBER', 'NOKP AS IC/PASSPORT_NUMBER',
                //     'SESI_DAFTAR AS INTAKE_SESSION', 'TARIKH_LAHIR AS DATE_OF_BIRTH', 'JANTINA AS GENDER', 'TAHUN_KONVO AS GRADUATION',
                //     'TKH_SAH_SENAT AS SENATE_DATE', 'CGPA_AKHIR AS FINAL_CGPA/STATUS', 'JUM_ALL AS TOTAL_CREDIT', 'JKP_TANPA_GRED AS CREDIT_TRANSFER_WITHOUT_GRADE',
                //     'JKP_DENGAN_GRED AS CREDIT_TRANSFER_WITH_GRADE',
                //     'JKD AS TOTAL CREDIT_EARNED', DB::raw('0 AS CURRENT_PAGE,0 AS TOTAL_PAGES,0 AS PAGE_POINTS'),
                //     DB::raw("CASE
                //         WHEN TAG = 'PK_TANPA_GRED' THEN 'CREDIT TRANSFER WITHOUT GRADE'
                //         WHEN TAG = 'PK_BERGRED' THEN 'CREDIT TRANSFER WITH GRADE'
                //         WHEN TAG = 'PK_CTM' THEN 'CREDIT TRANSFER MOOC (CTM)'
                //         ELSE SESI
                //         END AS SEMESTER
                //     "), 'GPA', 'CGPA', 'JKD_BY_SESI AS CREDIT', "DL_BI AS DEAN_LIST", 'NAMA_KURSUS AS COURSE_NAME', 'GRED AS COURSE_GRADE',
                //     DB::raw("CONCAT_WS('|',KURSUS,STATUS_UM_UG,KREDIT,MATANILAI) AS COURSE_INFORMATION")];
                
                $normalisationMap = [
                    "ID" => ["type" => 'add', "default" => ''],
                    "SERIAL_NUMBER" => ["type" => 'add', "default" => ''],
                    "CONVO_SESSION" => ["type" => 'rename', "from" => 'SESI_KONVO'],
                    "FACULTY_CODE" => ["type" => 'rename', "from" => 'KOD_FAKULTI'],
                    "FACULTY" => ["type" => 'rename', "from" => 'FAKULTI'],
                    "PROGRAMME_CODE" => ["type" => 'rename', "from" => 'KOD_PROGRAM'],
                    "PROGRAMME" => ["type" => 'rename', "from" => 'PROGRAM'],
                    "NAME" => ["type" => 'rename', "from" => 'NAMA'],
                    "STUDENT_ID_NUMBER" => ["type" => 'rename', "from" => 'NOMATRIK'],
                    "IC/PASSPORT_NUMBER" => ["type" => 'rename', "from" => 'NOKP'],
                    "INTAKE_SESSION" => ["type" => 'rename', "from" => 'SESI_DAFTAR'],
                    "DATE_OF_BIRTH" => ["type" => 'rename', "from" => 'TARIKH_LAHIR'],
                    "GENDER" => ["type" => 'rename', "from" => 'JANTINA'],
                    "GRADUATION" => ["type" => 'rename', "from" => 'TAHUN_KONVO'],
                    "SENATE_DATE" => ["type" => 'rename', "from" => 'TKH_SAH_SENAT'],
                    "FINAL_CGPA/STATUS" => ["type" => 'rename', "from" => 'CGPA_AKHIR'],
                    "TOTAL_CREDIT" => ["type" => 'rename', "from" => 'JUM_ALL'],
                    "CREDIT_TRANSFER_WITHOUT_GRADE" => ["type" => 'rename', "from" => 'JKP_TANPA_GRED'],
                    "CREDIT_TRANSFER_WITH_GRADE" => ["type" => 'rename', "from" => 'JKP_DENGAN_GRED'],
                    "CREDIT_EARNED" => ["type" => 'rename', "from" => 'JKD'],
                    "CURRENT_PAGE" => ["type" => 'add', "default" => 0],
                    "TOTAL_PAGES" => ["type" => 'add', "default" => 0],
                    "PAGE_POINTS" => ["type" => 'add', "default" => 0],
                    "SEMESTER" => ["type" => 'conditional', "conditions" => [
                        ["if" => ["TAG" => "PK_TANPA_GRED"], "then" => 'CREDIT TRANSFER WITHOUT GRADE'],
                        ["if" => ["TAG" => "PK_BERGRED"], "then" => 'CREDIT TRANSFER WITH GRADE'],
                        ["if" => ["TAG" => "PK_CTM"], "then" => 'CREDIT TRANSFER MOOC (CTM)']
                    ], "default" => "SESI"],
                    "GPA" => ["type" => 'keep'],
                    "CGPA" => ["type" => 'keep'],
                    "CREDIT" => ["type" => 'rename', "from" => 'JKD_BY_SESI'],
                    "DEAN_LIST" => ["type" => 'rename', "from" => 'DL_BI'],
                    "COURSE_NAME" => ["type" => 'rename', "from" => 'NAMA_KURSUS'],
                    "COURSE_GRADE" => ["type" => 'rename', "from" => 'GRED'],
                    "COURSE_INFORMATION" => ["type" => 'merge', "separator" => '|', 'columns' => ['KURSUS','STATUS_UM_UG','KREDIT','MATANILAI']],
                ];

                if ($csv != null) {
                    $output = $this->dataFromCSV($csv);
                } else {
                    $output = $this->dataFromQuery('ug_transcript_data');
                }

                $output = $this->normaliseColumns($output,$normalisationMap);
                $output = $this->obtainTranscriptData($output);

                // $output = $this->queryTranscriptData('ug_transcript_data',$initial_column_selection);
                if ($output->isEmpty()) {
                    return [];
                }
                $output = $this->RowAdjustmentsUGTR($output,$running_number);
                $output = $this->getTotalPages($output);
                $output = $this->certusUGTranscriptDataFormat($output);
                break;
            case 'UG_SJ':
                $template = 'utemJQ54M1';
                // $initial_column_selection = [
                //     DB::raw("'' AS ID"), DB::raw("'' AS SERIAL_NUMBER"),
                //     "NAMA AS NAMA/NAME", "NOMATRIK AS NOMBOR MATRIK/STUDENT ID NUMBER", "NOKP AS NOMBOR IC/PASSPORT / IC/PASSPORT NUMBER",
                //     "NAMA_PROGRAM AS PROGRAM", "KELAS_IJAZAH_BM AS KELAS IJAZAH", "NamaTarikh_BM AS TARIKH SENAT","PROG_NAME AS PROGRAMME",
                //     "KELAS_IJAZAH_BI AS DEGREE CLASS", "NamaTarikh_BI AS SENATE DATE"
                // ];
                $normalisationMap = [
                    "ID" => ["type" => 'add', "default" => ''],
                    "SERIAL_NUMBER" => ["type" => 'add', "default" => ''],
                    "NAMA/NAME" => ["type" => 'rename', "from" => 'NAMA'],
                    "NOMBOR MATRIK/STUDENT ID NUMBER" => ["type" => 'rename', "from" => 'NOMATRIK'],
                    "IC/PASSPORT / IC/PASSPORT NUMBER" => ["type" => 'rename', "from" => 'NOKP'],
                    "PROGRAM" => ["type" => 'rename', "from" => 'NAMA_PROGRAM'],
                    "KELAS IJAZAH" => ["type" => 'rename', "from" => 'KELAS_IJAZAH_BM'],
                    "TARIKH SENAT" => ["type" => 'rename', "from" => 'NamaTarikh_BM'],
                    "PROGRAMME" => ["type" => 'rename', "from" => 'PROG_NAME'],
                    "DEGREE CLASS" => ["type" => 'rename', "from" => 'KELAS_IJAZAH_BI'],
                    "SENATE DATE" => ["type" => 'rename', "from" => 'NamaTarikh_BI'],
                ];

                if ($csv != null) {
                    $output = $this->dataFromCSV($csv);
                } else {
                    $output = $this->dataFromQuery('ug_sijil_data');
                }

                $output = $this->normaliseColumns($output,$normalisationMap);
                $output = $this->obtainCertificateData($output,$running_number);
                // $output = $this->queryCertificateData('ug_sijil_data',$initial_column_selection, $running_number);
                break;
            case 'UG_CR':
                return [];
                break;
            case 'UG-SEPARA_TR':
                break;
            case 'UG-SEPARA_SJ':
                break;
            case 'PG_TR':
                break;
            case 'PG_SJ':
                $template = 'utemZM1ZQE';
                // $initial_column_selection = [
                //     DB::raw("'' AS ID"), DB::raw("'' AS SERIAL_NUMBER"),
                //     "NAMA AS NAMA/NAME", "NOMATRIK AS NOMBOR MATRIK/STUDENT ID NUMBER", "IC AS NOMBOR IC/PASSPORT / IC/PASSPORT NUMBER",
                //     "PROGRAMBM AS PROGRAM", "KELASBM AS KELAS IJAZAH", "TkhSenatBM AS TARIKH SENAT","PROGRAMBI AS PROGRAMME",
                //     "KELASBI AS DEGREE CLASS", "TARIKHSENATBI AS SENATE DATE"
                // ];
                $normalisationMap = [
                    "ID" => ["type" => 'add', "default" => ''],
                    "SERIAL_NUMBER" => ["type" => 'add', "default" => ''],
                    "NAMA/NAME" => ["type" => 'rename', "from" => 'NAMA'],
                    "NOMBOR MATRIK/STUDENT ID NUMBER" => ["type" => 'rename', "from" => 'NOMATRIK'],
                    "IC/PASSPORT / IC/PASSPORT NUMBER" => ["type" => 'rename', "from" => 'IC'],
                    "PROGRAM" => ["type" => 'rename', "from" => 'PROGRAMBM'],
                    "KELAS IJAZAH" => ["type" => 'rename', "from" => 'KELASBM'],
                    "TARIKH SENAT" => ["type" => 'rename', "from" => 'TkhSenatBM'],
                    "PROGRAMME" => ["type" => 'rename', "from" => 'PROGRAMBI'],
                    "DEGREE CLASS" => ["type" => 'rename', "from" => 'KELASBI'],
                    "SENATE DATE" => ["type" => 'rename', "from" => 'TARIKHSENATBI'],
                ];

                if ($csv != null) {
                    $output = $this->dataFromCSV($csv);
                } else {
                    $output = $this->dataFromQuery('pg_sijil_data');
                }

                $output = $this->normaliseColumns($output,$normalisationMap);
                $output = $this->obtainCertificateData($output,$running_number);
                // $output = $this->queryCertificateData('pg_sijil_data',$initial_column_selection, $running_number);
                break;
            default:
        }
        return [$output,$template];
    }

    protected function dataFromQuery($table_name) {
        return DB::table($table_name)->get();
    }

    protected function dataFromCSV($csv) {
        $rows = collect();
        $header = null;

        if (($handle = fopen($csv->getRealPath(), 'r')) !== false) {
            while (($data = fgetcsv($handle)) !== false) {
                if (!$header) {
                    $header = $data;
                    continue;
                }
                $rows->push((object) array_combine($header, $data));
            }
            fclose($handle);
        }

        return $rows;

    }

    protected function normaliseColumns($rows,$normalisationMap) {
        return $rows->map(function($row) use ($normalisationMap) {
            $data = (array) $row;
            $normalised = [];
            
            foreach ($normalisationMap as $new_name => $rule) {
                switch ($rule['type']) {
                    case 'rename':
                        $old_name = $rule['from'];
                        $normalised[$new_name] = $data[$old_name] ?? null;
                        break;

                    case 'add':
                        $normalised[$new_name] = $rule['default'];
                        break;

                    case 'merge':
                        $arr = [];
                        foreach ($rule['columns'] as $col) {
                            array_push($arr,$data[$col]);
                        }
                        $normalised[$new_name] = implode($rule['separator'],$arr);
                        break;

                    case 'keep':
                        $normalised[$new_name] = $data[$new_name];
                        break;

                    case 'conditional':
                        $value = $data[$rule["default"]];
                        $found = false;
                        foreach ($rule['conditions'] as $condition) {
                            foreach ($condition['if'] as $if => $expected) {
                                if ($data[$if] == $expected) {
                                    $value = $condition['then'];
                                    $found = true;
                                    break;
                                }
                            }

                            if ($found) {
                                break;
                            }
                        }
                        $normalised[$new_name] = $value;
                        break;
                    
                    default:
                        # code...
                        break;
                }
            }

            return (object) $normalised;
        });
    }

    protected function obtainTranscriptData($rows) {
        return $rows->groupBy(['STUDENT_ID_NUMBER', 'SEMESTER']) // Group by student, then year
        ->flatMap(function ($sem) {
            return $sem->flatMap(function ($courses) {
                $courseCount = $courses->count(); // Count courses for this student-year

                // Add course_count to each row in this group
                return $courses->map(function ($row) use ($courseCount) {
                    $row->COURSE_COUNT = $courseCount;
                    return $row;
                });
            });
        })
        ->values();
    }

    // protected function queryTranscriptData($table_name,$column_selection) {
    //     return DB::table($table_name)->select($column_selection)->get()
    //     ->groupBy(['STUDENT_ID_NUMBER', 'SEMESTER']) // Group by student, then year
    //     ->flatMap(function ($sem) {
    //         return $sem->flatMap(function ($courses) {
    //             $courseCount = $courses->count(); // Count courses for this student-year

    //             // Add course_count to each row in this group
    //             return $courses->map(function ($row) use ($courseCount) {
    //                 $row->COURSE_COUNT = $courseCount;
    //                 return $row;
    //             });
    //         });
    //     })
    //     ->values();
    // }

    protected function obtainCertificateData($rows, $running_number) {
        return $rows->map(function ($row) {
            return (array) $row;
        })
        ->map(function ($row) use ($running_number) {
        // Rename one key
        $newRow = [];
        foreach ($row as $key => $value) {
            if ($key == "SERIAL_NUMBER") {
                $running_number->current_number++;
                $newRow['NOMBOR SIRI/SERIAL NUMBER'] = $running_number->prefix . str_pad($running_number->current_number,$running_number->leading_zeroes,"0",STR_PAD_LEFT);;
            } elseif ($key == "KELAS IJAZAH" || $key == "DEGREE CLASS") {
                if ($row[$key] == "" || $row[$key] == null) {
                    $newRow[$key . "@unsecured"] = $row[$key];
                } else {
                    $newRow[$key] = $row[$key];
                }
            }else {
                $newRow[$key] = $row[$key];
            }
        }

        $newRow['ID'] = $newRow['NOMBOR MATRIK/STUDENT ID NUMBER'] . "_SJ_" . $newRow['NOMBOR SIRI/SERIAL NUMBER'];
        return $newRow;
        })
        ->toArray();
    }

    // protected function queryCertificateData($table_name,$column_selection, $running_number) {
    //     return DB::table($table_name)->select($column_selection)->get()->map(function ($row) {
    //         return (array) $row;
    //     })
    //     ->map(function ($row) use ($running_number) {
    //     // Rename one key
    //     $newRow = [];
    //     foreach ($row as $key => $value) {
    //         if ($key == "SERIAL_NUMBER") {
    //             $running_number->current_number++;
    //             $newRow['NOMBOR SIRI/SERIAL NUMBER'] = $running_number->prefix . str_pad($running_number->current_number,$running_number->leading_zeroes,"0",STR_PAD_LEFT);;
    //         } elseif ($key == "KELAS IJAZAH" || $key == "DEGREE CLASS") {
    //             if ($row[$key] == "" || $row[$key] == null) {
    //                 $newRow[$key . "@unsecured"] = $row[$key];
    //             } else {
    //                 $newRow[$key] = $row[$key];
    //             }
    //         }else {
    //             $newRow[$key] = $row[$key];
    //         }
    //     }

    //     $newRow['ID'] = $newRow['NOMBOR MATRIK/STUDENT ID NUMBER'] . "_SJ_" . $newRow['NOMBOR SIRI/SERIAL NUMBER'];
    //     return $newRow;
    //     })
    //     ->toArray();
    // }

    public function activateDocuments(Request $request) {
        $user = Auth::user();
        $documents = Document::where('status','DOWNLOADED')->get('batch_id')->toArray();

        if (!empty($documents)) {
            $jobPayload = [
                'user' => $user,
                'documents' => $documents
            ];

            $payload = $this->createPayload('activate',$jobPayload);

            BeginProcessJob::dispatch($payload)->onQueue('process');
            // foreach ($documents as $key => $value) {
            //     ActivateDocumentJob::dispatch([
            //         "issuer" => $user->issuer,
            //         "certus_api_key" => $user->certus_api_key,
            //         "batch_id" => $value['batch_id']
            //     ])->onQueue('activate');
            // }

            return back()->with('success', 'All Documents activated successfully!');
        }

        return back();
    }

    protected function revokeDocuments(Request $request) {
        $user = Auth::user();
        $documents = Document::where('status','ACTIVATED')
        ->where('name','LIKE','%' . $request->quickSearch . '%')->get(['name','batch_id'])->toArray();
        $count = 0;
        
        if (!empty($documents)) {
            $jobPayload = [
                'user' => $user,
                'documents' => $documents
            ];

            $payload = $this->createPayload('revoke',$jobPayload);

            BeginProcessJob::dispatch($payload)->onQueue('process');
            // foreach($documents as $doc) {
            //     $count++;
            //     RevokeDocumentJob::dispatch([
            //             "issuer" => $user->issuer,
            //             "certus_api_key" => $user->certus_api_key,
            //             "batch_id" => $doc['batch_id'],
            //             "name" => [$doc['name']]
            //         ])->onQueue('revoke');
            // }

            return back()->with('success', 'All Documents revoked successfully!');
        }

        return back();
    }

    protected function RowAdjustmentsUGTR($query,$running_number) {
        $new_collection = collect();

        $first_pass = true;
        $course_count = 1;
        $current_semester = "";
        $current_student = "";
        $current_page = 1;
        $semester_points = 0;
        $gpa_points = 0;
        $current_points = 0;
        $max_points = 390;
        foreach ($query as $index => $item) {
            if ($current_student != $item->STUDENT_ID_NUMBER) {
                if (!$first_pass && $current_points + 135 > 390) { // 
                    $running_number->current_number++;
                    $current_page++;
                    $temp = $this->addLastPageUGTR($new_collection,$running_number,$current_page);
                    $new_collection->push($temp);
                }

                $first_pass = false;

                $current_points = 0;
                $running_number->current_number++;
                $current_page = 1;
                $current_student = $item->STUDENT_ID_NUMBER;
            }

            $semester_points = ($current_semester != $item->SEMESTER) ? 15 : 0;
            $current_semester = $item->SEMESTER;

            $gpa_points = ($course_count == $item->COURSE_COUNT) ? 23 : 0;

            $current_points += 12 + $semester_points + $gpa_points;

            if ($current_points > $max_points) {
                $current_points = 12 + 15 + $gpa_points;
                $running_number->current_number++;
                $current_page++;
            }

            $item->CURRENT_PAGE = $current_page;
            $item->SERIAL_NUMBER = $running_number->prefix . substr($item->GRADUATION,-2) . str_pad($running_number->current_number,$running_number->leading_zeroes,"0",STR_PAD_LEFT);
            $item->ID = collect([$item->STUDENT_ID_NUMBER,'TR','MS',$item->CURRENT_PAGE,$item->SERIAL_NUMBER])->join('_');
            $item->PAGE_POINTS = $current_points; // This changes the object in memory
            $item->COURSE_INFORMATION = $item->COURSE_INFORMATION . '|' . $course_count . '|' . $item->COURSE_COUNT;

            $new_collection->push($item);

            if ($course_count == $item->COURSE_COUNT) {
                $course_count = 1;
            } else {
                $course_count++;
            }
        }

        if ($current_points + 135 > 390) { // 
            $running_number->current_number++;
            $current_page++;
            $temp = $this->addLastPageUGTR($new_collection,$running_number,$current_page);
            $new_collection->push($temp);
        }

        return $new_collection;
    }

    protected function addLastPageUGTR($new_collection,$running_number,$current_page) {
        $temp = clone $new_collection->last();
        
        $temp->PAGE_POINTS = 135;
        $temp->SEMESTER = null;
        $temp->GPA = null;
        $temp->CGPA = null;
        $temp->CREDIT = null;
        $temp->DEAN_LIST = null;
        $temp->COURSE_NAME = null;
        $temp->COURSE_GRADE = null;
        $temp->COURSE_INFORMATION = null;
        $temp->COURSE_COUNT = null;

        $temp->CURRENT_PAGE = $current_page;
        $temp->SERIAL_NUMBER = $running_number->prefix . substr($temp->GRADUATION,-2) . str_pad($running_number->current_number,$running_number->leading_zeroes,"0",STR_PAD_LEFT);
        $temp->ID = collect([$temp->STUDENT_ID_NUMBER,'TR','MS',$temp->CURRENT_PAGE,$temp->SERIAL_NUMBER])->join('_');

        return $temp;
    }

    protected function certusUGTranscriptDataFormat($query) {
        $output = $query->groupBy('ID')
        ->map(function ($id) {
            $student_base = collect($id->first())->except([
                'CONVO_SESSION',
                'FACULTY_CODE',
                'PROGRAMME_CODE',
                'SEMESTER',
                'GPA',
                'CGPA',
                'CREDIT',
                'DEAN_LIST',
                'COURSE_NAME',
                'COURSE_GRADE',
                'COURSE_INFORMATION',
                'COURSE_COUNT',
                'PAGE_POINTS'
            ])
            ->mapWithKeys(function ($value,$key) {
                $renameMap = [
                    'SERIAL_NUMBER' => 'SERIAL NUMBER',
                    'STUDENT_ID_NUMBER' => 'STUDENT ID NUMBER',
                    'IC/PASSPORT_NUMBER' => 'IC/PASSPORT NUMBER',
                    'INTAKE_SESSION' => 'INTAKE SESSION',
                    'DATE_OF_BIRTH' => 'DATE OF BIRTH',
                    'SENATE_DATE' => 'SENATE DATE',
                    'FINAL_CGPA/STATUS' => 'FINAL CGPA/STATUS',
                    'TOTAL_CREDIT' => 'TOTAL CREDIT',
                    'CREDIT_TRANSFER_WITHOUT_GRADE' => 'CREDIT TRANSFER WITHOUT GRADE',
                    'CREDIT_TRANSFER_WITH_GRADE' => 'CREDIT TRANSFER WITH GRADE',
                    'TOTAL CREDIT_EARNED' => 'TOTAL CREDIT EARNED',
                    'CURRENT_PAGE' => 'CURRENT PAGE@unsecured',
                    'TOTAL_PAGES' => 'TOTAL PAGES@unsecured'
                ];

                $newKey = $renameMap[$key] ?? $key;
                return [$newKey => $value];
            })
            ->toArray();

            $row = $student_base;

            $semesters = $id->groupBy('SEMESTER')
            ->map(function ($sem_items) {
                $sem_info = $sem_items->first();
                return [
                    'SEMESTER' => $sem_info->SEMESTER,
                    'GPA' => $sem_info->GPA,
                    'CGPA' => $sem_info->CGPA,
                    'CREDIT_EARNED' => $sem_info->CREDIT,
                    'DEAN_LIST' => $sem_info->DEAN_LIST,
                    'COURSE_COUNT' => $sem_info->COURSE_COUNT,
                    'COURSES' => $sem_items->map(function ($course) {
                        return [
                            'COURSE_NAME' => $course->COURSE_NAME,
                            'COURSE_GRADE' => $course->COURSE_GRADE,
                            'COURSE_INFORMATION' => $course->COURSE_INFORMATION
                        ];
                    })->toArray()
                ];
            })->toArray();

            $sem_number = 1;

            foreach ($semesters as $sem) {
                $sub_sem = "";
                if (Str::contains($sem['SEMESTER'],'SPECIAL EXAM')) {
                    $row[Str::remove(['(',')'],$sem['SEMESTER'])] = $sem['SEMESTER'];
                    $sub_sem = Str::substr($sem['SEMESTER'],18,11);
                } elseif (Str::contains($sem['SEMESTER'],'CREDIT')) {
                    $row['CREDIT EXEMPTION'] = $sem['SEMESTER'];
                    $sub_sem = 'CREDIT EXEMPTION';
                } else if ($sem['SEMESTER'] == '' || $sem['SEMESTER'] == null) {
                    $sub_sem = ' ';
                    $row[' '] = '';
                } else {
                    $row[$sem['SEMESTER']] = $sem['SEMESTER'];
                    $sub_sem = Str::substr($sem['SEMESTER'],18,11);
                }

                if ($sem['GPA'] == 0 || $sem['GPA'] == '0' || $sem['GPA'] == '0.00' || $sem['GPA'] == null) {
                    $row[$sub_sem . ' GPA@unsecured'] = $sem['GPA'];
                    $row[$sub_sem . ' CGPA@unsecured'] = $sem['CGPA'];
                    $row[$sub_sem . ' CREDIT EARNED@unsecured'] = $sem['CREDIT_EARNED'];
                } else {
                    $row[$sub_sem . ' GPA'] = $sem['GPA'];
                    $row[$sub_sem . ' CGPA'] = $sem['CGPA'];
                    $row[$sub_sem . ' CREDIT EARNED'] = $sem['CREDIT_EARNED'];
                }

                if ($sem['DEAN_LIST'] == "" || $sem['DEAN_LIST'] == null) {
                    $row[$sub_sem . " DEAN'S LIST@unsecured"] = $sem['DEAN_LIST'];
                } else {
                    $row[$sub_sem . " DEAN'S LIST"] = $sem['DEAN_LIST'];
                }

                $row[$sub_sem . ' COURSE COUNT@unsecured'] = $sem['COURSE_COUNT'];

                $course_number = 1;

                foreach($sem['COURSES'] as $course) {
                    if ($course['COURSE_NAME'] != '' && $course['COURSE_NAME'] != null) {
                        $sub_course = explode('|',$course['COURSE_INFORMATION']);
                        $course_prefix = $sub_sem . ' ' . $sub_course[0] . (($sub_course[1] != "" || $sub_course[1] != null) ? ' ' . $sub_course[1] : '');
                        $row[$course_prefix] = $course["COURSE_NAME"];
                        $row[$course_prefix . ' GRADE'] = $course['COURSE_GRADE'];
                        $row['SEM ' . $sem_number . ' COURSE INFO ' . $course_number . '@unsecured'] = $course['COURSE_INFORMATION'];
                        $course_number++;
                    }
                }

                $sem_number++;
                
            }


            return $row;
        })->values();

        return $output;
    }

    protected function getTotalPages($query) {
        $output = $query
            ->groupBy('STUDENT_ID_NUMBER')
            ->flatMap(function ($items) {
                // Find max current_page for this ID
                $maxPage = $items->max('CURRENT_PAGE');

                // Add total_pages to each row
                return $items->map(function ($item) use ($maxPage) {
                    $item->TOTAL_PAGES = $maxPage;
                    return $item;
                });
            })
            ->values();

        return $output;
    }

    // public function store(Request $request)
    // {
    //     $request->validate([
    //         'document_file' => 'required|file|mimes:pdf,jpg,png|max:2048',
    //     ]);

    //     if ($request->hasFile('document_file')) {
    //         $file = $request->file('document_file');
    //         $path = $file->store('documents', 'public');
    //     }

    //     return back()->with('success', 'File uploaded!');
    // }

    public function view($id)
    {
        $document = Document::findOrFail($id);

        $student_id = explode('_',$document->name)[0];
        $relative = "unzipped/{$student_id}/PDF/{$document->name}.pdf";

        $exists = Storage::disk('local')->exists($relative);
        $path = Storage::disk('local')->path($relative);

        
        // dd([
        //     'relative' => $relative,
        //     'absolute' => Storage::disk('local')->path($relative),
        //     'exists_storage' => Storage::disk('local')->exists($relative),
        //     'exists_php' => file_exists(Storage::disk('local')->path($relative)),
        // ]);


        
        $streamUrl = $exists
            ? route('documents.stream', ['filename' => $document->name])
            : null;

        return view('documents.view', compact('document','exists','streamUrl','path'));
    }

    public function stream($filename)
    {
        $id = explode('_',$filename)[0];
        $relative = "unzipped/{$id}/PDF/{$filename}.pdf";

        if (!Storage::disk('local')->exists($relative)) {
            abort(404, 'File not found.');
        }

        $fullPath = Storage::disk('local')->path($relative);

        return response()->file($fullPath, [
            'X-Frame-Options' => 'ALLOWALL'
        ]);
    }

    protected function createPayload($jobType,$jobPayload) {
        //user,student_type,template,csv,documents
        $items = ['user','student_type','template','csv','documents'];
        $newPayload = [];

        foreach ($items as $item) {
            $newPayload[$item] = $jobPayload[$item] ?? null;
        }
        
        return [
                'jobType' => $jobType,
                'jobPayload' => $jobPayload
            ];
    }
}
