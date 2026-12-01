<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel ini sengaja bernama rental_sessions agar tidak bentrok dengan
     * tabel `sessions` bawaan Laravel (driver session database).
     */
    public function up(): void
    {
        Schema::create('rental_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('customer_name');
            $table->timestamp('started_at');
            $table->unsignedInteger('duration_minutes');
            $table->unsignedInteger('price');              // total tarif sesi (Rupiah)
            $table->timestamp('finished_at')->nullable();  // terisi saat "Selesai & bayar"
            $table->timestamps();

            $table->index(['unit_id', 'finished_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_sessions');
    }
};
