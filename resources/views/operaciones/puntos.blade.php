
@extends('layouts.app')

@section('title', 'Puntos de atención | DataCiudad')

@section('content')

@php
    // Coordenadas de referencia para visualizar los puntos.
    // Deben verificarse en Google Maps antes de considerarlas oficiales.
    $puntosMapa = [
        [
            'nombre' => 'Punto de atención - Comuna 1',
            'lat' => 3.487000,
            'lng' => -76.543000,
        ],
        [
            'nombre' => 'Punto de atención - Comuna 6',
            'lat' => 3.480000,
            'lng' => -76.493000,
        ],
        [
            'nombre' => 'Punto de atención - Comuna 7',
            'lat' => 3.461000,
            'lng' => -76.484000,
        ],
        [
            'nombre' => 'Punto de atención - Comuna 13',
            'lat' => 3.414000,
            'lng' => -76.485000,
        ],
        [
            'nombre' => 'Punto de atención - Comuna 14',
            'lat' => 3.416000,
            'lng' => -76.470000,
        ],
        [
            'nombre' => 'Sede principal - Comuna 17',
            'lat' => 3.373000,
            'lng' => -76.540000,
        ],
        [
            'nombre' => 'Punto de atención - Comuna 20',
            'lat' => 3.421000,
            'lng' => -76.567000,
        ],
        [
            'nombre' => 'Punto de atención - Comuna 21',
            'lat' => 3.420000,
            'lng' => -76.458000,
        ],
    ];
@endphp

<div class="card">

    <h1 style="margin-top:0;">Puntos de atención</h1>

    <p style="color:#64748b;">
        Ubicación de los puntos de atención de DataCiudad
        en las comunas establecidas para el proyecto.
    </p>

    <div id="mapa-puntos"
         style="width:100%; height:520px; border-radius:12px; margin:22px 0; z-index:1;">
    </div>

    <h2>Listado de puntos de atención</h2>

    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:#eaf1f5; text-align:left;">
                    <th style="padding:13px;">N.º</th>
                    <th style="padding:13px;">Punto de atención</th>
                    <th style="padding:13px;">Latitud</th>
                    <th style="padding:13px;">Longitud</th>
                </tr>
            </thead>

            <tbody>
                @foreach($puntosMapa as $punto)
                    <tr style="border-bottom:1px solid #e2e8f0;">
                        <td style="padding:13px;">
                            {{ $loop->iteration }}
                        </td>

                        <td style="padding:13px;">
                            {{ $punto['nombre'] }}
                        </td>

                        <td style="padding:13px;">
                            {{ number_format($punto['lat'], 6, '.', '') }}
                        </td>

                        <td style="padding:13px;">
                            {{ number_format($punto['lng'], 6, '.', '') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <p style="margin-top:18px; color:#64748b; font-size:13px;">
        Nota: las coordenadas mostradas son aproximadas y deben
        verificarse con las ubicaciones físicas oficiales.
    </p>

</div>

<link rel="stylesheet"
      href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const puntos = @json($puntosMapa);

    const mapa = L.map('mapa-puntos').setView(
        [3.4516, -76.5320],
        12
    );

    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        }
    ).addTo(mapa);

    const limites = [];

    puntos.forEach(function (punto, indice) {

        const latitud = Number(punto.lat);
        const longitud = Number(punto.lng);

        if (!Number.isFinite(latitud) ||
            !Number.isFinite(longitud)) {
            return;
        }

        const marcador = L.marker([
            latitud,
            longitud
        ]).addTo(mapa);

        marcador.bindPopup(
            '<strong>' + punto.nombre + '</strong>' +
            '<br>Latitud: ' + latitud.toFixed(6) +
            '<br>Longitud: ' + longitud.toFixed(6)
        );

        limites.push([latitud, longitud]);
    });

    if (limites.length > 0) {
        mapa.fitBounds(limites, {
            padding: [35, 35],
            maxZoom: 13
        });
    }

    setTimeout(function () {
        mapa.invalidateSize();
    }, 400);

});
</script>

@endsection
