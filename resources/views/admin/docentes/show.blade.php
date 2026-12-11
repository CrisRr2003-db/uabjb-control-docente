
@extends('layouts.app')

@section('breadcrumb', 'UABJB / Docentes / Perfil')
@section('page_title', 'Perfil del Docente')

@section('content')
<section class="content-area">
    
    <!-- Tarjeta de Información del Docente -->
    <div class="panel" style="margin-bottom: 20px;">
        <div class="panel-header">
            <div>
                <h3>{{ $docente->name }}</h3>
                <p>{{ $docente->email }}</p>
            </div>
            <a href="{{ route('docentes.index') }}" class="outline-button" style="text-decoration:none;">← Volver a la lista</a>
        </div>
    </div>

    <!-- Tabla de Horarios Asignados -->
    <div class="panel">
        <div class="panel-header">
            <h3>Horarios Asignados</h3>
            <p>Clases registradas para este docente</p>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>CURSO</th>
                        <th>MATERIA</th>
                        <th>AULA</th>
                        <th>DÍA</th>
                        <th>HORARIO</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($asignaciones as $asignacion)
                    <tr>
                        <td>{{ $asignacion->curso }}</td>
                        <td>{{ $asignacion->materia->nombre ?? 'N/A' }}</td>
                        <td>{{ $asignacion->aula->nombre ?? 'N/A' }}</td>
                        <td>{{ $asignacion->dia }}</td>
                        <td>{{ \Carbon\Carbon::parse($asignacion->hora_inicio)->format('H:i') }} - {{ \Carbon\Carbon::parse($asignacion->hora_fin)->format('H:i') }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="empty-state">
                            <strong>Este docente no tiene horarios asignados todavía.</strong>
                            <span>Los horarios aparecerán aquí cuando se sincronicen desde la API institucional.</span>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
