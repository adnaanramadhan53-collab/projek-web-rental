<?php

namespace App\Services;

use App\Models\OperatingHour;
use Illuminate\Support\Collection;

/**
 * Menentukan status toko (BUKA/TUTUP) dari jadwal Jam Operasional.
 * Dipakai di header semua halaman, dashboard, login, dan halaman jadwal.
 */
class StoreStatus
{
    /**
     * @return array{
     *   open: bool, label: string, detail: string, headline: string,
     *   range: string, day: string, hour: ?OperatingHour
     * }
     */
    public function today(): array
    {
        $now = now();
        $hour = OperatingHour::forToday();
        $day = OperatingHour::DAYS[$now->dayOfWeekIso];

        if (! $hour || $hour->is_closed) {
            return $this->make(false, 'Libur hari ini', 'Libur', $day, $hour);
        }

        $open = $now->copy()->setTimeFromTimeString($hour->open_hm);
        $close = $hour->close_hm === '23:59'
            ? $now->copy()->setTime(23, 59, 59)       // "24:00" = akhir hari
            : $now->copy()->setTimeFromTimeString($hour->close_hm);

        $range = $hour->range_label;

        return match (true) {
            $now->lt($open) => $this->make(false, "Buka pukul {$hour->open_hm}", $range, $day, $hour),
            $now->gte($close) => $this->make(false, 'Sudah tutup', $range, $day, $hour),
            default => $this->make(true, "Buka hingga {$hour->close_label}", $range, $day, $hour),
        };
    }

    /** Jadwal satu minggu, urut Senin–Minggu. */
    public function week(): Collection
    {
        return OperatingHour::orderBy('day_of_week')->get();
    }

    private function make(bool $open, string $detail, string $range, string $day, ?OperatingHour $hour): array
    {
        return [
            'open' => $open,
            'label' => $open ? 'BUKA' : 'TUTUP',
            'detail' => $detail,
            'headline' => $open ? 'Sedang Buka' : 'Sedang Tutup',
            'range' => $range,
            'day' => $day,
            'hour' => $hour,
        ];
    }
}
