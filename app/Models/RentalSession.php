<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class RentalSession extends Model
{
    /** Batas "hampir habis": 5 menit terakhir. */
    public const WARNING_SECONDS = 300;

    protected $casts = [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'duration_minutes' => 'integer',
            'price' => 'integer',
        ];

    protected $fillable = [
        'unit_id',
        'customer_name',
        'started_at',
        'duration_minutes',
        'price',
        'finished_at',
    ];


    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('finished_at');
    }

    public function getEndsAtAttribute(): Carbon
    {
        return $this->started_at->copy()->addMinutes($this->duration_minutes);
    }

    /** Sisa waktu dalam detik; negatif jika sudah lewat. */
    public function getRemainingSecondsAttribute(): int
    {
        return $this->ends_at->getTimestamp() - now()->getTimestamp();
    }

    public function isExpired(): bool
    {
        return $this->remaining_seconds <= 0;
    }

    /** Sisa <= 5 menit atau sudah habis -> masuk daftar "Perlu Perhatian". */
    public function needsAttention(): bool
    {
        return $this->remaining_seconds <= self::WARNING_SECONDS;
    }

    /** expired | warning | running (dipakai CSS .timer[data-state]). */
    public function getStateAttribute(): string
    {
        return match (true) {
            $this->isExpired() => 'expired',
            $this->needsAttention() => 'warning',
            default => 'running',
        };
    }

    /** Harga untuk sejumlah menit pada tarif unit (dibulatkan ke Rupiah). */
    public static function priceFor(Unit $unit, int $minutes): int
    {
        return (int) round($unit->rate_per_hour * $minutes / 60);
    }
}
