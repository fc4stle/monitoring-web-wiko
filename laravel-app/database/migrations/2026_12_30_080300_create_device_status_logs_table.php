<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat status: kondisi awal dan setiap perubahan ONLINE/OFFLINE.
     * Banyak kejadian per perangkat.
     */
    public function up(): void
    {
        Schema::create('device_status_logs', function (Blueprint $table) {
            $table->id(); // BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY

            $table->foreignId('device_id')
                ->constrained('devices'); // FK ke devices.id

            $table->string('status', 10);     // ONLINE atau OFFLINE
            $table->dateTime('changed_at');   // waktu kejadian (UTC)

            $table->index(['device_id', 'changed_at']); // untuk halaman riwayat per perangkat
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_status_logs');
    }
};