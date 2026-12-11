@extends('layouts.app')

@section('content')
<div style="padding: 20px;">
    <small style="color: #64748b; text-transform: uppercase;">UABJB / Asistencias</small>
    <h2 style="margin: 4px 0 18px 0; color: #1e293b;">Control de Asistencias Docentes</h2>

    @if(session('success'))
        <div style="padding: 12px; background: #dcfce7; color: #166534; border-radius: 8px; margin-bottom: 15px;">
            {{ session('success') }}
        </div>
    @endif

    <!-- Filtro por fecha -->
    <div style="background: white; padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
        <form method="GET" action="{{ route('admin.asistencias') }}" style="display: flex; gap: 10px; align-items: center;">
            <label><strong>Fecha:</strong></label>
            <input type="date" name="fecha" value="{{ $fecha }}" style="padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px;">
            <button type="submit" style="background: #2563eb; color: white; border: none; padding: 9px 16px; border-radius: 6px; cursor: pointer;">Filtrar</button>
            <a href="{{ route('admin.asistencias', ['todas' => 1]) }}" style="background: #e2e8f0; color: #1e293b; text-decoration: none; padding: 9px 14px; border-radius: 6px;">Ver historial completo</a>
        </form>
    </div>

    <div style="background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; font-size: 12px; color: #64748b; text-transform: uppercase;">
                    <th style="padding: 12px;">Docente</th>
                    <th style="padding: 12px;">Aula</th>
                    <th style="padding: 12px;">Fecha</th>
                    <th style="padding: 12px;">Hora Entrada</th>
                    <th style="padding: 12px;">Hora Confirmación</th>
                    <th style="padding: 12px;">Estado</th>
                    <th style="padding: 12px;">Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse($asistencias as $item)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 12px; font-weight: 600;">{{ $item->user?->name ?? 'Docente' }}</td>
                        <td style="padding: 12px;">{{ $item->aula?->nombre ?? 'Aula' }}</td>
                        <td style="padding: 12px;">{{ $item->entrada_at->format('d/m/Y') }}</td>
                        <td style="padding: 12px;">{{ $item->entrada_at->format('H:i') }}</td>
                        <td style="padding: 12px;">{{ $item->salida_at ? $item->salida_at->format('H:i') : '---' }}</td>
                        <td style="padding: 12px;">
                            @if($item->ip_address === 'JUSTIFICACION')
                                <span style="background: #dbeafe; color: #1e40af; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: bold;">
                                    Asistida (Justificada)
                                </span>
                            @elseif($item->salida_at)
                                <span style="background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: bold;">
                                    Asistida (Confirmada)
                                </span>
                            @else
                                <span style="background: #fef3c7; color: #92400e; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: bold;">
                                    En espera (Sin confirmar)
                                </span>
                            @endif
                        </td>
                        <td style="padding: 12px;">
                            @if(!$item->salida_at)
                                <form action="{{ route('admin.asistencias.confirmar', $item->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" style="background: #16a34a; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px;">
                                        Validar Manual
                                    </button>
                                </form>
                            @else
                                <span style="color: #94a3b8; font-size: 12px;">Completado</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding: 20px; text-align: center; color: #64748b;">No hay registros de asistencia en esta fecha.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection