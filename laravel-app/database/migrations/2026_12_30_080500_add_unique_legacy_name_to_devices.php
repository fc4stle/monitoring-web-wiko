<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Log lama hanya menyimpan nama perangkat, jadi legacy_name harus unik
     * agar impor log tidak salah mengaitkan ke perangkat lain.
     */
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->unique('legacy_name');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropUnique('devices_legacy_name_unique');
        });
    }
};