<?php

namespace App\Http\Controllers;

use App\Models\RentalSession;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    public function index(Request $request): View
    {
        $bulan = $request->query('bulan', now()->format('Y-m'));

        // Validasi format bulan
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }

        [$year, $month] = explode('-', $bulan);

        // Kelompokkan sesi per hari dalam bulan yang dipilih
        $rows = RentalSession::selectRaw(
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

        return view('riwayat.index', compact(
            'rows', 'totalBulan', 'totalSesi', 'bulan', 'bulanTersedia'
        ));
    }
}
