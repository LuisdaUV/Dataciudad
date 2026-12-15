@extends('layouts.app')

@section('title', 'Bitácora diaria | DataCiudad')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    .bitacora-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 18px;
    }

    .filtro-form {
        display: flex;
        gap: 10px;
        align-items: flex-end;
        flex-wrap: wrap;
    }

    .resumen-puntos {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: 10px;
        margin-bottom: 20px;
    }

    .tarjeta-punto {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 12px;
        border-radius: 9px;
        border: 1px solid #dbe5ec;
        border-left: 5px solid var(--punto-color);
        background: #fff;
        text-decoration: none;
        color: #1e293b;
        font-size: 13px;
    }

    .tarjeta-punto.activa {
        background: color-mix(in srgb, var(--punto-color) 10%, white);
        border-color: var(--punto-color);
        font-weight: 700;
    }

    .tarjeta-punto .contador {
        background: var(--punto-color);
        color: #fff;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 12px;
    }

    #mapa-bitacora {
        width: 100%;
        height: 440px;
        border: 1px solid #dbe5ec;
        border-radius: 12px;
        margin-bottom: 22px;
        z-index: 1;
    }

    .badge-punto {
        display: inline-block;
        padding: 4px 9px;
        border-radius: 999px;
        color: #fff;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .leyenda-mapa {
        display: flex;
        gap: 16px;
        flex-wrap: wrap;
        font-size: 13px;
        color: #475569;
        margin: -12px 0 18px;
    }

    .leyenda-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .muestra-sede {
        width: 14px;
        height: 14px;
        border-radius: 3px;
        background: #334155;
        border: 2px solid #fff;
        box-shadow: 0 0 0 1px #334155;
        display: inline-block;
    }

    .muestra-solicitud {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #08766B;
        border: 2px solid #fff;
        box-shadow: 0 0 0 1px #08766B;
        display: inline-block;
    }
</style>
@endpush

@push('styles')
    <style>
        tbody td:nth-child(8),
        tbody td:nth-child(8) span {
            color: #172b3d !important;
        }

        tbody td:nth-child(8) span {
            background-color: #eef2f7 !important;
        }
    </style>
@endpush

@section('content')
<div class="card">
    <div class="bitacora-header">
        <div>
            <span class="pill">ENRUTADOR · BITÁCORA DIARIA</span>
            <h1 style="margin:10px 0 4px">Bitácora de solicitudes y mapa por punto</h1>
            <p class="muted" style="margin:0">
                Solicitudes registradas el <strong>{{ \Carbon\Carbon::parse($hoyColombia)->format('d/m/Y') }}</strong>
                — Mostrando <strong>{{ $solicitudes->count() }}</strong> solicitud(es).
            </p>
        </div>

        <form method="GET" action="{{ route('enrutador.bitacora') }}" class="filtro-form">
            <div>
                <label for="filtro_punto" style="font-size:13px; display:block; margin-bottom:4px;">
                    Filtrar por punto de atención
                </label>
                <select id="filtro_punto" name="punto_atencion" onchange="this.form.submit()">
                    <option value="">Todos los puntos de atención</option>
                    @foreach($puntos as $clave => $punto)
                        <option value="{{ $clave }}" @selected($puntoSeleccionado === $clave)>
                            {{ $clave }} ({{ $conteoPorPunto[$clave] ?? 0 }})
                        </option>
                    @endforeach
                </select>
            </div>

            @if($puntoSeleccionado !== '')
                <a href="{{ route('enrutador.bitacora') }}" class="btn" style="background:#64748b;">
                    Ver todos
                </a>
            @endif
        </form>
    </div>

    {{-- Estadísticas rápidas por punto de atención con su color de comuna --}}
    <div class="resumen-puntos">
        @foreach($puntos as $clave => $punto)
            <a href="{{ route('enrutador.bitacora', ['punto_atencion' => $puntoSeleccionado === $clave ? '' : $clave]) }}"
               class="tarjeta-punto {{ $puntoSeleccionado === $clave ? 'activa' : '' }}"
               style="--punto-color: {{ $punto['color'] }}">
                <span>
                    <strong>Comuna {{ $punto['comuna'] }}</strong><br>
                    <small style="color:#64748b">{{ $punto['nombre'] }}</small>
                </span>
                <span class="contador">{{ $conteoPorPunto[$clave] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    {{-- Mapa de solicitudes coloreadas según su punto de atención --}}
    @php
        $solicitudesMapa = $solicitudes->map(function ($s) use ($puntos) {
            $infoPunto = $puntos[$s->punto_atencion] ?? null;
            return [
                'id' => $s->id,
                'ciudadano' => trim($s->nombres . ' ' . $s->apellidos),
                'celular' => $s->celular,
                'barrio' => $s->barrio,
                'comuna' => $s->comuna_corregimiento,
                'direccion' => $s->direccion,
                'punto_atencion' => $s->punto_atencion,
                'color' => $infoPunto['color'] ?? '#1e293b',
                'hora' => $s->created_at?->format('H:i:s'),
                'lat' => (float) $s->latitud,
                'lng' => (float) $s->longitud,
            ];
        })->values();
    @endphp

    <div id="mapa-bitacora"
         data-puntos="{{ json_encode($puntos, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
         data-solicitudes="{{ json_encode($solicitudesMapa, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
         data-filtro="{{ $puntoSeleccionado }}">
    </div>

    <div class="leyenda-mapa">
        <span class="leyenda-item">
            <span class="muestra-sede"></span> Sede / Punto de atención (número de comuna)
        </span>
        <span class="leyenda-item">
            <span class="muestra-solicitud"></span> Solicitud registrada (hereda el color de su punto de atención)
        </span>
    </div>

    {{-- Tabla detallada --}}
    <div style="overflow-x:auto">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Hora</th>
                    <th>Usuario</th>
                    <th>Celular</th>
                    <th>Comuna / Corregimiento</th>
                    <th>Barrio</th>
                    <th>Dirección</th>
                    <th>Punto de atención</th>
                    <th>Coordenadas</th>
                    <th>Registró</th>
                </tr>
            </thead>
            <tbody>
            @forelse($solicitudes as $solicitud)
                @php
                    $colorPunto = $puntos[$solicitud->punto_atencion]['color'] ?? '#334155';
                @endphp
                <tr>
                    <td>{{ $solicitud->id }}</td>
                    <td>{{ $solicitud->created_at?->format('H:i:s') }}</td>
                    <td>{{ $solicitud->nombres }} {{ $solicitud->apellidos }}</td>
                    <td>{{ $solicitud->celular }}</td>
                    <td>{{ $solicitud->comuna_corregimiento }}</td>
                    <td>{{ $solicitud->barrio }}</td>
                    <td>{{ $solicitud->direccion }}</td>
                    <td>
                        <span class="badge-punto" @style(['background-color' => $colorPunto])>
                            {{ $solicitud->punto_atencion }}
                        </span>
                    </td>
                    <td>{{ $solicitud->latitud }}, {{ $solicitud->longitud }}</td>
                    <td>{{ $solicitud->usuario?->name ?? 'Usuario no disponible' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align:center">
                        No hay solicitudes registradas hoy{{ $puntoSeleccionado ? ' para este punto de atención' : '' }}.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const contenedor = document.getElementById('mapa-bitacora');
    if (!contenedor || typeof L === 'undefined') return;

    const puntos = JSON.parse(contenedor.dataset.puntos || '{}');
    const solicitudes = JSON.parse(contenedor.dataset.solicitudes || '[]');
    const filtro = contenedor.dataset.filtro || '';

    const mapa = L.map(contenedor).setView([3.4516, -76.5320], 12);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(mapa);

    const limites = [];

    // 1. Dibujar puntos de atención de referencia (cuadrados con el número de comuna)
    Object.entries(puntos).forEach(([clave, punto]) => {
        if (filtro && filtro !== clave) return;

        const iconoSede = L.divIcon({
            className: '',
            html: `<div style="
                width: 28px; height: 28px;
                background: ${punto.color};
                color: #fff;
                border: 2px solid #fff;
                border-radius: 6px;
                box-shadow: 0 2px 6px rgba(0,0,0,0.35);
                display: grid; place-items: center;
                font: 700 12px/1 system-ui, sans-serif;
            ">${punto.comuna}</div>`,
            iconSize: [28, 28],
            iconAnchor: [14, 14]
        });

        L.marker(punto.coordenadas, { icon: iconoSede })
            .addTo(mapa)
            .bindPopup(`
                <strong style="color:${punto.color}">Punto de Atención: ${clave}</strong><br>
                <span>${punto.nombre} — ${punto.direccion}</span>
            `);

        limites.push(punto.coordenadas);
    });

    // 2. Dibujar cada solicitud con el color de su punto de atención
    solicitudes.forEach((sol) => {
        if (!Number.isFinite(sol.lat) || !Number.isFinite(sol.lng)) return;

        const marcadorSolicitud = L.circleMarker([sol.lat, sol.lng], {
            radius: 8,
            fillColor: sol.color,
            color: '#ffffff',
            weight: 2,
            opacity: 1,
            fillOpacity: 0.92
        }).addTo(mapa);

        marcadorSolicitud.bindPopup(`
            <div style="min-width:190px">
                <span style="display:inline-block;padding:2px 7px;border-radius:999px;background:${sol.color};color:#fff;font-size:11px;font-weight:700;">
                    ${sol.punto_atencion}
                </span>
                <div style="margin-top:6px"><strong>#${sol.id} · ${sol.ciudadano}</strong></div>
                <div style="font-size:12px;color:#475569">${sol.direccion}</div>
                <div style="font-size:12px;color:#475569">${sol.barrio} (${sol.comuna})</div>
                <div style="font-size:11px;color:#64748b;margin-top:4px">Hora: ${sol.hora || ''} · Tel: ${sol.celular}</div>
            </div>
        `);

        limites.push([sol.lat, sol.lng]);
    });

    if (limites.length > 0) {
        mapa.fitBounds(limites, { padding: [32, 32], maxZoom: 15 });
    }
});
</script>
@endpush