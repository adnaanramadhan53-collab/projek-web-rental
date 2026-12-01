<?php

return [

    /*
    | Zona waktu toko. Dipakai untuk jam buka/tutup, hitung mundur sesi, dan
    | jam di header. (config/app.php bawaan Laravel memakai UTC.)
    */
    'timezone' => env('PLAYZONE_TIMEZONE', 'Asia/Jakarta'),

    'locale' => env('PLAYZONE_LOCALE', 'id'),

    /*
    | Tampilkan kotak "Akun demo prototipe" di halaman login.
    | WAJIB di-set false di produksi.
    */
    'show_demo_account' => env('PLAYZONE_SHOW_DEMO', true),

    /*
    | URL Webhook Google Apps Script untuk sinkronisasi transaksi otomatis
    | ke Google Spreadsheet. Kosongkan jika belum disambungkan.
    */
    'gsheet_webhook_url' => env('GSHEET_WEBHOOK_URL', ''),

];
