<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Unit extends Model
{
    public const TYPE_PS4 = 'ps4';
    public const TYPE_PS5 = 'ps5';
    public const TYPE_VIP = 'vip';

    /** Label kelompok unit (urutan = urutan tampil). */
    public const TYPES = [
        self::TYPE_PS4 => 'PlayStation 4',
        self::TYPE_PS5 => 'PlayStation 5',
        self::TYPE_VIP => 'Ruang VIP PS5',
    ];

    public const STATUS_AVAILABLE = 'available';
    public const STATUS_MAINTENANCE = 'maintenance';

    protected $casts = ['rate_per_hour' => 'integer'];

    protected $fillable = [
        'name',
        'type',
        'rate_per_hour',
        'status',
        'maintenance_note',
    ];


    public function rentalSessions(): HasMany
    {
        return $this->hasMany(RentalSession::class);
    }

    /** Sesi yang sedang berjalan (belum "Selesai & bayar"). */
    public function activeSession(): HasOne
    {
        return $this->hasOne(RentalSession::class)
            ->whereNull('finished_at')
            ->orderByDesc('id');
    }

    public function isVip(): bool
    {
        return $this->type === self::TYPE_VIP;
    }

    public function isMaintenance(): bool
    {
        return $this->status === self::STATUS_MAINTENANCE;
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? strtoupper($this->type);
    }

    /**
     * Status tampilan: maintenance | playing | available.
     * Membutuhkan relasi activeSession (eager load) agar tidak N+1.
     */
    public function getDisplayStateAttribute(): string
    {
        if ($this->isMaintenance()) {
            return 'maintenance';
        }

        return $this->activeSession ? 'playing' : 'available';
    }
}
