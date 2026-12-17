<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')
                ->constrained('barang')
                ->cascadeOnDelete();
            $table->foreignId('pelapor_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('alasan', 80);
            $table->text('keterangan')->nullable();
            $table->enum('status', ['menunggu', 'ditindaklanjuti', 'diabaikan'])->default('menunggu');
            $table->text('catatan_admin')->nullable();
            $table->foreignId('ditangani_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('ditangani_pada')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['barang_id', 'pelapor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_barang');
    }
};
