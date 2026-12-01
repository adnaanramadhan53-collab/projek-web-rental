<?php

namespace App\Console\Commands;

use App\Services\SessionMonitor;
use Illuminate\Console\Command;

class CheckSessions extends Command
{
    protected $signature = 'playzone:check';

    protected $description = 'Periksa sesi & jam operasional, lalu buat notifikasi otomatis (hampir habis, waktu habis, buka/tutup)';

    public function handle(SessionMonitor $monitor): int
    {
        $created = $monitor->run();

        $this->info("Selesai. {$created} notifikasi baru dibuat.");

        return self::SUCCESS;
    }
}
