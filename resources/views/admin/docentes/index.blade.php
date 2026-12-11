
@extends('layouts.app')

@section('breadcrumb', 'UABJB / Docentes')
@section('page_title', 'Gestión de Docentes')

@section('content')

<div style="margin: 15px 0;">
    <form action="{{ route('admin.sincronizar') }}" method="POST">
        @csrf
        <button type="submit" style="background-color: #198754; color: white; padding: 10px 18px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold;">
            🔄 Sincronizar Datos desde API Institucional
        </button>
    </form>

    @if(session('success'))
        <div style="margin-top: 10px; padding: 10px; background: #d1e7dd; color: #0f5132; border-radius: 5px;">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div style="margin-top: 10px; padding: 10px; background: #f8d7da; color: #842029; border-radius: 5px;">
            {{ session('error') }}
        </div>
    @endif
</div>

<section class="content-area">
    <div class="panel">
        <div class="panel-header">
            <div>
                <h3>Lista de Docentes</h3>
                <p>Personal académico registrado</p>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>NOMBRE</th>
                        <th>CORREO</th>
                        <th>ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($docentes as $docente)
                    <tr>
                        <td>{{ $docente->name }}</td>
                        <td>{{ $docente->email }}</td>
                        <td>
                            <a href="{{ route('docentes.show', $docente->id) }}" class="outline-button" style="text-decoration:none;">Ver Horarios</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="empty-state">
                            <strong>No hay docentes registrados</strong>
                            <span>Los docentes aparecerán aquí después de sincronizar los datos.</span>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
