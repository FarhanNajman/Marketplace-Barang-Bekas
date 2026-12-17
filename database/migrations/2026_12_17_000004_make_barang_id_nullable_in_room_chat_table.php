<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Izinkan barang_id bernilai null pada room_chat agar Admin BARANTAU
     * dapat mengirim pesan tindak lanjut laporan ke pelapor tanpa bentrok
     * dengan unique(barang_id, pembeli_id).
     */
    public function up(): void
    {
        Schema::table('room_chat', function (Blueprint $table) {
            $table->unsignedBigInteger('barang_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('room_chat', function (Blueprint $table) {
            $table->unsignedBigInteger('barang_id')->nullable(false)->change();
        });
    }
};
