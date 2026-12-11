<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\AulaController;
use App\Http\Controllers\AdminMapaController;
use App\Http\Controllers\DocenteController;   
use App\Http\Controllers\DocenteDashboardController;
use App\Http\Controllers\SincronizacionController;
use App\Http\Controllers\AdminModulosController;

/*
|--------------------------------------------------------------------------
| Ruta raíz
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    if (!auth()->check()) {
        return redirect()->route('login');
    }
    if (auth()->user()->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }
    return redirect()->route('docente.dashboard');
});

/*
|--------------------------------------------------------------------------
| Rutas de invitados (login)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

/*
|--------------------------------------------------------------------------
| Rutas autenticadas
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    /*
    |--------------------------------------------------------------------------
    | Dashboards
    |--------------------------------------------------------------------------
    */
    // CAMBIO: Quitamos el abort_unless porque el middleware 'admin' ya lo protege
    Route::get('/docente/dashboard', [DocenteDashboardController::class, 'index'])->name('docente.dashboard');

    /*
    |--------------------------------------------------------------------------
    | Asistencia (Docentes)
    |--------------------------------------------------------------------------
    */
    Route::get('/escanear-asistencia', [AsistenciaController::class, 'index'])
        ->name('asistencia.index');

    Route::post('/procesar-asistencia', [AsistenciaController::class, 'registrar'])
        ->name('asistencia.registrar');

    // Abandonar asistencia
    Route::post('/abandonar-asistencia', [AsistenciaController::class, 'abandonar'])
        ->name('asistencia.abandonar');

    // Reportar justificación / inasistencia
    Route::post('/reportar-justificacion', [AsistenciaController::class, 'reportarJustificacion'])
        ->name('asistencia.justificar');

    /*
    |--------------------------------------------------------------------------
    | Rutas exclusivas de Administrador (Protegidas por middleware)
    |--------------------------------------------------------------------------
    */
    Route::middleware('admin')->group(function () {
        
        // Dashboard Admin
        Route::get('/admin/dashboard', function () {
            return view('dashboard');
        })->name('admin.dashboard');

        /*
        |------------------------------------------------------------------
        | Aulas y QR
        |------------------------------------------------------------------
        */
        Route::get('/aulas', [AulaController::class, 'index'])
            ->name('aulas.index');

        Route::get('/aulas/{id}/qr', [AulaController::class, 'generarQr'])
            ->name('aulas.qr');

        /*
        |------------------------------------------------------------------
        | Docentes (Admin)
        |------------------------------------------------------------------
        */
        Route::get('/admin/docentes', [DocenteController::class, 'index'])->name('docentes.index');
        Route::get('/admin/docentes/crear', [DocenteController::class, 'create'])->name('docentes.create');
        Route::post('/admin/docentes', [DocenteController::class, 'store'])->name('docentes.store');

        // Rutas para el perfil del docente y sus horarios
        Route::get('/admin/docentes/{id}', [DocenteController::class, 'show'])->name('docentes.show');
        Route::post('/admin/docentes/{id}/horario', [DocenteController::class, 'guardarHorario'])->name('docentes.guardarHorario');

        /*
        |------------------------------------------------------------------
        | Mapa (Localizar Campo)
        |------------------------------------------------------------------
        */
        Route::get('/admin/localizar-campo', [AdminMapaController::class, 'index'])
            ->name('admin.mapa');

        Route::post('/admin/localizar-campo', [AdminMapaController::class, 'guardar'])
            ->name('admin.mapa.guardar');

        // Sincronización con API
        Route::post('/admin/sincronizar-api', [SincronizacionController::class, 'sincronizar'])
            ->name('admin.sincronizar');

        /*
        |------------------------------------------------------------------
        | Módulos Admin (Asistencias, Reportes, Configuración)
        |------------------------------------------------------------------
        */
        // Asistencias
        Route::get('/admin/asistencias', [AdminModulosController::class, 'asistencias'])->name('admin.asistencias');
        Route::post('/admin/asistencias/{id}/confirmar', [AdminModulosController::class, 'confirmarManual'])->name('admin.asistencias.confirmar');

        // Reportes
        Route::get('/admin/reportes', [AdminModulosController::class, 'reportes'])->name('admin.reportes');
        Route::post('/admin/justificaciones/{id}/estado', [AdminModulosController::class, 'estadoJustificacion'])->name('admin.justificaciones.estado');

        // Configuración
        Route::get('/admin/configuracion', [AdminModulosController::class, 'configuracion'])->name('admin.configuracion');
        Route::post('/admin/configuracion', [AdminModulosController::class, 'guardarConfiguracion'])->name('admin.configuracion.guardar');

    });
});

Route::get('/docente/geocerca-actual', function () {
    $zona = \Illuminate\Support\Facades\DB::table('zonas')->whereNotNull('poligono')->orderByDesc('updated_at')->first();
    if ($zona && !empty($zona->poligono)) {
        return response()->json(['poligono' => json_decode($zona->poligono, true)]);
    }
    $aula = \Illuminate\Support\Facades\DB::table('aulas')->whereNotNull('poligono')->orderByDesc('updated_at')->first();
    return response()->json(['poligono' => $aula ? json_decode($aula->poligono, true) : null]);
})->middleware('auth')->name('docente.geocerca');
