<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Aula extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'latitud',
        'longitud',
        'radio_metros',
        'poligono', // <-- NUEVO
    ];

    protected $casts = [
        'poligono' => 'array', // <-- NUEVO
    ];
}