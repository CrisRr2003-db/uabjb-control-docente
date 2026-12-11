<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Zona;

class ZonaController extends Controller
{
    // Lista de todas las zonas (carreras)
    public function index()
    {
        $zonas = Zona::all();
        return view('admin.geocercas', compact('zonas'));
    }

    // Ver el mapa de una zona específica
    public function mapa($id)
    {
        $zona = Zona::findOrFail($id);
        return view('admin.mapa_zona', compact('zona'));
    }

    // Guardar el polígono dibujado en el mapa
    public function guardarMapa(Request $request, $id)
    {
        $request->validate(['poligono' => 'required']);
        $zona = Zona::findOrFail($id);
        $zona->poligono = $request->poligono;
        $zona->save();

        return response()->json(['success' => 'Geocerca de la carrera guardada con éxito.']);
    }
}