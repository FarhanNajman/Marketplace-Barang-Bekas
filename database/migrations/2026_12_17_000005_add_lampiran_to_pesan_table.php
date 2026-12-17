<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesan', function (Blueprint $table) {
            if (! Schema::hasColumn('pesan', 'lampiran_path')) {
                $table->string('lampiran_path')->nullable()->after('isi_pesan');
            }

            if (! Schema::hasColumn('pesan', 'lampiran_tipe')) {
                $table->string('lampiran_tipe', 20)->nullable()->after('lampiran_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pesan', function (Blueprint $table) {
            if (Schema::hasColumn('pesan', 'lampiran_tipe')) {
                $table->dropColumn('lampiran_tipe');
            }
            if (Schema::hasColumn('pesan', 'lampiran_path')) {
                $table->dropColumn('lampiran_path');
            }
        });
    }
};
