<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('roles')->insert([
            ['name' => 'SUPER ADMIN',
            'description' => 'Responsible to oversee all operations within the website.'],
            ['name' => 'UG ADMIN',
            'description' => 'Responsible to oversee all operations for UG Students within the website.'],
            ['name' => 'UG SEPARA ADMIN',
            'description' => 'Responsible to oversee all operations for UG SEPARA Students within the website.'],
            ['name' => 'PG ADMIN',
            'description' => 'Responsible to oversee all operations for PG Students within the website.']
        ]);
    }
}
