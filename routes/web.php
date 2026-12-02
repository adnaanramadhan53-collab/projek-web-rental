<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FlowController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OperatingHourController;
use App\Http\Controllers\RentalSessionController;
use App\Http\Controllers\RiwayatController;
use App\Http\Controllers\UnitController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PlayZone Admin — rute web
|--------------------------------------------------------------------------
| Alur: /login -> /dashboard -> (Unit & Sesi | Notifikasi | Jam Operasional | Alur)
*/

Route::redirect('/', '/dashboard');
Route::redirect('/home', '/dashboard'); // tujuan default middleware guest di Laravel 10

// Hanya tamu (belum login). Yang sudah login otomatis dialihkan ke /dashboard.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.attempt');
});

// Panel internal: wajib login (admin atau kasir).
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Unit & Sesi
    Route::get('/unit', [UnitController::class, 'index'])->name('unit.index');
    Route::post('/unit/{unit}/maintenance', [UnitController::class, 'toggleMaintenance'])->name('unit.maintenance');
    Route::post('/unit/{unit}/sesi', [RentalSessionController::class, 'store'])->name('sesi.store');
    Route::post('/sesi/{rentalSession}/perpanjang', [RentalSessionController::class, 'extend'])->name('sesi.extend');
    Route::post('/sesi/{rentalSession}/selesai', [RentalSessionController::class, 'finish'])->name('sesi.finish');

    // Notifikasi
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllRead'])->name('notifikasi.read-all');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'markRead'])->name('notifikasi.read');

    // Khusus Admin (Kasir tidak memiliki akses)
    Route::middleware('admin')->group(function () {
        // Riwayat Pendapatan
        Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
        Route::post('/riwayat/sync-sheets', [RiwayatController::class, 'syncSheets'])->name('riwayat.sync-sheets');

        // Jam Operasional (jadwal)
        Route::get('/jam-operasional', [OperatingHourController::class, 'index'])->name('jam.index');
        Route::put('/jam-operasional', [OperatingHourController::class, 'update'])->name('jam.update');

        // Alur Prototipe
        Route::get('/alur', FlowController::class)->name('alur');
    });
});
