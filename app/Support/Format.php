<?php

namespace App\Support;

/**
 * Pemformat kecil untuk tampilan (Rupiah & durasi sesi).
 */
final class Format
{
    /** 203000 -> "Rp 203.000" */
    public static function rupiah(int|float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    /** 180 -> "3 jam", 90 -> "1 jam 30 menit", 45 -> "45 menit" */
    public static function duration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return match (true) {
            $hours > 0 && $rest > 0 => "{$hours} jam {$rest} menit",
            $hours > 0 => "{$hours} jam",
            default => "{$rest} menit",
        };
    }
}
