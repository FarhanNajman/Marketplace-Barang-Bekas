<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesan', function (Blueprint $table) {
            if (! Schema::hasColumn('pesan', 'dihapus_oleh_pembeli')) {
                $table->boolean('dihapus_oleh_pembeli')->default(false)->after('dibaca_pada');
            }
            if (! Schema::hasColumn('pesan', 'dihapus_oleh_penjual')) {
                $table->boolean('dihapus_oleh_penjual')->default(false)->after('dihapus_oleh_pembeli');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pesan', function (Blueprint $table) {
            if (Schema::hasColumn('pesan', 'dihapus_oleh_penjual')) {
                $table->dropColumn('dihapus_oleh_penjual');
            }
            if (Schema::hasColumn('pesan', 'dihapus_oleh_pembeli')) {
                $table->dropColumn('dihapus_oleh_pembeli');
            }
        });
    }
};
