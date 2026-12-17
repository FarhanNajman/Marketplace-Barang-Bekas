<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesan', function (Blueprint $table) {
            if (! Schema::hasColumn('pesan', 'reply_to_id')) {
                $table->foreignId('reply_to_id')
                    ->nullable()
                    ->after('pengirim_id')
                    ->constrained('pesan')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('pesan', function (Blueprint $table) {
            if (Schema::hasColumn('pesan', 'reply_to_id')) {
                $table->dropConstrainedForeignId('reply_to_id');
            }
        });
    }
};
