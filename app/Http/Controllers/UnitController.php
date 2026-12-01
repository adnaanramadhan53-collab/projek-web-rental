<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Unit;
use App\Services\SessionMonitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UnitController extends Controller
{
    /** Pilihan durasi sesi (menit) di form "Mulai sesi". */
    public const DURATIONS = [30, 60, 90, 120, 180, 240];

    public function index(SessionMonitor $monitor): View
    {
        $monitor->run();

        $groups = Unit::with('activeSession')
            ->orderBy('id')
            ->get()
            ->groupBy('type');

        return view('unit.index', [
            'groups' => $groups,
            'durations' => self::DURATIONS,
        ]);
    }

    /** Tandai / lepas status maintenance sebuah unit. */
    public function toggleMaintenance(Request $request, Unit $unit): RedirectResponse
    {
        $back = redirect()->to(route('unit.index').'#unit-'.$unit->id);

        if ($unit->isMaintenance()) {
            $unit->update(['status' => Unit::STATUS_AVAILABLE, 'maintenance_note' => null]);

            AppNotification::record(
                AppNotification::TYPE_INFO_SESI,
                "Unit {$unit->name} kembali tersedia",
                'Maintenance selesai, unit siap disewa lagi.',
                $unit->id,
            );

            return $back->with('status', "{$unit->name} kembali tersedia.");
        }

        if ($unit->activeSession()->exists()) {
            return $back->with('error', "{$unit->name} masih punya sesi berjalan. Selesaikan sesinya dulu.");
        }

        $data = $request->validateWithBag('maint'.$unit->id, [
            'maintenance_note' => ['nullable', 'string', 'max:120'],
        ], [
            'maintenance_note.max' => 'Catatan maksimal 120 karakter.',
        ]);

        $note = trim((string) ($data['maintenance_note'] ?? ''));

        $unit->update([
            'status' => Unit::STATUS_MAINTENANCE,
            'maintenance_note' => $note !== '' ? $note : null,
        ]);

        AppNotification::record(
            AppNotification::TYPE_INFO_SESI,
            "Unit {$unit->name} maintenance",
            ($note !== '' ? "{$note}, unit" : 'Unit').' ditandai maintenance oleh '.$request->user()->role.'.',
            $unit->id,
        );

        return $back->with('status', "{$unit->name} ditandai maintenance.");
    }
}
