<?php

namespace App\Http\Controllers;

use App\Models\Aula;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminMapaController extends Controller
{
    public function index()
    {
        $zonaDb = DB::table('zonas')->whereNotNull('poligono')->orderByDesc('updated_at')->first();
        $aula = Aula::first();

        if ($zonaDb && $aula) {
            $aula->poligono = json_decode($zonaDb->poligono, true);
        }

        $zona = (object) [
            'nombre' => $zonaDb->nombre ?? 'Campus UABJB',
        ];

        return view('admin.localizar-campo', compact('aula', 'zona'));
    }

    public function guardar(Request $request)
    {
        $data = $request->validate([
            'poligono'      => ['required', 'array', 'min:3'],
            'poligono.*'    => ['array', 'size:2'],
            'poligono.*.0'  => ['numeric', 'between:-90,90'],
            'poligono.*.1'  => ['numeric', 'between:-180,180'],
        ]);

        $poligonoJson = json_encode($data['poligono']);
        $zonaExistente = DB::table('zonas')->first();

        if ($zonaExistente) {
            DB::table('zonas')->where('id', $zonaExistente->id)->update([
                'poligono'   => $poligonoJson,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('zonas')->insert([
                'nombre'     => 'Campus UABJB - Ingeniería de Sistemas',
                'poligono'   => $poligonoJson,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $aula = Aula::first();
        if ($aula) {
            $aula->update(['poligono' => $data['poligono']]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Ubicación de la carrera guardada y sincronizada automáticamente.',
            'aula'    => $aula,
        ]);
    }
}