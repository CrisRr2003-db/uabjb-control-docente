@extends('layouts.app')

@section('content')
<div style="padding: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
        <div>
            <small style="color: #64748b; text-transform: uppercase;">UABJB / Reportes</small>
            <h2 style="margin: 4px 0 0 0; color: #1e293b;">Reportes de Incumplimiento y Justificaciones</h2>
        </div>
        <button onclick="window.print()" style="background: #0f172a; color: white; border: none; padding: 10px 18px; border-radius: 8px; cursor: pointer; font-weight: bold;">
            🖨️ Imprimir Reporte
        </button>
    </div>

    @if(session('success'))
        <div style="padding: 12px; background: #dcfce7; color: #166534; border-radius: 8px; margin-bottom: 15px;">
            {{ session('success') }}
        </div>
    @endif

    <!-- Selector de fecha -->
    <div style="background: white; padding: 15px 20px; border-radius: 10px; margin-bottom: 20px;">
        <form method="GET" action="{{ route('admin.reportes') }}" style="display: flex; gap: 10px; align-items: center;">
            <label><strong>Consultar fecha ({{ $diaSemana }}):</strong></label>
            <input type="date" name="fecha" value="{{ $fecha }}" style="padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px;">
            <button type="submit" style="background: #2563eb; color: white; border: none; padding: 9px 16px; border-radius: 6px; cursor: pointer;">Generar Reporte</button>
        </form>
    </div>

    <!-- TABLA 1: DOCENTES QUE NO ASISTIERON O NO CONFIRMARON -->
    <div style="background: white; border-radius: 10px; padding: 20px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
        <h3 style="margin-top: 0; color: #991b1b;">⚠️ Docentes sin Asistencia Confirmada ({{ $diaSemana }} {{ \Carbon\Carbon::parse($fecha)->format('d/m/Y') }})</h3>
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: #fef2f2; border-bottom: 2px solid #fecaca; font-size: 12px; color: #991b1b; text-transform: uppercase;">
                    <th style="padding: 12px;">Docente</th>
                    <th style="padding: 12px;">Materia / Curso</th>
                    <th style="padding: 12px;">Horario</th>
                    <th style="padding: 12px;">Estado de Asistencia</th>
                    <th style="padding: 12px;">¿Reportó Justificación?</th>
                </tr>
            </thead>
            <tbody>
                @forelse($noConfirmados as $nc)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 12px; font-weight: bold;">{{ $nc['docente'] }}</td>
                        <td style="padding: 12px;">{{ $nc['materia'] }} ({{ $nc['curso'] }})</td>
                        <td style="padding: 12px;">{{ $nc['horario'] }}</td>
                        <td style="padding: 12px;">
                            @if($nc['tipo_alerta'] === 'programada')
                                <span style="background: #fef3c7; color: #92400e; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: bold;">
                                    {{ $nc['estado'] }}
                                </span>
                            @else
                                <span style="background: #fee2e2; color: #991b1b; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: bold;">
                                    {{ $nc['estado'] }}
                                </span>
                            @endif
                        </td>
                        <td style="padding: 12px;">
                            @if($nc['justificacion'])
                                <span style="background: #dbeafe; color: #1e40af; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: bold;">
                                    Sí: {{ $nc['justificacion']->motivo }}
                                </span>
                            @else
                                <span style="color: #94a3b8; font-size: 13px;">Sin reporte</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        @if($totalProgramadas === 0)
                            <td colspan="5" style="padding: 20px; text-align: center; color: #64748b;">
                                ℹ️ No hay clases programadas para este día ({{ $diaSemana }}).
                            </td>
                        @else
                            <td colspan="5" style="padding: 20px; text-align: center; color: #166534;">
                                ✅ Todos los docentes con clase este día confirmaron su asistencia.
                            </td>
                        @endif
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- TABLA 2: JUSTIFICACIONES E INCIDENTES REPORTADOS POR DOCENTES -->
    <div style="background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
        <h3 style="margin-top: 0; color: #1e293b;">📋 Justificaciones e Incidentes Reportados</h3>
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; font-size: 12px; color: #64748b; text-transform: uppercase;">
                    <th style="padding: 12px;">Fecha</th>
                    <th style="padding: 12px;">Docente</th>
                    <th style="padding: 12px;">Motivo</th>
                    <th style="padding: 12px;">Descripción</th>
                    <th style="padding: 12px;">Estado</th>
                    <th style="padding: 12px;">Evaluar</th>
                </tr>
            </thead>
            <tbody>
                @forelse($justificaciones as $just)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 12px;">{{ $just->fecha->format('d/m/Y') }}</td>
                        <td style="padding: 12px; font-weight: bold;">{{ $just->docente?->name ?? 'Docente' }}</td>
                        <td style="padding: 12px;">{{ $just->motivo }}</td>
                        <td style="padding: 12px; max-width: 280px;">{{ $just->descripcion }}</td>
                        <td style="padding: 12px;">
                            @if($just->estado === 'Aprobada')
                                <span style="background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: bold;">Aprobada</span>
                            @elseif($just->estado === 'Rechazada')
                                <span style="background: #fee2e2; color: #991b1b; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: bold;">Rechazada</span>
                            @else
                                <span style="background: #fef3c7; color: #92400e; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: bold;">Pendiente</span>
                            @endif
                        </td>
                        <td style="padding: 12px;">
                            @if($just->estado === 'Pendiente')
                                <div style="display: flex; gap: 6px;">
                                    <form action="{{ route('admin.justificaciones.estado', $just->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="estado" value="Aprobada">
                                        <button type="submit" style="background: #16a34a; color: white; border: none; padding: 5px 10px; border-radius: 5px; cursor: pointer; font-size: 12px;">Aprobar</button>
                                    </form>
                                    <form action="{{ route('admin.justificaciones.estado', $just->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="estado" value="Rechazada">
                                        <button type="submit" style="background: #dc2626; color: white; border: none; padding: 5px 10px; border-radius: 5px; cursor: pointer; font-size: 12px;">Rechazar</button>
                                    </form>
                                </div>
                            @else
                                <span style="color: #64748b; font-size: 12px; font-weight: 600;">
                                    {{ $just->estado === 'Aprobada' ? '✓ Clase marcada como asistida' : '✕ Evaluada' }}
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding: 20px; text-align: center; color: #64748b;">No hay justificaciones reportadas por los docentes.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection