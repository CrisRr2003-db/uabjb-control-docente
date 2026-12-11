<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Asistencia;
use App\Models\Asignacion;
use App\Models\Aula;
use App\Models\Justificacion;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class AdminModulosController extends Controller
{
    // 1. MÓDULO ASISTENCIAS
    public function asistencias(Request $request)
    {
        // Sincronizar cualquier justificación aprobada que aún no figure en asistencias
        foreach (Justificacion::where('estado', 'Aprobada')->get() as $justAprobada) {
            $this->registrarAsistenciaPorJustificacion($justAprobada);
        }

        $fecha = $request->input('fecha', Carbon::today()->toDateString());
        $verTodas = $request->boolean('todas');

        $query = Asistencia::with(['user', 'aula'])->orderByDesc('entrada_at');

        if (!$verTodas) {
            $query->whereDate('entrada_at', $fecha);
        }

        $asistencias = $query->get();

        return view('admin.asistencias.index', compact('asistencias', 'fecha', 'verTodas'));
    }

    public function confirmarManual($id)
    {
        $asistencia = Asistencia::findOrFail($id);
        if (!$asistencia->salida_at) {
            $asistencia->salida_at = Carbon::now();
            $asistencia->save();
        }

        return back()->with('success', 'Asistencia confirmada manualmente por el administrador.');
    }

    // 2. MÓDULO REPORTES (No confirmados, faltas y justificaciones)
    public function reportes(Request $request)
    {
        $fecha = $request->input('fecha', Carbon::today()->toDateString());
        $carbonFecha = Carbon::parse($fecha);
        $esHoy = $carbonFecha->isToday();
        $horaActual = Carbon::now()->format('H:i:s');

        $dias = [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
            7 => 'Domingo',
        ];

        $diaSemana = $dias[$carbonFecha->dayOfWeekIso];

        $programadas = Asignacion::with(['docente', 'materia', 'aula'])
            ->where('dia', $diaSemana)
            ->orderBy('hora_inicio')
            ->get();

        $totalProgramadas = $programadas->count();

        $asistenciasDia = Asistencia::whereDate('entrada_at', $fecha)->get()->keyBy('user_id');
        $justificacionesDia = Justificacion::whereDate('fecha', $fecha)->get()->keyBy('user_id');

        $noConfirmados = [];

        foreach ($programadas as $asig) {
            $asistencia = $asistenciasDia->get($asig->user_id);
            $justificacion = $justificacionesDia->get($asig->user_id);

            if (!$asistencia) {
                $aunNoInicia = $esHoy && ($asig->hora_inicio > $horaActual);

                $noConfirmados[] = [
                    'docente'       => $asig->docente?->name ?? 'Docente',
                    'materia'       => $asig->materia?->nombre ?? 'Materia',
                    'curso'         => $asig->curso,
                    'horario'       => $asig->hora_inicio . ' - ' . $asig->hora_fin,
                    'estado'        => $aunNoInicia
                        ? 'Clase en la tarde (Inicia ' . substr($asig->hora_inicio, 0, 5) . ')'
                        : 'No marcó asistencia',
                    'tipo_alerta'   => $aunNoInicia ? 'programada' : 'falta',
                    'justificacion' => $justificacion,
                ];
            } elseif ($asistencia && !$asistencia->salida_at) {
                $noConfirmados[] = [
                    'docente'       => $asig->docente?->name ?? 'Docente',
                    'materia'       => $asig->materia?->nombre ?? 'Materia',
                    'curso'         => $asig->curso,
                    'horario'       => $asig->hora_inicio . ' - ' . $asig->hora_fin,
                    'estado'        => 'Sin confirmar (Marcó ' . $asistencia->entrada_at->format('H:i') . ')',
                    'tipo_alerta'   => 'pendiente',
                    'justificacion' => $justificacion,
                ];
            }
        }

        $justificaciones = Justificacion::with('docente')
            ->orderByDesc('created_at')
            ->get();

        return view('admin.reportes.index', compact(
            'fecha',
            'diaSemana',
            'totalProgramadas',
            'noConfirmados',
            'justificaciones'
        ));
    }

    public function estadoJustificacion(Request $request, $id)
    {
        $request->validate(['estado' => 'required|in:Aprobada,Rechazada']);

        $justificacion = Justificacion::findOrFail($id);
        $justificacion->estado = $request->estado;
        $justificacion->save();

        if ($request->estado === 'Aprobada') {
            $this->registrarAsistenciaPorJustificacion($justificacion);
            return back()->with('success', 'Justificación aprobada y clase marcada como asistida.');
        }

        return back()->with('success', 'Justificación rechazada.');
    }

    private function registrarAsistenciaPorJustificacion(Justificacion $justificacion): void
    {
        $fecha = Carbon::parse($justificacion->fecha);
        $dias = [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
            7 => 'Domingo',
        ];
        $diaSemana = $dias[$fecha->dayOfWeekIso];

        $asignaciones = Asignacion::where('user_id', $justificacion->user_id)
            ->where('dia', $diaSemana)
            ->get();

        if ($asignaciones->isEmpty()) {
            $asignaciones = Asignacion::where('user_id', $justificacion->user_id)->take(1)->get();
        }

        $aulaDefaultId = Aula::value('id');

        if ($asignaciones->isEmpty()) {
            if (!$aulaDefaultId) {
                return;
            }

            $yaExiste = Asistencia::where('user_id', $justificacion->user_id)
                ->whereDate('entrada_at', $fecha->toDateString())
                ->exists();

            if (!$yaExiste) {
                Asistencia::create([
                    'user_id'    => $justificacion->user_id,
                    'aula_id'    => $aulaDefaultId,
                    'entrada_at' => $fecha->copy()->setTime(8, 0, 0),
                    'salida_at'  => $fecha->copy()->setTime(9, 0, 0),
                    'ip_address' => 'JUSTIFICACION',
                ]);
            }
            return;
        }

        foreach ($asignaciones as $asig) {
            $aulaId = $asig->aula_id ?? $aulaDefaultId;
            if (!$aulaId) {
                continue;
            }

            $entrada = Carbon::parse($fecha->toDateString() . ' ' . ($asig->hora_inicio ?? '08:00:00'));
            $salida  = Carbon::parse($fecha->toDateString() . ' ' . ($asig->hora_fin ?? '09:00:00'));

            $existente = Asistencia::where('user_id', $justificacion->user_id)
                ->where('aula_id', $aulaId)
                ->whereDate('entrada_at', $fecha->toDateString())
                ->first();

            if ($existente) {
                if (!$existente->salida_at) {
                    $existente->salida_at  = $salida;
                    $existente->ip_address = 'JUSTIFICACION';
                    $existente->save();
                }
            } else {
                Asistencia::create([
                    'user_id'    => $justificacion->user_id,
                    'aula_id'    => $aulaId,
                    'entrada_at' => $entrada,
                    'salida_at'  => $salida,
                    'ip_address' => 'JUSTIFICACION',
                ]);
            }
        }
    }

    // 3. MÓDULO CONFIGURACIÓN
    public function configuracion()
    {
        $minutosConfirmacion = Cache::get('config_minutos_confirmacion', 60);
        $radioGps = Cache::get('config_radio_gps', 300);

        return view('admin.configuracion.index', compact('minutosConfirmacion', 'radioGps'));
    }

    public function guardarConfiguracion(Request $request)
    {
        $request->validate([
            'minutos_confirmacion' => 'required|integer|min:1|max:240',
            'radio_gps'            => 'required|integer|min:10|max:5000',
        ]);

        Cache::forever('config_minutos_confirmacion', (int) $request->minutos_confirmacion);
        Cache::forever('config_radio_gps', (int) $request->radio_gps);

        return back()->with('success', 'Parámetros del sistema actualizados correctamente.');
    }
}