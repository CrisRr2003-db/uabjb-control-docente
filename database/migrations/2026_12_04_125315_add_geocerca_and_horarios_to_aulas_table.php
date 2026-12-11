<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aulas', function (Blueprint $table) {
            if (!Schema::hasColumn('aulas', 'latitud')) {
                $table->decimal('latitud', 10, 8)->nullable()->after('poligono');
            }
            if (!Schema::hasColumn('aulas', 'longitud')) {
                $table->decimal('longitud', 11, 8)->nullable()->after('latitud');
            }
            if (!Schema::hasColumn('aulas', 'radio_metros')) {
                $table->integer('radio_metros')->default(300)->after('longitud');
            }
        });
    }

    public function down(): void
    {
        Schema::table('aulas', function (Blueprint $table) {
            // Eliminar solo si existen
            if (Schema::hasColumn('aulas', 'latitud')) {
                $table->dropColumn('latitud');
            }
            if (Schema::hasColumn('aulas', 'longitud')) {
                $table->dropColumn('longitud');
            }
            if (Schema::hasColumn('aulas', 'radio_metros')) {
                $table->dropColumn('radio_metros');
            }
        });
    }
};