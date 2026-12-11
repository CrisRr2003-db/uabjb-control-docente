<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aulas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre'); // Ej: "Aula 101", "Laboratorio 3"
            $table->decimal('latitud', 10, 8); // Coordenada GPS exacta
            $table->decimal('longitud', 11, 8); // Coordenada GPS exacta
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aulas');
    }
};