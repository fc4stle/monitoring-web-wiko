<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel perangkat: identitas dan konfigurasi tiap perangkat.
     * Setiap perangkat berada di satu lokasi (location_id).
     */
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id(); // BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY

            $table->foreignId('location_id')
                ->constrained('locations'); // NOT NULL, FK ke locations.id

            $table->string('device_code', 100)->unique(); // kode asli dari data lama, unik
            $table->string('legacy_name', 255);           // kunci lama untuk impor status dan log
            $table->string('site_name', 255);             // label perangkat dari data lama
            $table->string('alias', 255)->nullable();

            $table->string('connection_type', 30)->nullable(); // Single atau Multi
            $table->string('ont_serial_number', 100)->nullable();
            $table->string('customer_code', 100)->nullable(); // boleh berulang, jadi tidak unik

            $table->string('ont_ip', 45)->nullable();
            $table->string('router_address', 100)->nullable();
            $table->text('nodemcu_url')->nullable();  // URL admin, batasi akses

            $table->text('api_url')->nullable();       // endpoint backend
            $table->string('api_secret_ref', 255)->nullable(); // referensi ke penyimpanan rahasia, bukan token
            $table->text('detail_url')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};