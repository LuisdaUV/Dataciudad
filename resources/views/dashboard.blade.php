
@extends('layouts.app')

@section('title', 'Panel | DataCiudad')

@section('content')

    <div style="margin-bottom: 22px">
        <span class="pill">PANEL DE CONTROL</span>

        <h1 style="margin-top: 12px">
            Hola, {{ auth()->user()->name }}
        </h1>

        <p class="muted">
            Resumen operativo de DataCiudad · Perfil
            {{ ucfirst(auth()->user()->role) }}
        </p>
    </div>

    {{-- Estadísticas generales --}}
    <div class="grid">

        <div class="stat">
            <small>SOLICITUDES REGISTRADAS</small>
            <strong>{{ $total }}</strong>
        </div>

        <div class="stat">
            <small>REGISTRADAS HOY</small>
            <strong>{{ $hoy }}</strong>
        </div>

        <div class="stat">
            <small>PENDIENTES DE ASIGNAR</small>
            <strong>{{ $pendientes }}</strong>
        </div>

        <div class="stat">
            <small>HOJAS DE RUTA</small>
            <strong>{{ $rutas }}</strong>
        </div>

    </div>

    {{-- Accesos según el perfil --}}
    <div class="card" style="margin-top: 22px">

        <h2>Accesos de tu perfil</h2>

        <div class="actions">

            @if(auth()->user()->role === 'ventanilla')

                <a class="btn"
                   href="{{ route('ventanilla.solicitudes.create') }}">
                    + Nueva solicitud
                </a>

                <a class="btn btn-secondary"
                   href="{{ route('ventanilla.rutas') }}">
                    Entregar hojas de ruta
                </a>

            @elseif(auth()->user()->role === 'enrutador')

                <a class="btn"
                   href="{{ route('enrutador.rutas') }}">
                    Generar hojas de ruta
                </a>

                <a class="btn btn-secondary"
                   href="{{ route('enrutador.bitacora') }}">
                    Bitácora diaria
                </a>

                <a class="btn btn-secondary"
                   href="{{ route('enrutador.puntos') }}">
                    Puntos de atención
                </a>

            @elseif(auth()->user()->role === 'administrador')

                <a class="btn"
                   href="{{ route('admin.informe') }}">
                    Consultar informe imprimible
                </a>

                <a class="btn btn-secondary"
                   href="{{ route('admin.puntos') }}">
                    Puntos de atención
                </a>

            @elseif(auth()->user()->role === 'encuestador')

                <a class="btn"
                   href="{{ route('encuestador.rutas') }}">
                    Consultar hojas de ruta
                </a>

            @else

                <p class="muted">
                    El perfil de calidad está habilitado para autenticación.
                    El flujo de revisión de encuestas no está definido
                    en los requerimientos 5 al 9.
                </p>

            @endif

        </div>
    </div>

    {{-- Gráfico de solicitudes por sector --}}
    <div class="card" style="margin-top: 22px">

        <h2>Solicitudes por sector</h2>

        <div style="height: 280px">
            <canvas id="sectorChart"></canvas>
        </div>

    </div>

    {{-- Gráfico --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const canvas = document.getElementById('sectorChart');

            if (!canvas) {
                return;
            }

            new Chart(canvas, {
                type: 'bar',

                data: {
                    labels: @json($porSector->pluck('comuna_corregimiento')),

                    datasets: [{
                        label: 'Solicitudes',

                        data: @json($porSector->pluck('total')),

                        backgroundColor: '#2585a0',

                        borderRadius: 7
                    }]
                },

                options: {
                    responsive: true,
                    maintainAspectRatio: false,

                    plugins: {
                        legend: {
                            display: false
                        }
                    },

                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            });

        });
    </script>

@endsection
