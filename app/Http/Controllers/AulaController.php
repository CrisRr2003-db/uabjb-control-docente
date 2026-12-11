<?php

namespace App\Http\Controllers;

use App\Models\Aula;
use Linkxtr\QrCode\Facades\QrCode; 
use Illuminate\Http\Request;

class AulaController extends Controller
{
    // Listado de aulas para el admin
    public function index()
    {
        $aulas = \App\Models\Aula::all();
        return view('admin.aulas.index', compact('aulas'));
    }

    // Generar los QR visuales (entrada y salida) para imprimir
    public function generarQr($id)
    {
        $aula = Aula::findOrFail($id);

        $urlEntrada = url('/escanear-asistencia?aula=' . $aula->id . '&tipo=entrada');
        $urlSalida = url('/escanear-asistencia?aula=' . $aula->id . '&tipo=salida');

        // Generar QRs en formato SVG (no requiere GD)
        $qrEntrada = QrCode::format('svg')->size(250)->margin(1)->generate($urlEntrada);
        $qrSalida = QrCode::format('svg')->size(250)->margin(1)->generate($urlSalida);

        return view('aulas.qr', compact('qrEntrada', 'qrSalida', 'aula'));
    }
}