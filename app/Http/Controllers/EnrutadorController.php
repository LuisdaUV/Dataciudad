<?php

namespace App\Http\Controllers;

use App\Models\Solicitud;
use Illuminate\Http\Request;

class EnrutadorController extends Controller
{
    public function bitacora(Request $request)
    {
        $puntos = config('territorio.puntos', []);
        $puntoSeleccionado = $request->query('punto_atencion', '');

        if ($puntoSeleccionado !== '' && !array_key_exists($puntoSeleccionado, $puntos)) {
            $puntoSeleccionado = '';
        }

        $hoyColombia = now('America/Bogota')->toDateString();

        $todasDelDia = Solicitud::with('usuario')
            ->whereDate('created_at', $hoyColombia)
            ->latest()
            ->get();

        $conteoPorPunto = [];
        foreach ($puntos as $clave => $info) {
            $conteoPorPunto[$clave] = $todasDelDia->where('punto_atencion', $clave)->count();
        }

        $solicitudes = $puntoSeleccionado !== ''
            ? $todasDelDia->where('punto_atencion', $puntoSeleccionado)->values()
            : $todasDelDia;

        return view('enrutador.bitacora', compact(
            'solicitudes',
            'puntos',
            'puntoSeleccionado',
            'conteoPorPunto',
            'hoyColombia'
        ));
    }
}