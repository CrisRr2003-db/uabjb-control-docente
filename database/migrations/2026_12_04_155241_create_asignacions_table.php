<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('asignaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // El Docente
            $table->foreignId('materia_id')->constrained('materias')->onDelete('cascade'); // La Materia
            $table->foreignId('aula_id')->constrained('aulas')->onDelete('cascade'); // El Aula
            $table->string('curso'); // Ej: "Primero A", "Segundo B"
            $table->string('dia'); // Ej: "Lunes"
            $table->time('hora_inicio'); // Ej: "15:30"
            $table->time('hora_fin'); // Ej: "16:15"
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asignaciones');
    }
};