<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasColumn('asistencias', 'salida_at')) {
            Schema::table('asistencias', function (Blueprint $table) {
                $table->timestamp('salida_at')->nullable()->after('entrada_at');
            });
        }
    }
    public function down(): void {
        if (Schema::hasColumn('asistencias', 'salida_at')) {
            Schema::table('asistencias', function (Blueprint $table) {
                $table->dropColumn('salida_at');
            });
        }
    }
};