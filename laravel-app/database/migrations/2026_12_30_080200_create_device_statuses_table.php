<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel status terbaru: maksimal satu baris per perangkat.
     * Perangkat yang belum pernah diperiksa belum punya baris di sini.
     */
    public function up(): void
    {
        Schema::create('device_statuses', function (Blueprint $table) {
            $table->id(); // BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY

            $table->foreignId('device_id')
                ->unique()                    // satu baris status per perangkat
                ->constrained('devices');     // FK ke devices.id

            $table->decimal('total_sales', 18, 2)->nullable();      // indeks 1 respons API
            $table->decimal('current_sales', 18, 2)->nullable();    // indeks 2 respons API
            $table->unsignedBigInteger('customer_served')->nullable(); // indeks 3 respons API

            $table->string('status', 10);                 // ONLINE atau OFFLINE
            $table->dateTime('status_changed_at')->nullable(); // kapan status terakhir berubah

            $table->dateTime('checked_at');               // kapan terakhir diperiksa
            $table->dateTime('last_seen_at')->nullable(); // kapan terakhir respons valid
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_statuses');
    }
};