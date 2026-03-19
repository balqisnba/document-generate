<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RunningNumberSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        DB::table('running_numbers')->insert([
            'student_type' => 'UG',
            'document_type' => 'TR',
            'prefix' => 'UG',
            'year' => 2025,
            'current_number' => 0,
            'leading_zeroes' => 5
        ]);

        DB::table('running_numbers')->insert([
            'student_type' => 'UG',
            'document_type' => 'SJ',
            'prefix' => 'UG',
            'year' => 2025,
            'current_number' => 0,
            'leading_zeroes' => 4
        ]);
    }
}
