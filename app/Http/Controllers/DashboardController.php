<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\RentalSession;
use App\Models\Unit;
use App\Services\SessionMonitor;
use App\Services\StoreStatus;
use App\Support\Format;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(SessionMonitor $monitor, StoreStatus $store): View
    {
        $monitor->run();

        $units = Unit::with('activeSession')->orderBy('id')->get();

        $active = $units
            ->reject(fn (Unit $unit) => $unit->isMaintenance())
            ->map(fn (Unit $unit) => $unit->activeSession)
            ->filter()
            ->values();

        $attention = $active
            ->filter(fn ($session) => $session->needsAttention())
            ->sortBy('remaining_seconds')
            ->values();

        $stats = [
            'playing'      => $active->count(),
            'total'        => $units->count(),
            'available'    => $units->filter(fn (Unit $u) => $u->display_state === 'available')->count(),
            'attention'    => $attention->count(),
            // Pendapatan hari ini: semua sesi yang dimulai sejak 00:00 hari ini (sudah bayar di awal)
            'revenue'      => Format::rupiah(
                RentalSession::whereDate('started_at', today())->sum('price')
            ),
            'revenue_sessions' => RentalSession::whereDate('started_at', today())->count(),
        ];

        // Okupansi per kelompok unit (PS4 / PS5 / VIP)
        $occupancy = collect(Unit::TYPES)->map(function (string $label, string $type) use ($units) {
            $group = $units->where('type', $type);
            $playing = $group->filter(fn (Unit $u) => $u->display_state === 'playing')->count();

            return [
                'type' => $type,
                'label' => $label,
                'playing' => $playing,
                'total' => $group->count(),
                'percent' => $group->count() ? round($playing / $group->count() * 100, 4) : 0,
            ];
        })->values();

        return view('dashboard', [
            'stats' => $stats,
            'attention' => $attention,
            'occupancy' => $occupancy,
            'store' => $store->today(),
            'recent' => AppNotification::latest()->latest('id')->limit(4)->get(),
        ]);
    }
}
