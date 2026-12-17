<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wilayah', function (Blueprint $table) {
            if (! Schema::hasColumn('wilayah', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('id_induk');
            }
            if (! Schema::hasColumn('wilayah', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
        });
    }

    public function down(): void
    {
        Schema::table('wilayah', function (Blueprint $table) {
            if (Schema::hasColumn('wilayah', 'longitude')) {
                $table->dropColumn('longitude');
            }
            if (Schema::hasColumn('wilayah', 'latitude')) {
                $table->dropColumn('latitude');
            }
        });
    }
};
