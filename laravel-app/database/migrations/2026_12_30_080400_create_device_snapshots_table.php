<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sampel penjualan tiap 5 menit, untuk grafik.
     * Satu sampel per perangkat per interval (unik), sehingga proses yang berjalan dua kali tidak membuat data ganda.
     */
    public function up(): void
    {
        Schema::create('device_snapshots', function (Blueprint $table) {
            $table->id(); // BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY

            $table->foreignId('device_id')
                ->constrained('devices'); // FK ke devices.id

            $table->dateTime('captured_at');  // waktu sampel, dibulatkan ke 5 menit (UTC)

            $table->decimal('total_sales', 18, 2)->nullable();
            $table->decimal('current_sales', 18, 2)->nullable();
            $table->unsignedBigInteger('customer_served')->nullable();

            $table->unique(['device_id', 'captured_at']); // satu sampel per interval
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_snapshots');
    }
};