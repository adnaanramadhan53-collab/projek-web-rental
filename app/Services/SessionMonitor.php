<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\OperatingHour;
use App\Models\RentalSession;

/**
 * Membuat notifikasi otomatis:
 *  - sesi tersisa <= 5 menit  -> "Hampir Habis"
 *  - sesi habis               -> "Waktu Habis"
 *  - 30 menit sebelum tutup, saat tutup, saat buka -> "Operasional"
 *
 * Idempoten: setiap notifikasi punya dedupe_key, jadi aman dipanggil
 * berkali-kali (dari scheduler tiap menit maupun dari controller).
 */
class SessionMonitor
{
    public function run(): int
    {
        return $this->checkSessions() + $this->checkOperatingHours();
    }

    private function checkSessions(): int
    {
        $created = 0;

        RentalSession::active()->with('unit')->get()->each(function (RentalSession $session) use (&$created) {
            $unit = $session->unit;
            $remaining = $session->remaining_seconds;

            // duration_minutes ikut ke key: setelah sesi diperpanjang, peringatan baru boleh muncul lagi.
            $key = "session:{$session->id}:{$session->duration_minutes}";

            if ($remaining <= 0) {
                $notification = AppNotification::record(
                    AppNotification::TYPE_WAKTU_HABIS,
                    "{$unit->name} — waktu habis",
                    "Sesi {$session->customer_name} telah berakhir. Segera proses pembayaran.",
                    $unit->id,
                    "{$key}:habis",
                );
            } elseif ($remaining <= RentalSession::WARNING_SECONDS) {
                $minutes = max(1, (int) ceil($remaining / 60));

                $notification = AppNotification::record(
                    AppNotification::TYPE_HAMPIR_HABIS,
                    "{$unit->name} — sisa {$minutes} menit",
                    "Sesi {$session->customer_name} hampir habis. Tawarkan perpanjangan waktu.",
                    $unit->id,
                    "{$key}:hampir",
                );
            } else {
                return;
            }

            $created += $notification ? 1 : 0;
        });

        return $created;
    }

    private function checkOperatingHours(): int
    {
        $hour = OperatingHour::forToday();

        if (! $hour || $hour->is_closed) {
            return 0;
        }

        $now = now();
        $date = $now->toDateString();
        $open = $now->copy()->setTimeFromTimeString($hour->open_hm);
        $close = $hour->close_hm === '23:59'
            ? $now->copy()->setTime(23, 59, 59)
            : $now->copy()->setTimeFromTimeString($hour->close_hm);
        $preClose = $close->copy()->subMinutes(30);

        $created = 0;
        $type = AppNotification::TYPE_OPERASIONAL;

        // Saat jam buka
        if ($now->gte($open) && $now->lt($close)) {
            $created += (int) (bool) AppNotification::record(
                $type,
                'Toko dibuka',
                'Jam operasional hari ini dimulai. Semua unit siap digunakan.',
                null,
                "ops:open:{$date}",
                $open,
            );
        }

        // 30 menit sebelum tutup
        if ($now->gte($preClose) && $now->lt($close)) {
            $created += (int) (bool) AppNotification::record(
                $type,
                '30 menit sebelum tutup',
                'Jangan terima sesi baru yang melewati jam tutup.',
                null,
                "ops:pre-close:{$date}",
                $preClose,
            );
        }

        // Saat jam tutup
        if ($now->gte($close)) {
            $created += (int) (bool) AppNotification::record(
                $type,
                'Toko tutup',
                'Jam operasional berakhir. Selesaikan dan proses pembayaran semua sesi aktif.',
                null,
                "ops:close:{$date}",
                $close,
            );
        }

        return $created;
    }
}
