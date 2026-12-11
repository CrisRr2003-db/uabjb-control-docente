<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asistencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Docente
            $table->foreignId('aula_id')->constrained()->onDelete('cascade'); // Aula
            $table->timestamp('entrada_at'); // Hora exacta de entrada
            $table->timestamp('salida_at')->nullable(); // Hora exacta de salida
            $table->string('ip_address')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asistencias');
    }
};