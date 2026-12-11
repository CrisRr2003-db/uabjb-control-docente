<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\Aula;
use App\Models\Materia;
use App\Models\Asignacion;

class DocenteController extends Controller
{
    /**
     * 1. Lista de docentes (con sus asignaciones precargadas).
     */
    public function index()
    {
        $docentes = User::where('role', 'docente')
            ->with(['asignaciones.materia', 'asignaciones.aula'])
            ->orderBy('name')
            ->get();

        return view('admin.docentes.index', compact('docentes'));
    }

    /**
     * 2. Formulario para crear docente (solo datos personales).
     */
    public function create()
    {
        return view('admin.docentes.create');
    }

    /**
     * 3. Guardar al docente.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        try {
            User::create([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => Hash::make($data['password']),
                'role'     => 'docente',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al registrar docente: ' . $e->getMessage());

            return back()
                ->withInput()
                ->withErrors(['general' => 'No se pudo registrar al docente. Intenta nuevamente.']);
        }

        return redirect()
            ->route('docentes.index')
            ->with('success', 'Docente registrado. Ahora puedes asignarle sus horarios.');
    }

    /**
     * 4. Ver el perfil del docente con sus asignaciones.
     */
    public function show($id)
    {
        $docente = User::with(['asignaciones.materia', 'asignaciones.aula'])->findOrFail($id);

        $asignaciones = $docente->asignaciones;

        $aulas    = Aula::orderBy('nombre')->get();
        $materias = Materia::orderBy('nombre')->get();

        return view('admin.docentes.show', compact('docente', 'asignaciones', 'aulas', 'materias'));
    }

    /**
     * 5. Guardar un horario (asignación) para el docente.
     */
    public function guardarHorario(Request $request, $id)
    {
        // Validar que el docente exista
        $docente = User::findOrFail($id);

        $data = $request->validate([
            'curso'       => ['required', 'string', 'max:255'],
            'materia_id'  => ['required', 'exists:materias,id'],
            'aula_id'     => ['required', 'exists:aulas,id'],
            'dia'         => ['required', 'in:Lunes,Martes,Miércoles,Jueves,Viernes,Sábado'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin'    => ['required', 'date_format:H:i', 'after:hora_inicio'],
        ], [
            'hora_fin.after' => 'La hora de fin debe ser mayor que la hora de inicio.',
        ]);

        // Validación lógica: evitar choque de horarios del mismo docente
        $choqueDocente = Asignacion::where('user_id', $docente->id)
            ->where('dia', $data['dia'])
            ->where(function ($q) use ($data) {
                $q->whereBetween('hora_inicio', [$data['hora_inicio'], $data['hora_fin']])
                  ->orWhereBetween('hora_fin', [$data['hora_inicio'], $data['hora_fin']])
                  ->orWhere(function ($q2) use ($data) {
                      $q2->where('hora_inicio', '<=', $data['hora_inicio'])
                         ->where('hora_fin', '>=', $data['hora_fin']);
                  });
            })
            ->exists();

        if ($choqueDocente) {
            return back()->withInput()->withErrors([
                'general' => 'El docente ya tiene otra asignación en ese horario.',
            ]);
        }

        // Validación lógica: evitar choque de horarios en la misma aula
        $choqueAula = Asignacion::where('aula_id', $data['aula_id'])
            ->where('dia', $data['dia'])
            ->where(function ($q) use ($data) {
                $q->whereBetween('hora_inicio', [$data['hora_inicio'], $data['hora_fin']])
                  ->orWhereBetween('hora_fin', [$data['hora_inicio'], $data['hora_fin']])
                  ->orWhere(function ($q2) use ($data) {
                      $q2->where('hora_inicio', '<=', $data['hora_inicio'])
                         ->where('hora_fin', '>=', $data['hora_fin']);
                  });
            })
            ->exists();

        if ($choqueAula) {
            return back()->withInput()->withErrors([
                'general' => 'El aula ya está ocupada en ese horario por otro docente.',
            ]);
        }

        try {
            DB::transaction(function () use ($docente, $data) {
                Asignacion::create([
                    'user_id'     => $docente->id,
                    'materia_id'  => $data['materia_id'],
                    'aula_id'     => $data['aula_id'],
                    'curso'       => $data['curso'],
                    'dia'         => $data['dia'],
                    'hora_inicio' => $data['hora_inicio'],
                    'hora_fin'    => $data['hora_fin'],
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('Error al guardar horario: ' . $e->getMessage());

            return back()
                ->withInput()
                ->withErrors(['general' => 'No se pudo guardar el horario. Intenta nuevamente.']);
        }

        return redirect()
            ->route('docentes.show', $docente->id)
            ->with('success', 'Horario agregado correctamente.');
    }
}