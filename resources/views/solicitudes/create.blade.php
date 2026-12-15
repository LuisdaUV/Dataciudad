@extends('layouts.app')

@section('title', 'Nueva solicitud | DataCiudad')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<style>
    #mapa {
        width: 100%;
        height: 430px;
        border: 1px solid #ddd;
        border-radius: 12px;
        z-index: 1;
    }

    #resultados-mapa {
        display: grid;
        gap: 10px;
        margin: 12px 0;
    }

    .resultado-lugar {
        padding: 13px;
        border: 1px solid #d5dce5;
        border-radius: 9px;
        background: #fff;
    }

    .resultado-lugar button,
    .resultado-lugar a {
        margin-top: 9px;
        margin-right: 8px;
    }

    .ayuda {
        color: #718096;
        font-size: 13px;
        margin: 8px 0;
    }

    .error-campo {
        color: #c53030;
        font-size: 13px;
        margin-top: 5px;
        display: none;
    }

    .boton-secundario {
        display: inline-block;
        padding: 9px 13px;
        border-radius: 7px;
        background: #edf2f7;
        color: #263445;
        text-decoration: none;
        font-size: 13px;
    }
</style>
@endpush

@section('content')

<div class="card">

    <span class="pill">VENTANILLA · RADICACIÓN</span>

    <h1 style="margin-top:12px">Registrar solicitud</h1>

    <p class="muted">
        Completa los datos del ciudadano y verifica la ubicación
        antes de guardar la solicitud.
    </p>

    @if(session('success'))
        <div class="alert success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form id="formSolicitud" method="POST"
          action="{{ route('ventanilla.solicitudes.store') }}">

        @csrf

        <h3>Información del ciudadano</h3>

        <div class="grid">

            <div>
                <label>Nombres</label>
                <input name="nombres"
                       value="{{ old('nombres') }}"
                       maxlength="120"
                       required>
            </div>

            <div>
                <label>Apellidos</label>
                <input name="apellidos"
                       value="{{ old('apellidos') }}"
                       maxlength="120"
                       required>
            </div>

            <div>
                <label>Celular (exactamente 10 números)</label>

                <input
                    type="tel"
                    id="celular"
                    name="celular"
                    value="{{ old('celular') }}"
                    inputmode="numeric"
                    autocomplete="tel"
                    maxlength="10"
                    minlength="10"
                    pattern="[0-9]{10}"
                    placeholder="Ej. 3116276433"
                    required
                >

                <div id="error-celular" class="error-campo">
                    El celular debe tener exactamente 10 números.
                </div>
            </div>

            <div>
                <label>Barrio / Vereda</label>

                <select id="barrio" name="barrio" required>
                    <option value="">Selecciona barrio</option>
                    @foreach($barrios as $barrio => $sector)
                        <option value="{{ $barrio }}" data-comuna="{{ $sector }}" @selected(old('barrio') === $barrio)>
                            {{ $barrio }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label>Comuna / Corregimiento</label>

                <input
                    id="sector"
                    name="comuna_corregimiento"
                    value="{{ $sectorAnterior }}"
                    readonly
                    required
                    placeholder="Se completa automáticamente"
                >
            </div>

            <div>
                <label>Punto de atención</label>

                <select name="punto_atencion" required>
                    <option value="">Selecciona punto</option>

                    @foreach($puntos as $p)

                        <option value="{{ $p }}"
                            @selected(old('punto_atencion') == $p)>
                            {{ $p }}
                        </option>

                    @endforeach
                </select>
            </div>

        </div>

        <h3 style="margin-top:25px">Dirección y ubicación</h3>

        <label>Dirección o nombre del lugar</label>

        <div style="display:flex;gap:10px;flex-wrap:wrap">

            <input
                type="text"
                id="direccion"
                name="direccion"
                value="{{ old('direccion') }}"
                maxlength="255"
                placeholder="Ej. Calle 15 # 28-45, Cali"
                style="flex:1;min-width:230px"
                required
            >

            <button type="button" class="btn" id="buscar">
                Buscar ubicación
            </button>

        </div>

        <p class="ayuda">
            Escribe la dirección completa o haz clic directamente en el mapa para autocompletar la dirección.
        </p>

        <div id="estado-busqueda" class="ayuda" aria-live="polite"></div>

        <div id="resultados-mapa"></div>

        <div style="margin:10px 0">
            <a id="enlace-google"
               class="boton-secundario"
               href="https://www.google.com/maps"
               target="_blank"
               rel="noopener noreferrer">
                Abrir Google Maps
            </a>
        </div>

        <div id="mapa"></div>

        <p class="ayuda">
            Puedes hacer clic directamente en el mapa o arrastrar el marcador azul; la dirección se completará automáticamente.
        </p>

        <div class="grid" style="margin-top:18px">

            <div>
                <label>Latitud</label>

                <input
                    type="number"
                    id="latitud"
                    name="latitud"
                    value="{{ old('latitud') }}"
                    step="any"
                    required
                >
            </div>

            <div>
                <label>Longitud</label>

                <input
                    type="number"
                    id="longitud"
                    name="longitud"
                    value="{{ old('longitud') }}"
                    step="any"
                    required
                >
            </div>

        </div>

        <div class="actions" style="margin-top:20px">

            <button type="submit" class="btn btn-green">
                Guardar solicitud
            </button>

        </div>

    </form>

</div>

@endsection

@push('scripts')

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // 1. BARRIOS Y COMUNAS
    // ==========================================

    const selectBarrio = document.getElementById('barrio');
    const campoSector = document.getElementById('sector');

    selectBarrio.addEventListener('change', function () {
        campoSector.value = selectBarrio.selectedOptions[0]?.dataset.comuna || '';
    });

    // ==========================================
    // 2. VALIDACIÓN DEL CELULAR
    // ==========================================

    const celular = document.getElementById('celular');
    const errorCelular = document.getElementById('error-celular');
    const formulario = document.getElementById('formSolicitud');

    function validarCelular() {

        celular.value = celular.value.replace(/\D/g, '').slice(0, 10);

        const valido = /^[0-9]{10}$/.test(celular.value);

        celular.setCustomValidity(
            valido ? '' : 'El celular debe tener exactamente 10 dígitos.'
        );

        errorCelular.style.display = valido ? 'none' : 'block';

        return valido;
    }

    celular.addEventListener('input', validarCelular);
    celular.addEventListener('blur', validarCelular);

    formulario.addEventListener('submit', function (evento) {

        if (!validarCelular()) {
            evento.preventDefault();
            celular.reportValidity();
            celular.focus();
        }
    });

    // ==========================================
    // 3. INICIALIZAR LEAFLET
    // ==========================================

    const contenedorMapa = document.getElementById('mapa');

    if (typeof L === 'undefined') {

        contenedorMapa.innerHTML =
            '<p style="padding:20px;color:red">No se pudo cargar el mapa. Comprueba tu conexión a Internet.</p>';

        return;
    }

    const mapa = L.map('mapa').setView(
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

    let marcador = null;

    const campoLatitud = document.getElementById('latitud');
    const campoLongitud = document.getElementById('longitud');

    const estado = document.getElementById('estado-busqueda');
    const resultados = document.getElementById('resultados-mapa');
    const botonBuscar = document.getElementById('buscar');
    const campoDireccion = document.getElementById('direccion');
    const enlaceGoogle = document.getElementById('enlace-google');
    let versionUbicacion = 0;

    function actualizarEnlaceGoogle(texto) {
        enlaceGoogle.href =
            'https://www.google.com/maps/search/?api=1&query=' +
            encodeURIComponent((texto || '') + ', Cali, Colombia');
    }

    function asignarDireccion(direccion) {
        const texto = direccion.trim();
        if (texto) {
            campoDireccion.value = Array.from(texto).slice(0, campoDireccion.maxLength).join('');
            actualizarEnlaceGoogle(campoDireccion.value);
        }
    }

    async function completarDireccionDesdeCoordenadas(lat, lon) {
        const version = ++versionUbicacion;
        resultados.replaceChildren();
        estado.textContent = 'Buscando una dirección cercana al marcador…';

        const url = new URL('https://nominatim.openstreetmap.org/reverse');
        url.search = new URLSearchParams({
            format: 'jsonv2',
            lat: lat.toFixed(7),
            lon: lon.toFixed(7),
            addressdetails: '1',
            zoom: '18'
        });

        let direccion = '';
        try {
            const respuesta = await conTiempoLimite(url, 8000);
            if (respuesta.ok) {
                const datos = await respuesta.json();
                const dir = datos.address || {};
                const via = dir.road || dir.pedestrian || dir.residential || dir.path;
                if (via) {
                    const nomenclatura = [via, dir.house_number].filter(Boolean).join(' #');
                    direccion = [nomenclatura, dir.neighbourhood || dir.suburb || dir.quarter, dir.city || dir.town]
                        .filter(Boolean).join(', ');
                }
            }
        } catch {
            // El marcador y la dirección escrita se conservan si falla la consulta.
        }

        if (version !== versionUbicacion) {
            return;
        }

        if (direccion) {
            asignarDireccion(direccion);
            estado.textContent = 'Dirección aproximada. Verifica la nomenclatura antes de guardar.';
        } else {
            estado.textContent = 'La ubicación quedó marcada. Escribe o verifica la dirección antes de guardar.';
        }
    }

    function colocarMarcador(lat, lon, autocompletarDireccion = false) {

        lat = Number(lat);
        lon = Number(lon);

        if (
            !Number.isFinite(lat) ||
            !Number.isFinite(lon) ||
            lat < -90 || lat > 90 ||
            lon < -180 || lon > 180
        ) {
            return false;
        }

        campoLatitud.value = lat.toFixed(7);
        campoLongitud.value = lon.toFixed(7);

        if (marcador) {

            marcador.setLatLng([lat, lon]);

        } else {

            marcador = L.marker(
                [lat, lon],
                { draggable: true }
            ).addTo(mapa);

            marcador.on('dragend', function (evento) {

                const posicion = evento.target.getLatLng();

                colocarMarcador(posicion.lat, posicion.lng, true);
            });
        }

        mapa.setView([lat, lon], 17);

        if (autocompletarDireccion) {
            completarDireccionDesdeCoordenadas(lat, lon);
        }

        return true;
    }

    mapa.on('click', function (evento) {

        colocarMarcador(
            evento.latlng.lat,
            evento.latlng.lng,
            true
        );
    });

    if (campoLatitud.value && campoLongitud.value) {
        colocarMarcador(campoLatitud.value, campoLongitud.value, false);
    }

    // ==========================================
    // 4. FUNCIONES DE BÚSQUEDA
    // ==========================================

    function conTiempoLimite(url, milisegundos = 9000) {

        const controlador = new AbortController();

        const temporizador = setTimeout(
            () => controlador.abort(),
            milisegundos
        );

        return fetch(url, {
            signal: controlador.signal,
            headers: {
                'Accept': 'application/json',
                'Accept-Language': 'es'
            }
        }).finally(function () {
            clearTimeout(temporizador);
        });
    }

    // Servicio 1: ArcGIS
    async function buscarArcGIS(consulta) {

        const url = new URL(
            'https://geocode.arcgis.com/arcgis/rest/services/World/GeocodeServer/findAddressCandidates'
        );

        url.searchParams.set('SingleLine', consulta);
        url.searchParams.set('f', 'json');
        url.searchParams.set('outFields', '*');
        url.searchParams.set('maxLocations', '8');
        url.searchParams.set('outSR', '4326');

        const respuesta = await conTiempoLimite(url.toString());

        if (!respuesta.ok) {
            throw new Error('ArcGIS no respondió.');
        }

        const datos = await respuesta.json();

        return (datos.candidates || [])
            .filter(item => item.score >= 70)
            .map(function (item) {

                return {
                    lat: item.location.y,
                    lon: item.location.x,
                    nombre: item.address,
                    direccion: item.attributes?.Place_addr?.trim() || item.address,
                    fuente: 'ArcGIS'
                };
            });
    }

    // Servicio 2: Photon
    async function buscarPhoton(consulta) {

        const url = new URL('https://photon.komoot.io/api/');

        url.searchParams.set('q', consulta);
        url.searchParams.set('lat', '3.4516');
        url.searchParams.set('lon', '-76.5320');
        url.searchParams.set('limit', '8');
        url.searchParams.set('lang', 'es');

        const respuesta = await conTiempoLimite(url.toString());

        if (!respuesta.ok) {
            throw new Error('Photon no respondió.');
        }

        const datos = await respuesta.json();

        return (datos.features || [])
            .filter(function (item) {

                const p = item.properties || {};

                const referencia = [
                    p.city,
                    p.state,
                    p.country
                ].filter(Boolean).join(' ').toLowerCase();

                return referencia.includes('cali') ||
                       referencia.includes('valle del cauca') ||
                       referencia.includes('colombia');
            })
            .map(function (item) {

                const p = item.properties || {};
                const coordenadas = item.geometry.coordinates;

                return {
                    lat: coordenadas[1],
                    lon: coordenadas[0],
                    nombre: [
                        p.name,
                        p.street,
                        p.housenumber,
                        p.district,
                        p.city,
                        p.state,
                        p.country
                    ].filter(Boolean).join(', '),
                    direccion: p.street ? [p.street, p.housenumber].filter(Boolean).join(' #') : '',
                    fuente: 'Photon'
                };
            });
    }

    // Servicio 3: Nominatim
    async function buscarNominatim(consulta) {

        const url = new URL(
            'https://nominatim.openstreetmap.org/search'
        );

        url.searchParams.set('format', 'jsonv2');
        url.searchParams.set('q', consulta);
        url.searchParams.set('countrycodes', 'co');
        url.searchParams.set('limit', '8');
        url.searchParams.set('addressdetails', '1');

        const respuesta = await conTiempoLimite(url.toString());

        if (!respuesta.ok) {
            throw new Error('Nominatim no respondió.');
        }

        const datos = await respuesta.json();

        return datos
            .filter(function (item) {

                const direccion = (
                    item.display_name || ''
                ).toLowerCase();

                return direccion.includes('cali') ||
                       direccion.includes('valle del cauca');
            })
            .map(function (item) {

                return {
                    lat: item.lat,
                    lon: item.lon,
                    nombre: item.display_name,
                    direccion: item.address?.road ? [item.address.road, item.address.house_number].filter(Boolean).join(' #') : '',
                    fuente: 'OpenStreetMap'
                };
            });
    }

    // ==========================================
    // 5. MOSTRAR RESULTADOS
    // ==========================================

    function mostrarResultados(lugares) {

        resultados.innerHTML = '';

        lugares.forEach(function (lugar, indice) {

            const tarjeta = document.createElement('div');
            tarjeta.className = 'resultado-lugar';

            const titulo = document.createElement('strong');

            titulo.textContent =
                (indice + 1) + '. ' + lugar.nombre;

            const fuente = document.createElement('div');

            fuente.className = 'ayuda';
            fuente.textContent = 'Fuente: ' + lugar.fuente;

            const boton = document.createElement('button');

            boton.type = 'button';
            boton.className = 'btn';
            boton.textContent = 'Seleccionar esta ubicación';

            boton.addEventListener('click', function () {

                if (!colocarMarcador(lugar.lat, lugar.lon, false)) {
                    estado.textContent = 'El resultado no tiene coordenadas válidas. Selecciona otra ubicación.';
                    return;
                }

                versionUbicacion++;
                asignarDireccion(lugar.direccion || lugar.nombre || '');

                estado.textContent =
                    'Resultado seleccionado. Comprueba que el marcador esté en el domicilio correcto.';

            });

            const enlace = document.createElement('a');

            enlace.className = 'boton-secundario';
            enlace.href =
                'https://www.google.com/maps/search/?api=1&query=' +
                encodeURIComponent(lugar.nombre + ', Cali, Colombia');

            enlace.target = '_blank';
            enlace.rel = 'noopener noreferrer';
            enlace.textContent = 'Comparar en Google Maps';

            tarjeta.appendChild(titulo);
            tarjeta.appendChild(fuente);
            tarjeta.appendChild(boton);
            tarjeta.appendChild(enlace);

            resultados.appendChild(tarjeta);
        });
    }

    // ==========================================
    // 6. BUSCAR DIRECCIÓN
    // ==========================================

    botonBuscar.addEventListener('click', async function () {

        const consultaOriginal = campoDireccion.value.trim();

        if (!consultaOriginal) {

            alert('Escribe una dirección o el nombre de un lugar.');

            return;
        }

        actualizarEnlaceGoogle(consultaOriginal);

        const version = ++versionUbicacion;
        botonBuscar.disabled = true;
        botonBuscar.textContent = 'Buscando...';

        resultados.innerHTML = '';

        estado.textContent =
            'Consultando servicios de búsqueda. Esto puede tardar unos segundos...';

        const consulta = consultaOriginal + ', Cali, Valle del Cauca, Colombia';

        const servicios = [
            { nombre: 'ArcGIS', buscar: buscarArcGIS },
            { nombre: 'Photon', buscar: buscarPhoton },
            { nombre: 'OpenStreetMap', buscar: buscarNominatim }
        ];

        let lugaresEncontrados = [];

        try {

            for (const servicio of servicios) {

                try {

                    estado.textContent =
                        'Buscando con ' + servicio.nombre + '...';

                    const lugares = await servicio.buscar(consulta);
                    if (version !== versionUbicacion) {
                        return;
                    }

                    if (lugares.length > 0) {

                        lugaresEncontrados = lugares;

                        break;
                    }

                } catch (error) {

                    if (version !== versionUbicacion) {
                        return;
                    }

                    console.warn(
                        'Falló ' + servicio.nombre + ':',
                        error
                    );
                }
            }

            if (lugaresEncontrados.length > 0) {

                mostrarResultados(lugaresEncontrados);

                estado.textContent =
                    'Encontramos ' + lugaresEncontrados.length +
                    ' posibles ubicaciones. Selecciona y verifica la correcta.';

            } else {

                estado.textContent =
                    'Los servicios de búsqueda no devolvieron resultados. Abre Google Maps con el botón y marca manualmente la ubicación en el mapa de DataCiudad.';

                const enlace = document.createElement('a');

                enlace.href = enlaceGoogle.href;
                enlace.target = '_blank';
                enlace.rel = 'noopener noreferrer';
                enlace.className = 'boton-secundario';
                enlace.textContent = 'Buscar esta dirección en Google Maps';

                resultados.appendChild(enlace);
            }

        } finally {

            botonBuscar.disabled = false;
            botonBuscar.textContent = 'Buscar ubicación';
        }
    });

    // ==========================================
    // 7. ACTUALIZAR ENLACE GOOGLE MAPS
    // ==========================================

    campoDireccion.addEventListener('input', function () {
        versionUbicacion++;
        resultados.replaceChildren();
        estado.textContent = '';
        actualizarEnlaceGoogle(campoDireccion.value);
    });

    setTimeout(function () {
        mapa.invalidateSize();
    }, 500);

});
</script>

@endpush