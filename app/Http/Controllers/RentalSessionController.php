<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\RentalSession;
use App\Models\Unit;
use App\Services\GoogleSheetSync;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RentalSessionController extends Controller
{
    /** Mulai sesi baru di sebuah unit (pelanggan sudah bayar di kasir). */
    public function store(Request $request, Unit $unit, GoogleSheetSync $sheetSync): RedirectResponse
    {
        // Error bag per unit supaya pesan validasi muncul di kartu yang benar.
        $data = $request->validateWithBag('unit'.$unit->id, [
            'customer_name' => ['required', 'string', 'max:60'],
            'duration_minutes' => ['required', 'integer', 'in:'.implode(',', UnitController::DURATIONS)],
        ], [
            'customer_name.required' => 'Nama penyewa wajib diisi.',
            'customer_name.max' => 'Nama maksimal 60 karakter.',
            'duration_minutes.required' => 'Pilih durasi sesi.',
            'duration_minutes.in' => 'Durasi tidak valid.',
        ]);

        $back = redirect()->to(route('unit.index').'#unit-'.$unit->id);

        if ($unit->isMaintenance()) {
            return $back->with('error', "{$unit->name} sedang maintenance dan tidak bisa disewa.");
        }

        if ($unit->activeSession()->exists()) {
            return $back->with('error', "{$unit->name} masih dipakai sesi lain.");
        }

        $minutes = (int) $data['duration_minutes'];
        $name = trim($data['customer_name']);
        $price = RentalSession::priceFor($unit, $minutes);

        $session = $unit->rentalSessions()->create([
            'customer_name' => $name,
            'started_at' => now(),
            'duration_minutes' => $minutes,
            'price' => $price,
        ]);

        AppNotification::record(
            AppNotification::TYPE_INFO_SESI,
            "Sesi {$unit->name} dimulai",
            "{$name} telah membayar ".Format::rupiah($price)." dan memulai sesi ".Format::duration($minutes)." di {$unit->name}.",
            $unit->id,
        );

        $sheetSync->sendTransaction(
            $session,
            $unit,
            'Sewa Baru',
            $minutes,
            $price,
            $request->user()?->name ?? 'Kasir',
        );

        return $back->with('status', "Pembayaran ".Format::rupiah($price)." diterima. Sesi {$name} dimulai di {$unit->name}.");
    }

    /** Tambah waktu pada sesi yang sedang berjalan (30 / 60 menit). */
    public function extend(Request $request, RentalSession $rentalSession, GoogleSheetSync $sheetSync): RedirectResponse
    {
        $data = $request->validate([
            'minutes' => ['required', 'integer', 'in:30,60'],
        ]);

        $unit = $rentalSession->unit;
        $back = redirect()->to(route('unit.index').'#unit-'.$unit->id);

        if ($rentalSession->finished_at) {
            return $back->with('error', 'Sesi ini sudah selesai.');
        }

        $minutes = (int) $data['minutes'];
        $extraPrice = RentalSession::priceFor($unit, $minutes);

        $rentalSession->update([
            'duration_minutes' => $rentalSession->duration_minutes + $minutes,
            'price' => $rentalSession->price + $extraPrice,
        ]);

        AppNotification::record(
            AppNotification::TYPE_INFO_SESI,
            "Sesi {$unit->name} diperpanjang",
            "{$rentalSession->customer_name} membayar ".Format::rupiah($extraPrice)." dan menambah ".Format::duration($minutes)." di {$unit->name}.",
            $unit->id,
        );

        $sheetSync->sendTransaction(
            $rentalSession,
            $unit,
            'Perpanjang',
            $minutes,
            $extraPrice,
            $request->user()?->name ?? 'Kasir',
        );

        return $back->with('status', "Perpanjangan ".Format::duration($minutes)." diterima. Sesi {$unit->name} diperpanjang.");
    }

    /** "Selesai & bayar": tutup sesi dan bebaskan unit. */
    public function finish(RentalSession $rentalSession): RedirectResponse
    {
        $unit = $rentalSession->unit;
        $back = redirect()->to(route('unit.index').'#unit-'.$unit->id);

        if ($rentalSession->finished_at) {
            return $back->with('error', 'Sesi ini sudah selesai.');
        }

        $rentalSession->update(['finished_at' => now()]);

        AppNotification::record(
            AppNotification::TYPE_INFO_SESI,
            "Sesi {$unit->name} selesai",
            "{$rentalSession->customer_name} selesai bermain di {$unit->name}. Total ".Format::rupiah($rentalSession->price).' sudah dibayar di awal.',
            $unit->id,
        );

        return $back->with('status', "Sesi {$unit->name} selesai. {$rentalSession->customer_name} sudah lunas sejak awal.");
    }
}
