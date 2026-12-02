<?php

namespace App\Http\Controllers;

use App\Models\RentalSession;
use App\Services\GoogleSheetSync;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    public function index(Request $request, GoogleSheetSync $sheetSync): View
    {
        $bulan = $this->resolveMonth($request->query('bulan'));
        [$year, $month] = explode('-', $bulan);

        $rows = $sheetSync->monthlySummaries($year, $month);

        $totalBulan = $rows->sum('total_pendapatan');
        $totalSesi  = $rows->sum('jumlah_sesi');

        // Daftar bulan yang tersedia (ada datanya) untuk dropdown filter
        $bulanTersedia = RentalSession::selectRaw("DATE_FORMAT(started_at, '%Y-%m') as bulan")
            ->groupByRaw("DATE_FORMAT(started_at, '%Y-%m')")
            ->orderByRaw('bulan DESC')
            ->pluck('bulan');

        // Pastikan bulan sekarang selalu ada di dropdown
        if (! $bulanTersedia->contains(now()->format('Y-m'))) {
            $bulanTersedia->prepend(now()->format('Y-m'));
        }

        $gsheetConfigured = $sheetSync->isConfigured();

        return view('riwayat.index', compact(
            'rows', 'totalBulan', 'totalSesi', 'bulan', 'bulanTersedia', 'gsheetConfigured'
        ));
    }

    /** Sinkronkan seluruh ringkasan harian pada bulan terpilih ke Google Sheets. */
    public function syncSheets(Request $request, GoogleSheetSync $sheetSync): RedirectResponse
    {
        $bulan = $this->resolveMonth($request->input('bulan'));
        $back = redirect()->route('riwayat.index', ['bulan' => $bulan]);

        if (! $sheetSync->isConfigured()) {
            return $back->with('error', 'GSHEET_WEBHOOK_URL belum diatur di Environment Variables (Vercel / .env).');
        }

        $result = $sheetSync->syncMonth($bulan);
        $label = Carbon::createFromFormat('Y-m', $bulan)->translatedFormat('F Y');

        if (! $result['ok']) {
            return $back->with('error', "Gagal menyinkronkan data bulan {$label} ke Google Sheets. Cek URL webhook Apps Script kamu.");
        }

        if ($result['count'] === 0) {
            return $back->with('status', "Belum ada data pendapatan pada bulan {$label} untuk disinkronkan.");
        }

        return $back->with('status', "Berhasil menyinkronkan {$result['count']} hari data pendapatan bulan {$label} ke Google Sheets.");
    }

    private function resolveMonth(?string $bulan): string
    {
        if (is_string($bulan) && preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            return $bulan;
        }

        return now()->format('Y-m');
    }
}
