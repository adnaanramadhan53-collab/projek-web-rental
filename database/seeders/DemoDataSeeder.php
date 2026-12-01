<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\RentalSession;
use App\Models\Unit;
use App\Support\Format;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Data contoh yang meniru keadaan dashboard prototipe:
     * 7 dari 13 unit sedang bermain, 3 sesi sudah HABIS, estimasi Rp 203.000.
     * Waktu dibuat relatif terhadap "sekarang", jadi hitung mundur selalu masuk akal.
     */
    public function run(): void
    {
        if (RentalSession::query()->exists()) {
            return; // jangan menimpa data yang sudah ada
        }

        $now = now();

        // [unit, penyewa, durasi (menit), sudah berjalan (menit)]
        $sessions = [
            ['PS4-02', 'Dimas', 60, 65],            // habis 5 menit lalu
            ['PS4-01', 'Raka', 60, 20],
            ['PS4-04', 'Ayu', 60, 30],
            ['PS5-02', 'Bagas', 180, 185],          // habis 5 menit lalu
            ['PS5-04', 'Tono', 180, 60],
            ['VIP Room 3', 'Sinta', 120, 125],      // habis 5 menit lalu
            ['VIP Room 1', 'Kevin & Tim', 180, 30],
        ];

        foreach ($sessions as [$unitName, $customer, $duration, $elapsed]) {
            $unit = Unit::where('name', $unitName)->firstOrFail();
            $startedAt = $now->copy()->subMinutes($elapsed);

            $session = RentalSession::create([
                'unit_id' => $unit->id,
                'customer_name' => $customer,
                'started_at' => $startedAt,
                'duration_minutes' => $duration,
                'price' => RentalSession::priceFor($unit, $duration),
            ]);

            // Notifikasi sesi yang sudah lewat. dedupe_key sama dengan milik
            // SessionMonitor, jadi scheduler tidak membuat duplikatnya.
            $endsAt = $session->ends_at;
            $key = "session:{$session->id}:{$duration}";

            if ($session->isExpired()) {
                AppNotification::record(
                    AppNotification::TYPE_HAMPIR_HABIS,
                    "{$unit->name} — sisa 5 menit",
                    "Sesi {$customer} hampir habis. Tawarkan perpanjangan waktu.",
                    $unit->id,
                    "{$key}:hampir",
                    $endsAt->copy()->subMinutes(5),
                );
                AppNotification::record(
                    AppNotification::TYPE_WAKTU_HABIS,
                    "{$unit->name} — waktu habis",
                    "Sesi {$customer} telah berakhir. Segera proses pembayaran.",
                    $unit->id,
                    "{$key}:habis",
                    $endsAt,
                );
            }

            if ($unitName === 'VIP Room 1') {
                AppNotification::record(
                    AppNotification::TYPE_INFO_SESI,
                    "Sesi {$unit->name} dimulai",
                    "{$customer} memulai sesi ".Format::duration($duration)." di {$unit->name}.",
                    $unit->id,
                    null,
                    $startedAt,
                    read: true,
                );
            }
        }

        // Notifikasi lain dari prototipe.
        AppNotification::record(
            AppNotification::TYPE_OPERASIONAL,
            'Toko dibuka',
            'Jam operasional hari ini dimulai. Semua unit siap digunakan.',
            null,
            'ops:open:'.$now->toDateString(),
            $now->copy()->subHours(6),
            read: true,
        );

        $maintenance = Unit::where('name', 'PS4-05')->first();

        AppNotification::record(
            AppNotification::TYPE_INFO_SESI,
            'Unit PS4-05 maintenance',
            'Stik kanan bermasalah, unit ditandai maintenance oleh admin.',
            $maintenance?->id,
            null,
            $now->copy()->subHours(5),
        );
    }
}
