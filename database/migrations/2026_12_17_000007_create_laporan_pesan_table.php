<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_pesan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesan_id')
                ->nullable()
                ->constrained('pesan')
                ->nullOnDelete();
            $table->foreignId('room_chat_id')
                ->constrained('room_chat')
                ->cascadeOnDelete();
            $table->foreignId('pelapor_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('terlapor_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->text('cuplikan_pesan')->nullable();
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
            $table->index(['pesan_id', 'pelapor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_pesan');
    }
};
