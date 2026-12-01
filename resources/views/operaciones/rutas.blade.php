
@extends('layouts.app')

@section('title', 'Hojas de ruta | DataCiudad')

@section('content')

<div class="card">

    <h1 style="margin-top:0;">Gestión de hojas de ruta</h1>

    <p style="color:#64748b;">
        Administración y asignación de solicitudes a los encuestadores.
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

    @if($rol === 'enrutador')

        <h2>Crear una nueva hoja de ruta</h2>

        <form method="POST" action="{{ route('enrutador.rutas.store') }}">
            @csrf

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px;margin-bottom:20px;">

                <div>
                    <label for="encuestador_id"><strong>Encuestador</strong></label>

                    <select name="encuestador_id"
                            id="encuestador_id"
                            required
                            style="width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:8px;margin-top:7px;">

                        <option value="">Selecciona un encuestador</option>

                        @foreach($encuestadores as $encuestador)
                            <option value="{{ $encuestador->id }}"
                                {{ old('encuestador_id') == $encuestador->id ? 'selected' : '' }}>
                                {{ $encuestador->name }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <div>
                    <label for="fecha_programada"><strong>Fecha programada</strong></label>

                    <input type="date"
                           name="fecha_programada"
                           id="fecha_programada"
                           value="{{ old('fecha_programada') }}"
                           required
                           min="{{ date('Y-m-d') }}"
                           style="width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:8px;margin-top:7px;">
                </div>

            </div>

            <h3>Solicitudes disponibles</h3>

            <p style="color:#64748b;">
                Selecciona entre 1 y 20 solicitudes para generar la hoja de ruta.
            </p>

            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr style="background:#eaf1f5;text-align:left;">
                            <th style="padding:12px;">Seleccionar</th>
                            <th style="padding:12px;">Ciudadano</th>
                            <th style="padding:12px;">Celular</th>
                            <th style="padding:12px;">Barrio</th>
                            <th style="padding:12px;">Comuna</th>
                            <th style="padding:12px;">Dirección</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($solicitudes as $solicitud)
                            <tr style="border-bottom:1px solid #e2e8f0;">

                                <td style="padding:12px;">
                                    <input type="checkbox"
                                           name="solicitud_ids[]"
                                           value="{{ $solicitud->id }}"
                                           class="solicitud-checkbox"
                                           {{ in_array($solicitud->id, old('solicitud_ids', [])) ? 'checked' : '' }}>
                                </td>

                                <td style="padding:12px;">
                                    {{ $solicitud->nombres }}
                                    {{ $solicitud->apellidos }}
                                </td>

                                <td style="padding:12px;">
                                    {{ $solicitud->celular }}
                                </td>

                                <td style="padding:12px;">
                                    {{ $solicitud->barrio }}
                                </td>

                                <td style="padding:12px;">
                                    {{ $solicitud->comuna_corregimiento }}
                                </td>

                                <td style="padding:12px;">
                                    {{ $solicitud->direccion }}
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding:20px;text-align:center;">
                                    No hay solicitudes disponibles para asignar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <p id="contador" style="font-weight:bold;margin-top:15px;">
                Solicitudes seleccionadas: 0 de 20
            </p>

            <button type="submit"
                    style="background:#176b87;color:white;border:0;padding:13px 22px;border-radius:8px;cursor:pointer;">
                Generar hoja de ruta
            </button>

        </form>

    @endif

    @if($rol === 'ventanilla')

        <h2>Entregas de hojas de ruta</h2>

        <p style="color:#64748b;">
            Registra la entrega de las hojas de ruta a los encuestadores.
        </p>

    @endif

    <hr style="margin:30px 0;border:0;border-top:1px solid #e2e8f0;">

    <h2>Hojas de ruta generadas</h2>

    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;">

            <thead>
                <tr style="background:#eaf1f5;text-align:left;">
                    <th style="padding:12px;">N.º</th>
                    <th style="padding:12px;">Encuestador</th>
                    <th style="padding:12px;">Fecha programada</th>
                    <th style="padding:12px;">Solicitudes</th>
                    <th style="padding:12px;">Estado</th>
                    <th style="padding:12px;">Registrada por</th>
                    <th style="padding:12px;">Entrega</th>

                    @if($rol === 'ventanilla')
                        <th style="padding:12px;">Acción</th>
                    @endif
                </tr>
            </thead>

            <tbody>

                @forelse($rutas as $ruta)

                    <tr style="border-bottom:1px solid #e2e8f0;">

                        <td style="padding:12px;">
                            {{ $ruta->id }}
                        </td>

                        <td style="padding:12px;">
                            {{ $ruta->encuestador->name ?? 'Sin asignar' }}
                        </td>

                        <td style="padding:12px;">
                            {{ $ruta->fecha_programada
                                ? \Carbon\Carbon::parse($ruta->fecha_programada)->format('d/m/Y')
                                : 'Sin fecha' }}
                        </td>

                        <td style="padding:12px;">
                            {{ $ruta->solicitudes_count }}
                        </td>

                        <td style="padding:12px;">
                            @if($ruta->estado === 'entregada')
                                <span style="color:#15803d;font-weight:bold;">Entregada</span>
                            @else
                                <span style="color:#b45309;font-weight:bold;">Generada</span>
                            @endif
                        </td>

                        <td style="padding:12px;">
                            {{ $ruta->creador?->name ?? 'Sin registro' }}
                        </td>

                        <td style="padding:12px;">
                            @if($ruta->entregada_en)
                                {{ $ruta->responsableEntrega?->name ?? 'Sin registro' }}
                                <br>
                                {{ $ruta->entregada_en->setTimezone('America/Bogota')->format('d/m/Y H:i') }}
                            @else
                                Pendiente
                            @endif
                        </td>

                        @if($rol === 'ventanilla')
                            <td style="padding:12px;">

                                @if($ruta->estado === 'generada')

                                    <form method="POST"
                                          action="{{ route('ventanilla.rutas.entregar', $ruta->id) }}">
                                        @csrf

                                        <button type="submit"
                                                style="background:#176b87;color:white;border:0;padding:9px 13px;border-radius:7px;cursor:pointer;">
                                            Registrar entrega
                                        </button>
                                    </form>

                                @else

                                    <span style="color:#15803d;">
                                        Entrega registrada
                                    </span>

                                @endif

                            </td>
                        @endif

                    </tr>

                @empty

                    <tr>
                        <td colspan="{{ $rol === 'ventanilla' ? 8 : 7 }}"
                            style="padding:20px;text-align:center;">
                            Todavía no hay hojas de ruta generadas.
                        </td>
                    </tr>

                @endforelse

            </tbody>
        </table>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const casillas = document.querySelectorAll('.solicitud-checkbox');
    const contador = document.getElementById('contador');
    const formulario = document.querySelector('form[action="{{ route("enrutador.rutas.store") }}"]');

    function actualizarContador() {

        const seleccionadas = document.querySelectorAll(
            '.solicitud-checkbox:checked'
        ).length;

        if (contador) {
            contador.textContent =
                'Solicitudes seleccionadas: ' + seleccionadas + ' de 20';
        }

        casillas.forEach(function (casilla) {
            casilla.disabled = !casilla.checked && seleccionadas >= 20;
        });
    }

    casillas.forEach(function (casilla) {
        casilla.addEventListener('change', actualizarContador);
    });

    if (formulario) {
        formulario.addEventListener('submit', function (evento) {

            const seleccionadas = document.querySelectorAll(
                '.solicitud-checkbox:checked'
            ).length;

            if (seleccionadas < 1) {
                evento.preventDefault();
                alert('Debes seleccionar al menos una solicitud.');
                return;
            }

            if (seleccionadas > 20) {
                evento.preventDefault();
                alert('Solo puedes seleccionar máximo 20 solicitudes.');
            }

        });
    }

    actualizarContador();

});
</script>

@endsection
