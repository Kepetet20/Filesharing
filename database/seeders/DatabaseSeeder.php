<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@perusahaan.co.id'],
            [
                'name' => 'Admin Divisi',
                'password' => Hash::make('AdminDivisi123!'),
                'is_admin' => true,
            ]
        );
    }
}
