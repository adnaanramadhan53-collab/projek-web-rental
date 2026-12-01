<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperatingHour extends Model
{
    /** ISO-8601: 1 = Senin ... 7 = Minggu */
    public const DAYS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    protected $casts = [
            'day_of_week' => 'integer',
            'is_closed' => 'boolean',
        ];

    protected $fillable = [
        'day_of_week',
        'open_time',
        'close_time',
        'is_closed',
    ];


    public static function forToday(): ?self
    {
        return static::where('day_of_week', now()->dayOfWeekIso)->first();
    }

    public function getDayNameAttribute(): string
    {
        return self::DAYS[$this->day_of_week] ?? '';
    }

    /** "10:00" (kolom time menyimpan "10:00:00"). */
    public function getOpenHmAttribute(): string
    {
        return substr((string) $this->open_time, 0, 5);
    }

    public function getCloseHmAttribute(): string
    {
        return substr((string) $this->close_time, 0, 5);
    }

    /** Tutup tengah malam disimpan 23:59 (batas input time), ditampilkan 24:00. */
    public function getCloseLabelAttribute(): string
    {
        return $this->close_hm === '23:59' ? '24:00' : $this->close_hm;
    }

    /** "10:00–23:00" atau "Libur". */
    public function getRangeLabelAttribute(): string
    {
        return $this->is_closed ? 'Libur' : "{$this->open_hm}–{$this->close_label}";
    }
}
