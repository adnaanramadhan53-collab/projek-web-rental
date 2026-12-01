<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\OperatingHour;
use App\Services\StoreStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OperatingHourController extends Controller
{
    public function index(StoreStatus $store): View
    {
        return view('jam-operasional.index', [
            'hours' => $store->week(),
            'store' => $store->today(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'days' => ['required', 'array'],
            'days.*.open_time' => ['nullable', 'date_format:H:i'],
            'days.*.close_time' => ['nullable', 'date_format:H:i'],
            'days.*.is_closed' => ['nullable', 'boolean'],
        ], [
            'days.*.open_time.date_format' => 'Format jam buka tidak valid.',
            'days.*.close_time.date_format' => 'Format jam tutup tidak valid.',
        ]);

        $payload = [];
        $errors = [];

        foreach (OperatingHour::DAYS as $day => $name) {
            $row = $request->input("days.{$day}", []);
            $closed = filter_var($row['is_closed'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $open = $row['open_time'] ?? null;
            $close = $row['close_time'] ?? null;

            if (! $closed) {
                if (! $open || ! $close) {
                    $errors["days.{$day}.open_time"] = "Jam buka dan jam tutup {$name} wajib diisi.";
                } elseif ($close <= $open) { // "HH:MM" berpadding nol, aman dibandingkan sebagai string
                    $errors["days.{$day}.close_time"] = "Jam tutup {$name} harus setelah jam buka.";
                }
            }

            $payload[$day] = ['closed' => $closed, 'open' => $open, 'close' => $close];
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $changed = false;

        foreach ($payload as $day => $row) {
            $hour = OperatingHour::where('day_of_week', $day)->firstOrFail();

            $hour->is_closed = $row['closed'];

            // Input time yang di-disable (hari libur) tidak terkirim -> jam lama dipertahankan.
            if (! $row['closed']) {
                $hour->open_time = $row['open'].':00';
                $hour->close_time = $row['close'].':00';
            }

            if ($hour->isDirty()) {
                $changed = true;
                $hour->save();
            }
        }

        if ($changed) {
            AppNotification::record(
                AppNotification::TYPE_OPERASIONAL,
                'Jam operasional diperbarui',
                'Perubahan jadwal buka/tutup telah disimpan.',
            );
        }

        return redirect()
            ->route('jam.index')
            ->with('status', $changed ? 'Jadwal jam operasional disimpan.' : 'Tidak ada perubahan pada jadwal.');
    }
}
