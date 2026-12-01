<?php

namespace App\Services;

use App\Models\RentalSession;
use App\Models\Unit;
use App\Support\Format;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Mengirim data transaksi pembayaran secara otomatis ke Google Spreadsheet
 * melalui Google Apps Script Webhook.
 */
class GoogleSheetSync
{
    public function sendTransaction(
        RentalSession $session,
        Unit $unit,
        string $jenis,
        int $minutes,
        int $amount,
        string $kasir,
    ): bool {
        $url = trim((string) config('playzone.gsheet_webhook_url'));

        if ($url === '') {
            return false;
        }

        $now = now();

        try {
            $response = Http::timeout(5)
                ->asJson()
                ->post($url, [
                    'tanggal' => $now->format('Y-m-d'),
                    'waktu' => $now->format('H:i:s'),
                    'sesi_id' => $session->id,
                    'jenis' => $jenis,
                    'unit' => $unit->name,
                    'tipe_unit' => $unit->type_label,
                    'pelanggan' => $session->customer_name,
                    'durasi_menit' => $minutes,
                    'durasi_teks' => Format::duration($minutes),
                    'nominal' => $amount,
                    'kasir' => $kasir,
                ]);

            if (! $response->successful()) {
                Log::warning('Gagal kirim transaksi ke Google Sheets.', [
                    'status' => $response->status(),
                    'session_id' => $session->id,
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            // Jangan gagalkan transaksi kasir jika koneksi ke Google Sheets bermasalah.
            Log::warning('Error koneksi Google Sheets: '.$e->getMessage(), [
                'session_id' => $session->id,
            ]);

            return false;
        }
    }
}
