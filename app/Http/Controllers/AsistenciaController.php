<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Aula;
use App\Models\Zona;
use App\Models\Asignacion;
use App\Models\Asistencia;
use App\Models\Justificacion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class AsistenciaController extends Controller
{
    public function index(Request $request)
    {
        $aula_id = $request->query('aula');
        $tipo = $request->query('tipo', 'entrada');

        return view('asistencia.escanear', compact('aula_id', 'tipo'));
    }

    public function registrar(Request $request)
    {
        $request->validate([
            'aula_id'  => 'required|exists:aulas,id',
            'latitud'  => 'required|numeric',
            'longitud' => 'required|numeric',
            'tipo'     => 'required|in:entrada,salida',
        ]);

        $aula = Aula::findOrFail($request->aula_id);
        $docente = Auth::user();
        $tipo = $request->tipo;
        $ahora = Carbon::now();

        // 1. Validar que esté dentro de la ubicación de la carrera
        if (!$this->estaEnUbicacionCarrera($request->latitud, $request->longitud, $aula)) {
            return response()->json([
                'error' => 'Estás fuera de la ubicación de la carrera. No puedes marcar ni confirmar asistencia.'
            ], 403);
        }

        // 2. Marcar entrada (solo dentro del horario asignado)
        if ($tipo === 'entrada') {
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
            $horaActual = $ahora->format('H:i:s');

            $tieneClaseAhora = Asignacion::where('user_id', $docente->id)
                ->where('dia', $diaHoy)
                ->where('hora_inicio', '<=', $horaActual)
                ->where('hora_fin', '>=', $horaActual)
                ->exists();

            if (!$tieneClaseAhora) {
                return response()->json([
                    'error' => 'Aún no es la hora de tu clase. El registro se habilita únicamente dentro de tu horario asignado.'
                ], 403);
            }

            $asistenciaAbierta = Asistencia::where('user_id', $docente->id)
                ->whereDate('entrada_at', Carbon::today())
                ->whereNull('salida_at')
                ->first();

            if ($asistenciaAbierta) {
                return response()->json([
                    'error' => 'Ya tienes una asistencia en curso hoy.'
                ], 400);
            }

            $asistencia = Asistencia::create([
                'user_id'    => $docente->id,
                'aula_id'    => $aula->id,
                'entrada_at' => $ahora,
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success'       => 'Asistencia marcada a las ' . $ahora->format('H:i') . '. Permanece en la carrera durante 60 minutos para confirmarla.',
                'asistencia_id' => $asistencia->id,
                'entrada_at'    => $ahora->toIso8601String(),
            ]);
        }

        // 3. Confirmar asistencia después de 60 minutos
        if ($tipo === 'salida') {
            $asistencia = Asistencia::where('user_id', $docente->id)
                ->whereDate('entrada_at', Carbon::today())
                ->whereNull('salida_at')
                ->latest('entrada_at')
                ->first();

            if (!$asistencia) {
                return response()->json([
                    'error' => 'No tienes una marcación pendiente de confirmar.'
                ], 400);
            }

            if (Cache::get('asistencia_invalidada_' . $asistencia->id)) {
                return response()->json([
                    'error' => 'Asistencia anulada: saliste de la ubicación de la carrera durante el tiempo de espera.'
                ], 403);
            }

            $minutosRequeridos = 60;
            $minutosTranscurridos = $asistencia->entrada_at->diffInMinutes($ahora);

            if ($minutosTranscurridos < $minutosRequeridos) {
                $faltan = ceil($minutosRequeridos - $minutosTranscurridos);

                return response()->json([
                    'error' => "Aún no se cumplen los 60 minutos. Faltan {$faltan} minutos para confirmar tu asistencia."
                ], 403);
            }

            $asistencia->salida_at = $ahora;
            $asistencia->save();

            return response()->json([
                'success' => '¡Asistencia confirmada con éxito a las ' . $ahora->format('H:i') . '!'
            ]);
        }
    }

    public function abandonar(Request $request)
    {
        $docente = Auth::user();

        $asistencia = Asistencia::where('user_id', $docente->id)
            ->whereDate('entrada_at', Carbon::today())
            ->whereNull('salida_at')
            ->latest('entrada_at')
            ->first();

        if ($asistencia) {
            Cache::put(
                'asistencia_invalidada_' . $asistencia->id,
                true,
                now()->addHours(12)
            );

            $asistencia->delete();
        }

        return response()->json([
            'invalidada' => true,
            'mensaje' => 'Saliste de la ubicación de la carrera. Tu asistencia pendiente ha sido anulada.'
        ]);
    }

    public function reportarJustificacion(Request $request)
    {
        $request->validate([
            'motivo'      => 'required|string|max:120',
            'descripcion' => 'required|string|max:500',
        ]);

        Justificacion::create([
            'user_id'     => Auth::id(),
            'fecha'       => Carbon::today()->toDateString(),
            'motivo'      => $request->motivo,
            'descripcion' => $request->descripcion,
            'estado'      => 'Pendiente',
        ]);

        return back()->with('success', 'Tu reporte de inasistencia fue enviado a Administración.');
    }

    private function estaEnUbicacionCarrera($lat, $lon, Aula $aula): bool
    {
        $zona = Zona::whereNotNull('poligono')->first();

        if ($zona && !empty($zona->poligono)) {
            return $this->puntoEnPoligono($lat, $lon, $zona->poligono);
        }

        $aulaConPoligono = Aula::whereNotNull('poligono')->first();

        if ($aulaConPoligono && !empty($aulaConPoligono->poligono)) {
            return $this->puntoEnPoligono($lat, $lon, $aulaConPoligono->poligono);
        }

        $distancia = $this->calcularDistancia(
            $lat,
            $lon,
            $aula->latitud,
            $aula->longitud
        );

        $radioPermitido = $aula->radio_metros ?? 300;

        return $distancia <= $radioPermitido;
    }

    private function puntoEnPoligono($lat, $lng, $poligono): bool
    {
        $inside = false;
        $n = count($poligono);

        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = $poligono[$i][0];
            $yi = $poligono[$i][1];
            $xj = $poligono[$j][0];
            $yj = $poligono[$j][1];

            $intersect = (($yi > $lng) != ($yj > $lng))
                && ($lat < ($xj - $xi) * ($lng - $yi) / ($yj - $yi) + $xi);

            if ($intersect) {
                $inside = !$inside;
            }
        }

        return $inside;
    }

    private function calcularDistancia($lat1, $lon1, $lat2, $lon2): float
    {
        $radioTierra = 6371000;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $radioTierra * $c;
    }
}