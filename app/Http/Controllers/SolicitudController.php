<?php

namespace App\Http\Controllers;

use App\Models\Solicitud;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SolicitudController extends Controller
{
    public function create()
    {
        $barrios = config('territorio.barrios');
        ksort($barrios, SORT_NATURAL | SORT_FLAG_CASE);
        $puntos = array_keys(config('territorio.puntos'));

        $barrioAnterior = session()->getOldInput('barrio');
        $sectorAnterior = is_string($barrioAnterior) ? ($barrios[$barrioAnterior] ?? '') : '';

        return view('solicitudes.create', compact('barrios', 'puntos', 'sectorAnterior'));
    }

    public function store(Request $request)
    {
        $barrios = config('territorio.barrios');

        $validated = $request->validate([

            'nombres' => [
                'required',
                'string',
                'max:120'
            ],

            'apellidos' => [
                'required',
                'string',
                'max:120'
            ],

            'barrio' => [
                'required',
                'string',
                Rule::in(array_keys($barrios)),
            ],

            'comuna_corregimiento' => [
                'required',
                'string',
                'max:120'
            ],

            // Exactamente 10 dígitos numéricos
            'celular' => [
                'required',
                'string',
                'regex:/^[0-9]{10}$/'
            ],

            'direccion' => [
                'required',
                'string',
                'max:255'
            ],

            'punto_atencion' => [
                'required',
                'string',
                Rule::in(array_keys(config('territorio.puntos'))),
            ],

            'latitud' => [
                'required',
                'numeric',
                'between:-90,90'
            ],

            'longitud' => [
                'required',
                'numeric',
                'between:-180,180'
            ],

        ], [

            'barrio.in' => 'Selecciona un barrio o vereda del catálogo.',
            'punto_atencion.in' => 'Selecciona un punto de atención habilitado.',

            'celular.required' =>
                'Debes ingresar un número de celular.',

            'celular.regex' =>
                'El celular debe contener exactamente 10 números, sin espacios ni letras.',

        ]);

        // Comprobar que el barrio corresponde a la comuna
        if (
            ($barrios[$validated['barrio']] ?? null)
            !== $validated['comuna_corregimiento']
        ) {

            return back()
                ->withErrors([
                    'barrio' =>
                    'El barrio no corresponde al sector seleccionado.'
                ])
                ->withInput();
        }

        $validated['user_id'] = $request->user()->id;

        Solicitud::create($validated);

        return redirect()
            ->route('ventanilla.solicitudes.create')
            ->with(
                'success',
                'La solicitud fue registrada correctamente.'
            );
    }
}
