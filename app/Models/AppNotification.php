<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;

class AppNotification extends Model
{
    protected $table = 'app_notifications';

    public const TYPE_HAMPIR_HABIS = 'hampir_habis';
    public const TYPE_WAKTU_HABIS = 'waktu_habis';
    public const TYPE_INFO_SESI = 'info_sesi';
    public const TYPE_OPERASIONAL = 'operasional';

    /**
     * Metadata tiap tipe. Kelas Tailwind ditulis lengkap di sini (bukan
     * dirakit dinamis) supaya ikut ter-scan lewat @source di app.css.
     */
    public const TYPES = [
        self::TYPE_HAMPIR_HABIS => [
            'label' => 'Hampir Habis',
            'icon' => 'alarm-clock',
            'tone' => 'bg-warning/15 text-warning',
        ],
        self::TYPE_WAKTU_HABIS => [
            'label' => 'Waktu Habis',
            'icon' => 'timer-off',
            'tone' => 'bg-destructive/15 text-destructive',
        ],
        self::TYPE_INFO_SESI => [
            'label' => 'Info Sesi',
            'icon' => 'info',
            'tone' => 'bg-primary/15 text-primary',
        ],
        self::TYPE_OPERASIONAL => [
            'label' => 'Operasional',
            'icon' => 'clock',
            'tone' => 'bg-success/15 text-success',
        ],
    ];

    protected $casts = ['read_at' => 'datetime'];

    protected $fillable = [
        'type',
        'title',
        'message',
        'unit_id',
        'dedupe_key',
        'read_at',
    ];


    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function getIsReadAttribute(): bool
    {
        return $this->read_at !== null;
    }

    /** @return array{label: string, icon: string, tone: string} */
    public function getMetaAttribute(): array
    {
        return self::TYPES[$this->type] ?? self::TYPES[self::TYPE_INFO_SESI];
    }

    /** "16:11" untuk hari ini, "04 Nov, 16:11" untuk hari lain. */
    public function getTimeLabelAttribute(): string
    {
        return $this->created_at->isToday()
            ? $this->created_at->format('H:i')
            : $this->created_at->translatedFormat('d M, H:i');
    }

    public function markAsRead(): void
    {
        if (! $this->is_read) {
            $this->forceFill(['read_at' => now()])->save();
        }
    }

    /**
     * Catat notifikasi baru. Jika $dedupeKey sudah pernah dipakai, tidak
     * dibuat lagi (mengembalikan null) — aman dipanggil berulang oleh
     * scheduler tiap menit.
     */
    public static function record(
        string $type,
        string $title,
        string $message,
        ?int $unitId = null,
        ?string $dedupeKey = null,
        ?Carbon $at = null,
        bool $read = false,
    ): ?self {
        if ($dedupeKey !== null && static::where('dedupe_key', $dedupeKey)->exists()) {
            return null;
        }

        $notification = new static([
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'unit_id' => $unitId,
            'dedupe_key' => $dedupeKey,
            'read_at' => $read ? ($at ?? now()) : null,
        ]);

        if ($at) {
            $notification->created_at = $at;
            $notification->updated_at = $at;
        }

        try {
            $notification->save();
        } catch (QueryException $e) {
            if (! str_contains(strtolower($e->getMessage()), 'unique') && ! str_contains($e->getMessage(), 'Duplicate')) {
                throw $e;
            }

            return null; // proses lain sudah mencatatnya lebih dulu
        }

        return $notification;
    }
}
