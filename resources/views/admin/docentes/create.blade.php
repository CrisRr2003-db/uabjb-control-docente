@extends('layouts.app')

@section('breadcrumb', 'UABJB / Docentes / Nuevo')
@section('page_title', 'Registrar Nuevo Docente')

@section('content')
<section class="content-area">
    <div class="panel">
        <div class="panel-header">
            <h3>Datos de Acceso</h3>
            <a href="{{ route('docentes.index') }}" class="outline-button">← Volver</a>
        </div>

        @if ($errors->any())
            <div style="background:#fde8e8; color:#c0392b; padding:12px; border-radius:8px; margin-bottom:15px;">
                <strong>Corrige los siguientes errores:</strong>
                <ul style="margin-top:8px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('docentes.store') }}" method="POST">
            @csrf
            
            <div style="display: flex; flex-direction: column; gap: 15px; max-width: 500px;">
                <div>
                    <label>Nombre Completo:</label>
                    <input type="text" name="name" value="{{ old('name') }}" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                    @error('name') <p style="color: red; font-size: 12px; margin-top: 5px;">{{ $message }}</p> @enderror
                </div>
                
                <div>
                    <label>Correo Electrónico:</label>
                    <input type="email" name="email" value="{{ old('email') }}" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                    @error('email') <p style="color: red; font-size: 12px; margin-top: 5px;">{{ $message }}</p> @enderror
                </div>
                
                <div>
                    <label>Contraseña:</label>
                    <input type="password" name="password" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                    @error('password') <p style="color: red; font-size: 12px; margin-top: 5px;">{{ $message }}</p> @enderror
                </div>
                
                <button type="submit" class="btn-save" style="margin-top: 15px; padding: 12px 24px; background: #239b70; color: white; border: none; border-radius: 6px; cursor: pointer;">
                    Guardar Docente
                </button>
            </div>
        </form>
    </div>
</section>
@endsection