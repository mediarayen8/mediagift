<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@gmail.com'], // Kunci unik agar tidak duplikat
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('password123'), // Password akun admin
                'role' => 'admin', // Role wajib 'admin'
            ]
        );
    }
}