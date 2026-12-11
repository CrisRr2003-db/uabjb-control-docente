<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Asignacion;
use App\Models\Asistencia;
use App\Models\Aula;
use App\Models\Zona;
use Carbon\Carbon;

class DocenteDashboardController extends Controller
{
    public function index()
    {
        $docente = auth()->user();
        $ahora = Carbon::now();
        $horaActual = $ahora->format('H:i:s');

        $dias = [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
            7 => 'Domingo',
        ];

        $diaHoy = $dias[$ahora->dayOfWeekIso];

        $asignacionesHoy = Asignacion::with(['materia', 'aula'])
            ->where('user_id', $docente->id)
            ->where('dia', $diaHoy)
            ->orderBy('hora_inicio')
            ->get();

        $asignaciones = Asignacion::with(['materia', 'aula'])
            ->where('user_id', $docente->id)
            ->get();

        // Verifica si el docente tiene una clase activa en este preciso momento
        $claseActual = $asignacionesHoy->first(function ($asig) use ($horaActual) {
            return $horaActual >= $asig->hora_inicio && $horaActual <= $asig->hora_fin;
        });

        // Si aún no es hora, obtiene la próxima clase del día para mostrar cuándo se habilitará
        $proximaClase = !$claseActual
            ? $asignacionesHoy->first(fn($asig) => $asig->hora_inicio > $horaActual)
            : null;

        $enHorarioClase = (bool) $claseActual;

        $zonaCarrera = Zona::whereNotNull('poligono')->first()
            ?? Aula::whereNotNull('poligono')->first();

        $asistenciaHoy = Asistencia::where('user_id', $docente->id)
            ->whereDate('entrada_at', Carbon::today())
            ->latest('entrada_at')
            ->first();

        // Calcular segundos restantes (60 minutos)
        $segundosRestantes = 0;

        if ($asistenciaHoy && !$asistenciaHoy->salida_at) {
            $transcurridos = $asistenciaHoy->entrada_at->diffInSeconds($ahora);
            $segundosRestantes = max(0, 3600 - (int) $transcurridos);
        }

        return view('docente.dashboard', compact(
            'docente',
            'diaHoy',
            'asignacionesHoy',
            'asignaciones',
            'zonaCarrera',
            'asistenciaHoy',
            'segundosRestantes',
            'claseActual',
            'proximaClase',
            'enHorarioClase'
        ));
    }
}