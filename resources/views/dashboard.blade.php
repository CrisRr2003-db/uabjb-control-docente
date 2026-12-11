@extends('layouts.app')

@section('content')
@php
    use App\Models\User;
    use App\Models\Asignacion;
    use App\Models\Asistencia;
    use App\Models\Justificacion;
    use Carbon\Carbon;

    $hoy = Carbon::today();
    $dias = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];
    $diaSemana = $dias[$hoy->dayOfWeekIso];

    $totalDocentes = User::where('role', 'docente')->count();
    $clasesHoy = Asignacion::where('dia', $diaSemana)->count();
    $asistenciasHoy = Asistencia::whereDate('entrada_at', $hoy->toDateString())->count();
    $justificacionesPendientes = Justificacion::where('estado', 'Pendiente')->count();
@endphp

<div style="padding: 10px 0;">
    <div style="margin-bottom: 24px;">
        <span style="font-size: 12px; font-weight: 700; color: #64748b; letter-spacing: 0.05em; text-transform: uppercase;">
            UABJB / PANEL PRINCIPAL
        </span>
        <h1 style="font-size: 26px; font-weight: 800; color: #0f172a; margin: 4px 0 0 0;">
            Resumen General de Control Docente
        </h1>
    </div>

    {{-- Tarjetas de métricas en tiempo real --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; margin-bottom: 28px;">
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <div style="font-size: 13px; font-weight: 600; color: #64748b; margin-bottom: 8px;">Docentes Sincronizados</div>
            <div style="font-size: 32px; font-weight: 800; color: #1e3a8a;">{{ $totalDocentes }}</div>
            <div style="font-size: 12px; color: #94a3b8; margin-top: 4px;">Activos en la carrera</div>
        </div>

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <div style="font-size: 13px; font-weight: 600; color: #64748b; margin-bottom: 8px;">Clases Programadas ({{ $diaSemana }})</div>
            <div style="font-size: 32px; font-weight: 800; color: #0f172a;">{{ $clasesHoy }}</div>
            <div style="font-size: 12px; color: #94a3b8; margin-top: 4px;">Bloques horarios para hoy</div>
        </div>

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <div style="font-size: 13px; font-weight: 600; color: #64748b; margin-bottom: 8px;">Asistencias Registradas Hoy</div>
            <div style="font-size: 32px; font-weight: 800; color: #16a34a;">{{ $asistenciasHoy }}</div>
            <div style="font-size: 12px; color: #94a3b8; margin-top: 4px;">Entradas y confirmaciones del día</div>
        </div>

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <div style="font-size: 13px; font-weight: 600; color: #64748b; margin-bottom: 8px;">Justificaciones Pendientes</div>
            <div style="font-size: 32px; font-weight: 800; color: #d97706;">{{ $justificacionesPendientes }}</div>
            <div style="font-size: 12px; color: #94a3b8; margin-top: 4px;">Reportes por evaluar</div>
        </div>
    </div>

    {{-- Accesos rápidos --}}
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 22px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
        <h2 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0 0 14px 0;">
            Accesos Directos del Sistema
        </h2>
        <div style="display: flex; flex-wrap: wrap; gap: 12px;">
            <a href="{{ url('/admin/asistencias') }}" style="background: #1e3a8a; color: #ffffff; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-size: 14px; font-weight: 600;">
                Ver Control de Asistencias
            </a>
            <a href="{{ url('/admin/reportes') }}" style="background: #2563eb; color: #ffffff; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-size: 14px; font-weight: 600;">
                Revisar Reportes y Justificaciones
            </a>
            <a href="{{ url('/admin/configuracion') }}" style="background: #f1f5f9; color: #0f172a; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-size: 14px; font-weight: 600; border: 1px solid #cbd5e1;">
                Sincronización API y Parámetros
            </a>
        </div>
    </div>
</div>
@endsection