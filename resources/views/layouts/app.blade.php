<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>UABJB | Control Docente</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">

    @stack('styles')
</head>
<body>

<div class="app-container">

    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <div class="brand-logo">
                <img src="{{ asset('images/uabjb.png') }}" alt="Logotipo UABJB" onerror="this.style.display='none'">
            </div>
            <div class="brand-text">
                <h2>UABJB</h2>
                <span>CONTROL DOCENTE</span>
            </div>
        </div>

        <div class="sidebar-label">MENÚ PRINCIPAL</div>

        <nav class="navigation">
            <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <span class="nav-icon">▦</span>
                <span>Panel principal</span>
            </a>

            <a href="{{ route('docentes.index') }}" class="nav-item {{ request()->routeIs('docentes.*') ? 'active' : '' }}">
                <span class="nav-icon">♙</span>
                <span>Docentes</span>
            </a>

            {{-- AULAS eliminado
            <a href="{{ route('aulas.index') }}" class="nav-item {{ request()->routeIs('aulas.index') ? 'active' : '' }}">
                <span class="nav-icon">▤</span>
                <span>Aulas</span>
            </a>
            --}}

            <!-- Materias y Horarios eliminados: información proveniente de la API -->

            {{-- Códigos QR eliminado
            <button class="nav-item" data-page="qr">
                <span class="nav-icon">▦</span>
                <span>Códigos QR</span>
            </button>
            --}}

            <a href="{{ route('admin.asistencias') }}" class="nav-item {{ request()->routeIs('admin.asistencias') ? 'active' : '' }}">
                <span class="nav-icon">✓</span>
                <span>Asistencias</span>
            </a>

            <a href="{{ route('admin.mapa') }}" class="nav-item" style="text-decoration: none;">
                <span class="nav-icon">⌖</span>
                <span>Localizar Campo</span>
            </a>

            <a href="{{ route('admin.reportes') }}" class="nav-item {{ request()->routeIs('admin.reportes') ? 'active' : '' }}">
                <span class="nav-icon">▥</span>
                <span>Reportes</span>
            </a>
        </nav>

        <div class="sidebar-label configuration-label">SISTEMA</div>

        <nav class="navigation">
            <a href="{{ route('admin.configuracion') }}" class="nav-item {{ request()->routeIs('admin.configuracion') ? 'active' : '' }}">
                <span class="nav-icon">⚙</span>
                <span>Configuración</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="footer-status"></div>
            <div>
                <strong>Sistema institucional</strong>
                <span>UABJB · Trinidad, Beni</span>
            </div>
        </div>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle">☰</button>
                <div>
                    <span class="breadcrumb">@yield('breadcrumb', 'UABJB / Administración')</span>
                    <h1 id="pageTitle">@yield('page_title', 'Panel principal')</h1>
                </div>
            </div>

            <div class="topbar-right">
                <div class="date-display">
                    <span>FECHA ACTUAL</span>
                    <strong id="currentDate">Cargando...</strong>
                </div>

                <div class="admin-profile">
                    <div class="profile-avatar">AD</div>
                    <div class="profile-info">
                        <strong>Administrador</strong>
                        <span>Panel administrativo</span>
                    </div>
                </div>

                <!-- BOTÓN DE CERRAR SESIÓN -->
                <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" class="btn-logout">
                        Cerrar Sesión
                    </button>
                </form>
            </div>
        </header>

        @yield('content')

        <footer class="main-footer">
            <span>© 2026 UABJB CONTROL DOCENTE</span>
            <span>Universidad Autónoma del Beni José Ballivián</span>
        </footer>

    </main>
</div>

<div class="mobile-overlay" id="mobileOverlay"></div>

<script src="{{ asset('js/dashboard.js') }}" defer></script>
@stack('scripts')
</body>
</html>