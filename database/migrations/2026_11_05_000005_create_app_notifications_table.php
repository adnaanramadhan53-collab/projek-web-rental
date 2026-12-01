<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Notifikasi internal admin/kasir. Bukan tabel `notifications` bawaan
     * Laravel (itu untuk Notification channel database per-user).
     */
    public function up(): void
    {
        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();   // hampir_habis | waktu_habis | info_sesi | operasional
            $table->string('title');
            $table->text('message');
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('dedupe_key')->nullable()->unique(); // cegah notifikasi ganda
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
    }
};
