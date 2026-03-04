<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;

class UsersTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('users')->insert([
            'name' => 'Wan',
            'email' => 'wanmuhammad.shahriman@lembahsari.com',
            'password' => Hash::make('test123'),
            'certus_api_key' => Crypt::encryptString(env('CERTUS_API_KEY')),
            'issuer' => 'lembahsarisdnbhd'
        ]);
    }
}
