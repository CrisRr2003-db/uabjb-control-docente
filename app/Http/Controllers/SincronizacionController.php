<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Aula;
use App\Models\Materia;
use App\Models\Asignacion;

class SincronizacionController extends Controller
{
    public function sincronizar()
    {
        // Consumir la API externa creada en npoint.io
        $response = Http::withoutVerifying()->get('https://api.npoint.io/e5cc94e88c1ec7f3ebec');

        if ($response->failed()) {
            return back()->with('error', 'No se pudo conectar con la API institucional.');
        }

        $data = $response->json();

        DB::transaction(function () use ($data) {
            // 1. Registrar Aulas (si ya existen, conserva sus coordenadas/polígonos del mapa)
            foreach ($data['aulas'] ?? [] as $item) {
                $aula = Aula::where('nombre', $item['nombre'])->first();
                if (!$aula) {
                    $aula = new Aula();
                    $aula->nombre = $item['nombre'];
                    $aula->latitud = -14.8348;
                    $aula->longitud = -64.9042;
                    $aula->radio_metros = 30;
                    $aula->save();
                }
            }

            // 2. Registrar Docentes con rol 'docente' y contraseña por defecto 12345678
            foreach ($data['docentes'] ?? [] as $item) {
                User::updateOrCreate(
                    ['email' => $item['email']],
                    [
                        'name' => $item['name'],
                        'password' => Hash::make('12345678'),
                        'role' => 'docente',
                    ]
                );
            }

            // 3. Registrar Materias y Asignaciones (Cursos y Horarios)
            foreach ($data['horarios'] ?? [] as $item) {
                $materia = Materia::where('nombre', $item['materia'])->first();
                if (!$materia) {
                    $materia = new Materia();
                    $materia->nombre = $item['materia'];
                    $materia->save();
                }

                $docente = User::where('email', $item['docente_email'])->first();
                $aula = Aula::where('nombre', $item['aula'])->first();

                if ($docente && $materia && $aula) {
                    Asignacion::updateOrCreate(
                        [
                            'user_id'     => $docente->id,
                            'materia_id'  => $materia->id,
                            'aula_id'     => $aula->id,
                            'curso'       => $item['semestre'],
                            'dia'         => $item['dia'],
                            'hora_inicio' => $item['hora_inicio'],
                        ],
                        [
                            'hora_fin'    => $item['hora_fin'],
                        ]
                    );
                }
            }
        });

        return back()->with('success', '¡Aulas, docentes, materias y horarios sincronizados desde la API!');
    }
}   