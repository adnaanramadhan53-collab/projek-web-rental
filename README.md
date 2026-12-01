# PlayZone Admin — Laravel

Konversi prototipe HTML (Login, Dashboard, Notifikasi, Jam Operasional) ke proyek Laravel 12
dengan database sungguhan (disesuaikan agar juga jalan di Laravel 10).

## Instalasi (Laravel 10, PHP 8.1+)

Versi ini sudah disesuaikan untuk **Laravel 10**. CSS/JS sudah dikompilasi ke `public/`,
jadi **tidak perlu Node/Vite/Tailwind**.

1. Copy **isi** folder ini ke root proyek Laravel Anda (yang ada file `artisan`).
   File yang akan menimpa bawaan: `app/Models/User.php`, `app/Providers/AppServiceProvider.php`,
   `routes/web.php`, `database/seeders/DatabaseSeeder.php`.
2. Tambahkan jadwal di `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule): void
{
    $schedule->command('playzone:check')->everyMinute()->withoutOverlapping();
}
```

3. Jalankan:

```bash
php artisan migrate --seed
php artisan serve
```

Login **admin / admin123** (atau **kasir / kasir123** dengan tab "Kasir").

Scheduler: `php artisan schedule:work` (dev) atau cron `* * * * * php artisan schedule:run`.
Tanpa scheduler, notifikasi tetap dibuat saat Dashboard / Unit / Notifikasi dibuka.

Zona waktu default `Asia/Jakarta` (`PLAYZONE_TIMEZONE` di `.env`). Di produksi set `PLAYZONE_SHOW_DEMO=false`.

Mengubah tampilan? Sumbernya di `resources/css/app.css` (Tailwind v4). Build ulang dengan
`npx @tailwindcss/cli -i resources/css/app.css -o public/css/playzone.css --minify`.

## Struktur

| Halaman asli | Route | Controller | View |
|---|---|---|---|
| login.html | `GET/POST /login` | `AuthController` | `auth/login` |
| dasbord.html | `GET /dashboard` | `DashboardController` | `dashboard` |
| notifikasi.html | `GET /notifikasi` (+ `?filter=`) | `NotificationController` | `notifikasi/index` |
| jam .html | `GET/PUT /jam-operasional` | `OperatingHourController` | `jam-operasional/index` |
| *(dibuat baru)* Unit & Sesi | `GET /unit` + aksi sesi | `UnitController`, `RentalSessionController` | `unit/index` |
| *(dibuat baru)* Alur Prototipe | `GET /alur` | `FlowController` | `alur/index` |

Layout bersama `layouts/app.blade.php` (sidebar, header, jam, badge notifikasi); ikon di
`components/icon`; logika status toko di `Services/StoreStatus`; notifikasi otomatis di
`Services/SessionMonitor` (`php artisan playzone:check`).

## Catatan penting

- **`unit.html` di ZIP ternyata salinan halaman Notifikasi** (keadaan setelah Kamis diset Libur),
  dan "Unit & Sesi" serta "Alur Prototipe" hanya tertaut di sidebar. Kedua halaman itu saya buat
  baru dengan design system yang sama — silakan sesuaikan dengan desain aslinya.
- Tampilan "Jam Hari Ini" saat toko buka dan teks status ("Sudah tutup", "Buka pukul …") saya
  simpulkan dari keadaan "Libur" yang ada di prototipe.
- Tarif per jam (PS4 6.000, PS5 10.000, VIP 25.000) dan akun kasir adalah asumsi; ubah di seeder.
- CSS memakai token tema asli prototipe, dikompilasi dengan Tailwind v4 ke `public/css/playzone.css`.
  Font Geist dimuat dari Google Fonts (file font tidak ada di ZIP).
- **Belum dijalankan end-to-end**: sandbox saya tidak bisa mengakses Packagist. Yang sudah
  diverifikasi: `php -l` semua file PHP & ekspresi Blade, keseimbangan tag/direktif Blade, dan
  kompilasi Tailwind (semua kelas valid). Jalankan `php artisan test` untuk menguji sisanya.
