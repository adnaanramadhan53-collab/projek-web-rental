<?php

namespace App\Services;

use App\Models\RentalSession;
use App\Models\Unit;
use App\Support\Format;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Mengirim ringkasan pendapatan harian & transaksi ke Google Spreadsheet
 * melalui Google Apps Script Webhook.
 */
class GoogleSheetSync
{
    public function webhookUrl(): string
    {
        return trim((string) config('playzone.gsheet_webhook_url'));
    }

    public function isConfigured(): bool
    {
        return $this->webhookUrl() !== '';
    }

    /**
     * Ambil ringkasan pendapatan harian per tanggal untuk satu bulan (YYYY-MM).
     */
    public function monthlySummaries(int|string $year, int|string $month): Collection
    {
        return RentalSession::selectRaw(
            'DATE(started_at) as tanggal,
             COUNT(*) as jumlah_sesi,
             SUM(price) as total_pendapatan,
             SUM(CASE WHEN finished_at IS NOT NULL THEN 1 ELSE 0 END) as selesai,
             SUM(CASE WHEN finished_at IS NULL THEN 1 ELSE 0 END) as aktif'
        )
            ->whereYear('started_at', $year)
            ->whereMonth('started_at', $month)
            ->groupByRaw('DATE(started_at)')
            ->orderByRaw('DATE(started_at) DESC')
            ->get();
    }

    /**
     * Sinkronkan ringkasan pendapatan satu tanggal ke Google Sheets (upsert per tanggal).
     */
    public function syncDailySummary(CarbonInterface|string $date): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $targetDate = $date instanceof CarbonInterface ? $date->copy() : Carbon::parse($date);
        $dateString = $targetDate->format('Y-m-d');

        $row = RentalSession::selectRaw(
            'DATE(started_at) as tanggal,
             COUNT(*) as jumlah_sesi,
             SUM(price) as total_pendapatan,
             SUM(CASE WHEN finished_at IS NOT NULL THEN 1 ELSE 0 END) as selesai,
             SUM(CASE WHEN finished_at IS NULL THEN 1 ELSE 0 END) as aktif'
        )
            ->whereDate('started_at', $dateString)
            ->groupByRaw('DATE(started_at)')
            ->first();

        $formatted = $this->formatSummaryRow(
            $dateString,
            (int) ($row?->jumlah_sesi ?? 0),
            (int) ($row?->selesai ?? 0),
            (int) ($row?->aktif ?? 0),
            (int) ($row?->total_pendapatan ?? 0),
        );

        return $this->postPayload([
            'type' => 'daily_summary',
            'row' => $formatted,
        ], ['tanggal' => $dateString]);
    }

    /**
     * Sinkronkan seluruh ringkasan harian pada bulan tertentu (YYYY-MM) dalam satu request.
     *
     * @return array{ok: bool, count: int}
     */
    public function syncMonth(string $bulan): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'count' => 0];
        }

        [$year, $month] = explode('-', $bulan);
        $rows = $this->monthlySummaries($year, $month);

        if ($rows->isEmpty()) {
            return ['ok' => true, 'count' => 0];
        }

        $payloadRows = $rows->map(fn ($row) => $this->formatSummaryRow(
            (string) $row->tanggal,
            (int) $row->jumlah_sesi,
            (int) $row->selesai,
            (int) $row->aktif,
            (int) $row->total_pendapatan,
        ))->values()->all();

        $ok = $this->postPayload([
            'type' => 'daily_summary_batch',
            'bulan' => $bulan,
            'rows' => $payloadRows,
        ], ['bulan' => $bulan, 'count' => count($payloadRows)]);

        return ['ok' => $ok, 'count' => count($payloadRows)];
    }

    /**
     * Tetap tersedia jika ingin mengirim event transaksi satuan.
     */
    public function sendTransaction(
        RentalSession $session,
        Unit $unit,
        string $jenis,
        int $minutes,
        int $amount,
        string $kasir,
    ): bool {
        if (! $this->isConfigured()) {
            return false;
        }

        $now = now();

        return $this->postPayload([
            'type' => 'transaction',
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
        ], ['session_id' => $session->id]);
    }

    private function formatSummaryRow(
        string $tanggal,
        int $jumlahSesi,
        int $selesai,
        int $aktif,
        int $totalPendapatan,
    ): array {
        $carbon = Carbon::parse($tanggal);

        return [
            'tanggal' => $carbon->format('Y-m-d'),
            'tanggal_label' => $carbon->translatedFormat('l, d F Y'),
            'jumlah_sesi' => $jumlahSesi,
            'selesai' => $selesai,
            'aktif' => $aktif,
            'total_pendapatan' => $totalPendapatan,
            'updated_at' => now()->format('Y-m-d H:i:s'),
        ];
    }

    private function postPayload(array $payload, array $context = []): bool
    {
        $url = $this->webhookUrl();
        if ($url === '') {
            return false;
        }

        try {
            $response = Http::timeout(6)
                ->asJson()
                ->post($url, $payload);

            if (! $response->successful()) {
                Log::warning('Gagal kirim data ke Google Sheets.', array_merge($context, [
                    'status' => $response->status(),
                ]));

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            // Jangan gagalkan transaksi kasir jika koneksi ke Google Sheets bermasalah.
            Log::warning('Error koneksi Google Sheets: '.$e->getMessage(), $context);

            return false;
        }
    }
}
