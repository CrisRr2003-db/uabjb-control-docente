<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasColumn('asignaciones', 'curso')) {
            Schema::table('asignaciones', function (Blueprint $table) {
                $table->string('curso')->after('aula_id');
            });
        }
    }
    public function down(): void {
        if (Schema::hasColumn('asignaciones', 'curso')) {
            Schema::table('asignaciones', function (Blueprint $table) {
                $table->dropColumn('curso');
            });
        }
    }
};