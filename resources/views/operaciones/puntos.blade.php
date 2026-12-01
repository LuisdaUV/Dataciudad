@extends('layouts.app')

@section('title', 'Puntos de atención | DataCiudad')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        .puntos-vista h1 {
            margin: 0 0 6px;
        }

        .puntos-vista > p {
            margin: 0;
        }

        .puntos-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr);
            gap: 18px;
            margin-top: 20px;
        }

        .puntos-mapa-panel {
            display: grid;
        }

        #mapa-puntos {
            min-height: 480px;
            border: 1px solid #dbe5ec;
            border-radius: 12px;
            background: #f1f5f9;
            z-index: 1;
        }

        .puntos-grid [hidden] {
            display: none;
        }

        .puntos-directorio {
            background: #f5f8fa;
            border: 1px solid #dbe5ec;
            border-radius: 12px;
            padding: 14px;
        }

        .puntos-directorio h2 {
            font-size: 1rem;
            margin: 0 0 12px;
        }

        .puntos-lista {
            display: grid;
            gap: 6px;
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .punto-enlace {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            align-items: center;
            gap: 10px;
            min-height: 60px;
            padding: 8px 10px;
            border: 1px solid #dbe5ec;
            border-radius: 9px;
            color: #132d40;
            background: white;
            text-decoration: none;
        }

        .punto-enlace:hover,
        .punto-enlace[aria-current="location"] {
            border-color: var(--punto-color);
            background: color-mix(in srgb, var(--punto-color) 7%, white);
        }

        .punto-enlace:focus-visible {
            outline: 2px solid var(--punto-color);
            outline-offset: 2px;
        }

        .punto-datos > * {
            display: block;
        }

        .punto-datos span {
            font-size: .84rem;
            line-height: 1.35;
            margin-top: 2px;
        }

        .punto-datos small {
            font-size: .75rem;
            color: #526577;
            margin-bottom: 1px;
        }

        .punto-indicador {
            color: #526577;
            font-size: 1.15rem;
        }

        .punto-numero,
        .punto-pin {
            display: grid;
            place-items: center;
            color: #fff;
            background: var(--punto-color);
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .punto-numero {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            font-size: .9rem;
        }

        .punto-pin {
            width: 100%;
            height: 100%;
            border: 2px solid white;
            border-radius: 50%;
            box-shadow: 0 2px 6px #0f294866;
            box-sizing: border-box;
            font: 700 14px/1 system-ui, sans-serif;
        }

        .punto-pin--principal {
            border-radius: 10px;
        }

        .punto-marcador:focus-visible .punto-pin,
        .punto-marcador--activo .punto-pin {
            outline: 2px solid var(--punto-color);
            outline-offset: 2px;
        }

        .punto-popup strong,
        .punto-popup small {
            display: block;
        }

        .punto-popup strong {
            color: var(--punto-color);
            font-size: 1rem;
            margin: 3px 0;
        }

        @media (max-width: 760px) {
            .puntos-grid { grid-template-columns: minmax(0, 1fr); }
            #mapa-puntos { min-height: clamp(290px, 48vh, 430px); }
        }
    </style>
@endpush

@section('content')
    <section class="card puntos-vista">
        <h1>Puntos de atención</h1>
        <p class="muted">Ubicaciones de referencia del proyecto DataCiudad en Cali.</p>

        <div class="puntos-grid">
            <div class="puntos-mapa-panel">
                <div id="mapa-puntos" data-puntos="{{ json_encode($puntos, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}" role="region" aria-label="Mapa de los puntos de atención" hidden></div>
                <noscript><p class="muted">Selecciona una dirección para abrirla en Google Maps.</p></noscript>
                <p id="aviso-mapa-puntos" class="muted" role="status" hidden>
                    El mapa no está disponible. Puedes abrir cada dirección en Google Maps.
                </p>
            </div>

            <section class="puntos-directorio" aria-labelledby="titulo-directorio">
                <h2 id="titulo-directorio">Directorio de puntos</h2>
                <ul class="puntos-lista">
                    @foreach($puntos as $clave => $punto)
                        <li>
                            <a class="punto-enlace" style="--punto-color: {{ $punto['color'] }}"
                               href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode(implode(',', $punto['coordenadas'])) }}"
                               data-punto="{{ $clave }}">
                                <span class="punto-numero" aria-hidden="true">{{ $punto['comuna'] }}</span>
                                <span class="punto-datos">
                                    <small>Comuna {{ $punto['comuna'] }}</small>
                                    <strong>{{ $punto['nombre'] }}</strong>
                                    <span>{{ $punto['direccion'] }}</span>
                                </span>
                                <span class="punto-indicador" aria-hidden="true">›</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const mapaPuntos = document.getElementById('mapa-puntos');
        const enlacesPuntos = document.querySelectorAll('[data-punto]');

        if (typeof L === 'undefined') {
            document.getElementById('aviso-mapa-puntos').hidden = false;
        } else {
            mapaPuntos.hidden = false;
            const puntos = JSON.parse(mapaPuntos.dataset.puntos);
            const mapa = L.map(mapaPuntos, { zoomSnap: 0.5 });
            const coordenadas = Object.values(puntos).map(punto => punto.coordenadas);
            mapa.fitBounds(coordenadas, { padding: [28, 28], maxZoom: 13.5 });

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                maxZoom: 19
            }).addTo(mapa);

            enlacesPuntos.forEach(function (enlace) {
                const punto = puntos[enlace.dataset.punto];
                const comuna = 'Comuna ' + punto.comuna;
                const etiqueta = punto.nombre + ', ' + comuna;
                const diametro = punto.principal ? 40 : 34;
                const pin = document.createElement('span');
                pin.className = punto.principal ? 'punto-pin punto-pin--principal' : 'punto-pin';
                pin.style.setProperty('--punto-color', punto.color);
                pin.textContent = punto.comuna;
                pin.setAttribute('aria-hidden', 'true');

                const marcador = L.marker(punto.coordenadas, {
                    title: etiqueta,
                    icon: L.divIcon({
                        className: 'punto-marcador',
                        html: pin,
                        iconSize: [diametro, diametro],
                        iconAnchor: [diametro / 2, diametro / 2],
                        popupAnchor: [0, -diametro / 2]
                    })
                }).addTo(mapa);
                const icono = marcador.getElement();
                icono.setAttribute('aria-label', etiqueta);

                const contenido = document.createElement('div');
                const titulo = document.createElement('strong');
                const sector = document.createElement('small');
                const direccion = document.createElement('div');
                const referencia = document.createElement('small');

                contenido.className = 'punto-popup';
                contenido.style.setProperty('--punto-color', punto.color);
                titulo.textContent = punto.nombre;
                sector.textContent = comuna;
                direccion.textContent = punto.direccion;
                referencia.textContent = punto.referencia;
                contenido.append(sector, titulo, direccion, referencia);

                marcador.bindPopup(contenido);
                marcador.on('popupopen', function () {
                    enlace.setAttribute('aria-current', 'location');
                    icono.classList.add('punto-marcador--activo');
                });
                marcador.on('popupclose', function () {
                    enlace.removeAttribute('aria-current');
                    icono.classList.remove('punto-marcador--activo');
                });

                enlace.addEventListener('click', function (evento) {
                    if (evento.metaKey || evento.ctrlKey || evento.shiftKey || evento.altKey) {
                        return;
                    }

                    evento.preventDefault();
                    mapa.setView(punto.coordenadas, 16, { animate: false });
                    marcador.openPopup();
                    mapaPuntos.scrollIntoView({ block: 'nearest' });
                });
            });
        }
    </script>
@endpush
