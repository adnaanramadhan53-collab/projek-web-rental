<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    /**
     * 13 unit: 6 PS4 + 4 PS5 (10 unit reguler) + 3 Ruang VIP PS5.
     * Tarif per jam adalah asumsi — sesuaikan dengan tarif toko Anda.
     */
    public function run(): void
    {
        $units = [];

        foreach (range(1, 6) as $i) {
            $units[] = [sprintf('PS4-%02d', $i), Unit::TYPE_PS4, 6000];
        }
        foreach (range(1, 4) as $i) {
            $units[] = [sprintf('PS5-%02d', $i), Unit::TYPE_PS5, 10000];
        }
        foreach (range(1, 3) as $i) {
            $units[] = ["VIP Room {$i}", Unit::TYPE_VIP, 25000];
        }

        foreach ($units as [$name, $type, $rate]) {
            Unit::updateOrCreate(['name' => $name], [
                'type' => $type,
                'rate_per_hour' => $rate,
            ]);
        }

        // Contoh dari notifikasi prototipe: PS4-05 sedang maintenance.
        Unit::where('name', 'PS4-05')->update([
            'status' => Unit::STATUS_MAINTENANCE,
            'maintenance_note' => 'Stik kanan bermasalah',
        ]);
    }
}
