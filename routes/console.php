<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Scheduler untuk playzone:check dipindahkan ke app/Console/Kernel.php
// karena project ini menggunakan Laravel 10 (Schedule facade di routes/console.php hanya tersedia di Laravel 11+).
