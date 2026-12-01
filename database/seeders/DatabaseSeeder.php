<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data awal PlayZone.
     *
     * Untuk produksi (tanpa data contoh sesi & notifikasi), jalankan:
     *   php artisan db:seed --class=UserSeeder
     *   php artisan db:seed --class=OperatingHourSeeder
     *   php artisan db:seed --class=UnitSeeder
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            OperatingHourSeeder::class,
            UnitSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
