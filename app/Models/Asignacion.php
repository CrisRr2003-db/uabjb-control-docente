<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Asignacion extends Model
{
    use HasFactory;

    protected $table = 'asignaciones';

    protected $fillable = [
        'user_id',
        'materia_id',
        'aula_id',
        'curso',
        'dia',
        'hora_inicio',
        'hora_fin',
    ];

        /**
         * Relación con el usuario (docente) que dicta la clase.
         */
    public function docente()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

        /**
         * Relación con la materia.
         */
    public function materia()
    {
        return $this->belongsTo(Materia::class);
    }

        /**
         * Relación con el aula.
         */
    public function aula()
    {
        return $this->belongsTo(Aula::class);
    }
}