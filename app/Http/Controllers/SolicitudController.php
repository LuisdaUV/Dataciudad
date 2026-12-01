<?php

namespace App\Http\Controllers;

use App\Models\Solicitud;
use Illuminate\Http\Request;

class SolicitudController extends Controller
{
    public function create()
    {
        return view('solicitudes.create');
    }

    public function store(Request $request)
    {
        $barrios = [
            'Terrón Colorado' => 'Comuna 1',
            'Vista Hermosa' => 'Comuna 1',
            'Aguacatal' => 'Comuna 1',

            'San Luis' => 'Comuna 6',
            'Los Guaduales' => 'Comuna 6',
            'Petecuy I' => 'Comuna 6',

            'Alfonso López' => 'Comuna 7',
            'Siete de Agosto' => 'Comuna 7',

            'El Pondaje' => 'Comuna 13',
            'Marroquín I' => 'Comuna 13',
            'Los Comuneros II' => 'Comuna 13',

            'Alirio Mora Beltrán' => 'Comuna 14',
            'Manuela Beltrán' => 'Comuna 14',
            'Marroquín II' => 'Comuna 14',

            'El Ingenio' => 'Comuna 17',
            'Ciudadela Comfandi' => 'Comuna 17',
            'Valle del Lili' => 'Comuna 17',

            'Siloé' => 'Comuna 20',
            'Lleras Camargo' => 'Comuna 20',
            'Belisario Caicedo' => 'Comuna 20',

            'Desepaz' => 'Comuna 21',
            'Potrero Grande' => 'Comuna 21',
            'Ciudad Talanga' => 'Comuna 21',

            'Pance' => 'Pance (corregimiento)',
            'La Buitrera' => 'La Buitrera (corregimiento)',
            'Felidia' => 'Felidia (corregimiento)',
            'El Hormiguero' => 'El Hormiguero (corregimiento)',
            'Navarro' => 'Navarro (corregimiento)',
        ];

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
                'in:' . implode(',', array_keys($barrios))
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
                'max:80'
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
