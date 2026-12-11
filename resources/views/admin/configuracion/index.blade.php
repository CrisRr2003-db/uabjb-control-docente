@extends('layouts.app')

@section('content')
<div style="padding: 20px; max-width: 800px;">
    <small style="color: #64748b; text-transform: uppercase;">UABJB / Sistema</small>
    <h2 style="margin: 4px 0 18px 0; color: #1e293b;">Configuración del Sistema</h2>

    @if(session('success'))
        <div style="padding: 12px; background: #dcfce7; color: #166534; border-radius: 8px; margin-bottom: 15px;">
            {{ session('success') }}
        </div>
    @endif

    <!-- Conexión API -->
    <div style="background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
        <h3 style="margin-top: 0;">🔗 Integración con API Académica Institucional</h3>
        <p style="color: #475569; font-size: 14px;">Endpoint activo de sincronización automática de docentes, materias, aulas y horarios:</p>
        <input type="text" readonly value="https://api.npoint.io/e5cc94e88c1ec7f3ebec" style="width: 100%; padding: 10px; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; margin-bottom: 12px; color: #334155;">

        <form action="{{ route('admin.sincronizar') }}" method="POST">
            @csrf
            <button type="submit" style="background: #198754; color: white; border: none; padding: 10px 18px; border-radius: 6px; cursor: pointer; font-weight: bold;">
                🔄 Ejecutar Sincronización Ahora
            </button>
        </form>
    </div>

    <!-- Parámetros de Geolocalización y Tiempo -->
    <div style="background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
        <h3 style="margin-top: 0;">⚙️ Parámetros de Control de Asistencia</h3>
        <form action="{{ route('admin.configuracion.guardar') }}" method="POST">
            @csrf
            <div style="margin-bottom: 15px;">
                <label style="display: block; font-weight: bold; margin-bottom: 5px;">Tiempo de permanencia para confirmar asistencia (minutos):</label>
                <input type="number" name="minutos_confirmacion" value="{{ $minutosConfirmacion }}" min="1" max="240" required style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
                <small style="color: #64748b;">Valor estándar: 60 minutos (1 hora).</small>
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-weight: bold; margin-bottom: 5px;">Radio GPS de respaldo (metros):</label>
                <input type="number" name="radio_gps" value="{{ $radioGps }}" min="10" max="5000" required style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
            </div>

            <button type="submit" style="background: #2563eb; color: white; border: none; padding: 10px 18px; border-radius: 6px; cursor: pointer; font-weight: bold;">
                💾 Guardar Configuración
            </button>
        </form>
    </div>
</div>
@endsection