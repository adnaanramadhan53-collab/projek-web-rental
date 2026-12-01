<?php

namespace Database\Seeders;

use App\Models\OperatingHour;
use Illuminate\Database\Seeder;

class OperatingHourSeeder extends Seeder
{
    /** Jadwal default sesuai panel "Jam Operasional" di halaman login. */
    public function run(): void
    {
        $schedule = [
            1 => ['10:00', '23:00'], // Senin
            2 => ['10:00', '23:00'], // Selasa
            3 => ['10:00', '23:00'], // Rabu
            4 => ['10:00', '23:00'], // Kamis
            5 => ['13:00', '23:59'], // Jumat  (tampil 13:00–24:00)
            6 => ['09:00', '23:59'], // Sabtu  (tampil 09:00–24:00)
            7 => ['09:00', '22:00'], // Minggu
        ];

        foreach ($schedule as $day => [$open, $close]) {
            OperatingHour::updateOrCreate(
                ['day_of_week' => $day],
                ['open_time' => $open.':00', 'close_time' => $close.':00', 'is_closed' => false],
            );
        }
    }
}
