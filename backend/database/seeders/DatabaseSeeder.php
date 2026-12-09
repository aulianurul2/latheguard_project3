<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Utama Owner
        User::updateOrCreate(
            ['email' => 'owner@gmail.com'],
            [
                'name'     => 'owner',
                'password' => Hash::make('123456'),
                'role'     => 'owner',
            ]
        );

        // 2. Akun Contoh Teknisi (untuk uji pembatasan hak akses RBAC)
        User::updateOrCreate(
            ['email' => 'teknisi@latheguard.com'],
            [
                'name'     => 'Teknisi Workshop',
                'password' => Hash::make('123456'),
                'role'     => 'teknisi',
            ]
        );
    }
}