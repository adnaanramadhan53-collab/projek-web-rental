<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Akun demo dari halaman login prototipe: admin / admin123
        User::updateOrCreate(['username' => 'admin'], [
            'name' => 'Budi Santoso',
            'email' => 'admin@playzone.test',
            'role' => User::ROLE_ADMIN,
            'password' => Hash::make('admin123'),
        ]);

        // Tab "Kasir" di halaman login perlu satu akun kasir untuk dicoba.
        User::updateOrCreate(['username' => 'kasir'], [
            'name' => 'Kasir PlayZone',
            'email' => 'kasir@playzone.test',
            'role' => User::ROLE_KASIR,
            'password' => Hash::make('kasir123'),
        ]);
    }
}
