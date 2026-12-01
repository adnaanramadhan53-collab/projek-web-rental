<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();              // PS4-01, PS5-02, VIP Room 3, ...
            $table->string('type', 10)->index();           // ps4 | ps5 | vip
            $table->unsignedInteger('rate_per_hour');      // tarif per jam (Rupiah)
            $table->string('status', 20)->default('available'); // available | maintenance
            $table->string('maintenance_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
