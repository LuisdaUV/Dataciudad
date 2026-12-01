@extends('layouts.app')

@section('title', 'Mis hojas de ruta | DataCiudad')

@section('content')
    <h1>Mis hojas de ruta</h1>

    @forelse($rutas as $ruta)
        <section class="card" style="margin-bottom:16px;">
            <h2>Hoja de ruta #{{ $ruta->id }}</h2>
            <p>
                <strong>Fecha programada</strong>
                {{ $ruta->fecha_programada->format('d/m/Y') }}
                · {{ $ruta->solicitudes_count }} visitas
            </p>

            @if($ruta->estado === 'entregada')
                <p>
                    <strong>Entregada</strong>
                    {{ $ruta->entregada_en?->setTimezone('America/Bogota')->format('d/m/Y H:i') }}
                    @if($ruta->responsableEntrega)
                        por {{ $ruta->responsableEntrega->name }}
                    @endif
                </p>
                <details>
                    <summary>Ver visitas en orden</summary>
                    <div style="overflow-x:auto;">
                        <table style="width:100%;border-collapse:collapse;margin-top:12px;">
                            <thead>
                                <tr>
                                    <th scope="col">Orden</th>
                                    <th scope="col">Ciudadano</th>
                                    <th scope="col">Celular</th>
                                    <th scope="col">Dirección</th>
                                    <th scope="col">Barrio / Sector</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($ruta->solicitudes as $solicitud)
                                    <tr>
                                        <td>{{ $solicitud->pivot->orden }}</td>
                                        <td>{{ $solicitud->nombres }} {{ $solicitud->apellidos }}</td>
                                        <td><a href="tel:{{ $solicitud->celular }}">{{ $solicitud->celular }}</a></td>
                                        <td>{{ $solicitud->direccion }}</td>
                                        <td>{{ $solicitud->barrio }} · {{ $solicitud->comuna_corregimiento }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @else
                <p class="muted">Pendiente de entrega por ventanilla.</p>
            @endif
        </section>
    @empty
        <p class="card">Todavía no tienes hojas de ruta asignadas.</p>
    @endforelse
@endsection
